<?php

namespace App\Http\Controllers\Issues;

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Issues\IssueRequest;
use App\Http\Requests\Issues\IssueStatusRequest;
use App\Models\Issue;
use App\Models\Project;
use App\Services\Issues\IssueService;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pendências da obra (RF-048 a RF-058, UC-013 a UC-016). */
class IssueController extends Controller
{
    public function __construct(
        private readonly IssueService $issues,
        private readonly CurrentOrganization $current,
    ) {}

    /** RF-057: filtros por obra, prioridade, situação e responsável. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Issue::class);
        $user = $request->user();
        $status = IssueStatus::tryFrom((string) $request->query('status'));
        $priority = IssuePriority::tryFrom((string) $request->query('priority'));

        $issues = Issue::query()
            ->visibleTo($user)
            ->when($request->integer('project'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->integer('responsible'), fn ($q, $id) => $q->where('responsible_id', $id))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($priority, fn ($q) => $q->where('priority', $priority->value))
            ->when($request->query('q'), fn ($q, $term) => $q->whereLike('title', '%'.addcslashes($term, '%_\\').'%'))
            ->with(['project:id,code,name', 'responsible:id,name'])
            // As críticas e mais antigas primeiro
            ->orderByRaw("case priority when 'critical' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('issues.index', [
            'issues' => $issues,
            'status' => $status,
            'priority' => $priority,
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'code', 'name']),
            'users' => $this->users(),
        ]);
    }

    public function create(Project $project): View
    {
        $this->authorize('view', $project);
        $this->authorize('create', [Issue::class, $project]);

        return view('issues.form', ['project' => $project, 'issue' => new Issue, 'users' => $this->users()]);
    }

    public function store(IssueRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('view', $project);
        $this->authorize('create', [Issue::class, $project]);
        $data = $request->safe()->except('photos');
        // Quem só registra (colaborador) não escolhe responsável nem prazo
        if (! $request->user()->can('issues.manage')) {
            unset($data['responsible_id'], $data['due_date']);
        }
        $issue = $this->issues->create($project, $data, $request->user(), $request->file('photos'));

        return redirect()->route('issues.show', $issue)->with('success', __('issues.created'));
    }

    public function show(Issue $issue): View
    {
        $this->authorize('view', $issue);
        $issue->load(['project:id,code,name,archived_at', 'responsible:id,name', 'creator:id,name', 'resolver:id,name', 'updates.user:id,name', 'attachments']);

        return view('issues.show', ['issue' => $issue]);
    }

    public function edit(Issue $issue): View
    {
        $this->authorize('update', $issue);

        return view('issues.form', ['project' => $issue->project, 'issue' => $issue, 'users' => $this->users()]);
    }

    public function update(IssueRequest $request, Issue $issue): RedirectResponse
    {
        $this->authorize('update', $issue);
        $this->issues->update($issue, $request->safe()->except('photos'));

        return redirect()->route('issues.show', $issue)->with('success', __('issues.updated'));
    }

    /** RF-055 / RF-056 / CA-019. */
    public function status(IssueStatusRequest $request, Issue $issue): RedirectResponse
    {
        $this->authorize('changeStatus', $issue);
        $this->issues->changeStatus(
            $issue,
            IssueStatus::from($request->validated('status')),
            $request->user(),
            $request->validated('comment'),
            $request->validated('resolution'),
        );

        return redirect()->route('issues.show', $issue)->with('success', __('issues.status_saved'));
    }

    private function users()
    {
        return $this->current->get()->activeUsers()->get(['users.id', 'users.name']);
    }
}
