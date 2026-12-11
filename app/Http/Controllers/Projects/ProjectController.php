<?php

namespace App\Http\Controllers\Projects;

use App\Enums\ActivityStatus;
use App\Models\Supplier;
use App\Services\Costs\CostComparison;
use App\Enums\IssueStatus;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ProjectRequest;
use App\Models\Project;
use App\Services\Organizations\CurrentOrganization;
use App\Services\Projects\ProjectService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Obras: listagem, cadastro, edição, página com abas e arquivamento (RF-019 a RF-032, UC-005 a UC-008). */
class ProjectController extends Controller
{
    public const TABS = ['overview', 'activities', 'issues', 'team', 'files', 'materials', 'quotations', 'schedule', 'measurements', 'daily_logs', 'budget', 'costs'];

    /** Abas da Fase 4 e a permissão que cada uma exige. */
    private const TAB_PERMISSIONS = ['materials' => 'quotations.view', 'quotations' => 'quotations.view', 'budget' => 'budgets.view', 'costs' => 'expenses.view', 'measurements' => 'measurements.view', 'daily_logs' => 'daily_logs.view'];

    private const SORTS = ['name', 'code', 'start_date', 'expected_end_date', 'created_at'];

    public function __construct(
        private readonly ProjectService $projects,
        private readonly CurrentOrganization $current,
    ) {}

