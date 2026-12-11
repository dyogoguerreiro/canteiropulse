<?php

namespace App\Http\Controllers\Budgets;

use App\Enums\BudgetStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budgets\BudgetItemRequest;
use App\Http\Requests\Budgets\BudgetRequest;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\BudgetStage;
use App\Models\Material;
use App\Models\Project;
use App\Models\Service;
use App\Models\Unit;
use App\Services\Budgets\BudgetService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Orçamentos por etapas, com BDI e versões (RF-102 a RF-115, UC-022 a UC-024). */
class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $budgets) {}

    /** Lista a versão mais nova de cada orçamento. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Budget::class);
        $user = $request->user();
        $status = BudgetStatus::tryFrom((string) $request->query('status'));

        $budgets = Budget::query()
            ->visibleTo($user)
            ->whereRaw('budgets.version = (select max(b2.version) from budgets b2 where b2.organization_id = budgets.organization_id and b2.code = budgets.code)')
            ->when($request->integer('project'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->with('project:id,code,name')
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        return view('budgets.index', [
            'budgets' => $budgets,
            'status' => $status,
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Budget::class);

        return view('budgets.form', [
            'budget' => new Budget(['project_id' => $request->integer('project') ?: null]),
            'projects' => Project::visibleTo($request->user())->whereNull('archived_at')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(BudgetRequest $request): RedirectResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));
        $this->authorize('view', $project);
        $this->authorize('create', [Budget::class, $project]);
        $budget = $this->budgets->create($project, $request->safe()->except('project_id'), $request->user());

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.created'));
    }

    public function show(Budget $budget): View
    {
        $this->authorize('view', $budget);
        $budget->load(['project:id,code,name,archived_at', 'approver:id,name', 'stages.items.unit:id,symbol', 'versions:id,code,version,status,total,approved_at,created_at']);
        $editable = $budget->isEditable() && auth()->user()->can('update', $budget);

        return view('budgets.show', [
            'budget' => $budget,
            'editable' => $editable,
            'units' => $editable ? Unit::options() : [],
            'catalog' => $editable ? $this->catalogOptions() : [],
        ]);
    }

    /** Relatório do orçamento em PDF: etapas, itens, custo direto, BDI e total (RF-132, RF-134). */
    public function pdf(Budget $budget): Response
    {
        $this->authorize('view', $budget);
        $budget->load(['project:id,code,name,city,state', 'organization', 'approver:id,name', 'stages.items.unit:id,symbol']);
        $name = $budget->code.'-v'.$budget->version.'.pdf';

        return Pdf::loadView('budgets.pdf', ['budget' => $budget])->setPaper('a4')->download($name);
    }

    public function update(BudgetRequest $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);
        $this->budgets->update($budget, $request->validated(), $request->user());

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.updated'));
    }

    public function storeStage(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']], [], ['name' => __('budgets.fields.stage')]);
        $this->budgets->addStage($budget, $data['name']);

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.stage_added'));
    }

    public function destroyStage(Budget $budget, BudgetStage $stage): RedirectResponse
    {
        $this->authorize('update', $budget);
        $this->budgets->removeStage($stage);

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.stage_removed'));
    }

    /** CA-036. */
    public function storeItem(BudgetItemRequest $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);
        $this->budgets->addItem($budget, $request->safe()->except('catalog'));

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.item_added'));
    }

    public function destroyItem(Budget $budget, BudgetItem $item): RedirectResponse
    {
        $this->authorize('update', $budget);
        $this->budgets->removeItem($item);

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.item_removed'));
    }

    public function approve(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);
        $this->budgets->approve($budget, $request->user());

        return redirect()->route('budgets.show', $budget)->with('success', __('budgets.approved'));
    }

    /** CA-039: cria a próxima versão; a anterior continua disponível para consulta. */
    public function revise(Request $request, Budget $budget): RedirectResponse
    {
        $this->authorize('update', $budget);
        $copy = $this->budgets->revise($budget, $request->user());

        return redirect()->route('budgets.show', $copy)->with('success', __('budgets.revised', ['version' => $copy->version]));
    }

    private function catalogOptions(): array
    {
        $format = fn (string $type) => fn ($item) => ["$type:$item->id" => trim($item->code.' – '.$item->description.' ('.$item->unit->symbol.')')];

        return [
            'material' => Material::active()->with('unit:id,symbol')->orderBy('description')->get()->mapWithKeys($format('material'))->all(),
            'service' => Service::active()->with('unit:id,symbol')->orderBy('description')->get()->mapWithKeys($format('service'))->all(),
        ];
    }
}