    /** RF-029 a RF-031: busca, filtro por situação, ordenação e paginação. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Project::class);

        $sort = in_array($request->query('sort'), self::SORTS, true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('direction') === 'asc' ? 'asc' : 'desc';
        $status = ProjectStatus::tryFrom((string) $request->query('status'));
        $archived = $request->boolean('archived');

        $projects = Project::query()
            ->visibleTo($request->user())
            ->search($request->query('q'))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($archived, fn ($q) => $q->whereNotNull('archived_at'), fn ($q) => $q->whereNull('archived_at'))
            ->with('technicalManager:id,name')
            ->withAvg(['activities as progress_avg' => fn ($q) => $q->where('status', '!=', ActivityStatus::Cancelled->value)], 'progress')
            ->withCount(['activities as late_count' => fn ($q) => $q->late()])
            ->withCount(['issues as open_issues_count' => fn ($q) => $q->whereIn('status', [IssueStatus::Open->value, IssueStatus::InProgress->value])])
            ->orderBy($sort, $direction)
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        return view('projects.index', compact('projects', 'sort', 'direction', 'status', 'archived'));
    }

    public function create(): View
    {
        $this->authorize('create', Project::class);

        return view('projects.form', ['project' => new Project(['status' => ProjectStatus::Planning]), 'users' => $this->members()]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $this->authorize('create', Project::class);
        $project = $this->projects->create($request->validated());

        return redirect()->route('projects.show', $project)->with('success', __('projects.created'));
    }

    /** Página da obra com abas em pílula (TCC: Visão geral, Atividades, Pendências, Equipe, Arquivos). */
    public function show(Request $request, Project $project, CostComparison $comparison): View
    {
        $this->authorize('view', $project);
        $user = $request->user();
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'overview';
        if (isset(self::TAB_PERMISSIONS[$tab]) && ! $user->can(self::TAB_PERMISSIONS[$tab])) {
            $tab = 'overview';
        }
        $project->load('technicalManager:id,name');

        $data = ['project' => $project, 'tab' => $tab];

        $data['summary'] = [
            'activities' => $project->activities()->count(),
            'progress' => $project->averageProgress(),
            'late' => $project->activities()->late()->count(),
            'open_issues' => $project->issues()->whereIn('status', [IssueStatus::Open->value, IssueStatus::InProgress->value])->count(),
        ];

        match ($tab) {
            'overview' => $data += [
                'recentUpdates' => \App\Models\ActivityUpdate::query()
                    ->whereHas('activity', fn ($q) => $q->where('project_id', $project->id)->visibleTo($user))
                    ->with(['activity:id,name', 'user:id,name'])
                    ->latest('created_at')->limit(6)->get(),
                'lateActivities' => $project->activities()->late()->visibleTo($user)->with('responsible:id,name')->orderBy('due_date')->limit(5)->get(),
            ],
            'activities' => $data['activities'] = $project->activities()->visibleTo($user)
                ->with('responsible:id,name')->orderByRaw('due_date is null, due_date')->orderBy('name')->paginate(20)->withQueryString(),
            'issues' => $data['issues'] = $project->issues()->visibleTo($user)
                ->with('responsible:id,name')->latest()->paginate(20)->withQueryString(),
            'team' => $data += [
                'members' => $project->members()->get(),
                'candidates' => $user->can('manageTeam', $project) ? $this->members()->whereNotIn('id', $project->members()->pluck('users.id')) : collect(),
            ],
            'files' => $data['attachments'] = $project->attachments()->with('uploader:id,name')->get(),
            'materials' => $data['materials'] = $comparison->quotedItems($project),
            'quotations' => $data['quotations'] = $project->quotations()
                ->with(['selectedProposal:id,total,supplier_id', 'selectedProposal.supplier:id,name,trade_name'])
                ->withCount(['items', 'currentProposals'])->latest('quotation_date')->latest('id')->paginate(20)->withQueryString(),
            'budget' => $data += [
                'budget' => $budget = $project->activeBudget()->with(['importer:id,name', 'items.composition.inputs'])->first(),
                // Etapa 2: insumos da obra (quantidade do serviço × coeficiente), base da cotação
                'budgetView' => $view = $request->query('view') === 'inputs' ? 'inputs' : 'structure',
                'inputs' => $budget && $view === 'inputs' ? app(\App\Services\Budgets\InputTracking::class)->forBudget($budget) : null,
            ],
            // Etapa 4: cronograma (Gantt). Etapa 5: linha de base e físico-financeiro
            'schedule' => $data += app(\App\Services\Schedule\ScheduleView::class)->forProject($project, $user, $request->query('view')),
            'measurements' => $data += [
                'measurements' => $measurements = $project->measurements()->get(),
                'nextPeriod' => ($last = $measurements->first())
                    ? ['start' => $last->period_end->addDay()->toDateString(), 'end' => $last->period_end->addDay()->endOfMonth()->toDateString()]
                    : ['start' => ($project->start_date ?? today())->toDateString(), 'end' => ($project->start_date ?? today())->endOfMonth()->toDateString()],
            ],
            'daily_logs' => $data['dailyLogs'] = $project->dailyLogs()->with('creator:id,name')->withCount('attachments')->paginate(31)->withQueryString(),
            'costs' => $data += [
                'costs' => $comparison->forProject($project),
                'expenses' => $project->expenses()->with(['supplier:id,name,trade_name', 'attachments'])->latest('expense_date')->latest('id')->get(),
                'expenseSuppliers' => $user->can('expenses.manage') ? Supplier::active()->orderBy('name')->get(['id', 'name', 'trade_name']) : collect(),
                // Etapa 3: a despesa pode apontar o insumo do orçamento (realizado por insumo)
                'expenseInputs' => $user->can('expenses.manage') ? \App\Services\Budgets\BudgetInputs::optionsFor($project) : [],
            ],
        };

        return view('projects.show', $data);
    }

    public function edit(Project $project): View
    {
        $this->authorize('update', $project);

        return view('projects.form', ['project' => $project, 'users' => $this->members()]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('update', $project);
        $this->projects->update($project, $request->validated());

        return redirect()->route('projects.show', $project)->with('success', __('projects.updated'));
    }

    /** RF-032 / RN-010. */
    public function archive(Project $project): RedirectResponse
    {
        $this->authorize('archive', $project);
        $this->projects->archive($project);

        return redirect()->route('projects.show', $project)->with('success', __('projects.archived'));
    }

    public function unarchive(Project $project): RedirectResponse
    {
        $this->authorize('archive', $project);
        $this->projects->unarchive($project);

        return redirect()->route('projects.show', $project)->with('success', __('projects.unarchived'));
    }

    private function members()
    {
        return $this->current->get()->activeUsers()->get(['users.id', 'users.name']);
    }
}
