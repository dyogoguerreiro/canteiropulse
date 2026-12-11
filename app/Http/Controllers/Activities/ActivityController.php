<?php

namespace App\Http\Controllers\Activities;

use App\Enums\ActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Activities\ActivityProgressRequest;
use App\Http\Requests\Activities\ActivityRequest;
use App\Models\Activity;
use App\Models\Project;
use App\Services\Activities\ActivityService;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Atividades e serviços (RF-037 a RF-047, UC-009 a UC-012). */
class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $activities,
        private readonly CurrentOrganization $current,
    ) {}

    /** Lista geral com filtros por obra, responsável, situação e atraso (RF-044, RF-045). */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Activity::class);
        $user = $request->user();
        $status = ActivityStatus::tryFrom((string) $request->query('status'));

        $activities = Activity::query()
            ->visibleTo($user)
            ->whereHas('project', fn ($q) => $q->visibleTo($user))
            ->when($request->integer('project'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($request->integer('responsible'), fn ($q, $id) => $q->where('responsible_id', $id))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($request->boolean('late'), fn ($q) => $q->late())
            ->when($request->query('q'), fn ($q, $term) => $q->whereLike('name', '%'.addcslashes($term, '%_\\').'%'))
            ->with(['project:id,code,name', 'responsible:id,name'])
            ->orderByRaw('due_date is null, due_date')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('activities.index', [
            'activities' => $activities,
            'status' => $status,
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'code', 'name']),
            'users' => $this->current->get()->activeUsers()->get(['users.id', 'users.name']),
        ]);
    }

    public function create(Project $project): View
    {
        $this->authorize('view', $project);
        $this->authorize('create', [Activity::class, $project]);

        return view('activities.form', ['project' => $project, 'activity' => new Activity, 'users' => $this->teamOf($project),
            'candidates' => $project->activities()->orderBy('position')->orderBy('id')->get(['id', 'wbs', 'name'])]);
    }

    public function store(ActivityRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('create', [Activity::class, $project]);
        $activity = $this->activities->create($project, $request->validated(), $request->user());

        return redirect()->route('activities.show', $activity)->with('success', __('activities.created'));
    }

    public function show(Activity $activity): View
    {
        $this->authorize('view', $activity);
        $activity->load(['project:id,code,name,archived_at', 'responsible:id,name', 'updates.user:id,name', 'updates.attachments']);

        return view('activities.show', ['activity' => $activity]);
    }

    public function edit(Activity $activity): View
    {
        $this->authorize('update', $activity);

        $activity->load('predecessors:id');

        return view('activities.form', ['project' => $activity->project, 'activity' => $activity, 'users' => $this->teamOf($activity->project),
            'candidates' => $activity->project->activities()->whereKeyNot($activity->id)->orderBy('position')->orderBy('id')->get(['id', 'wbs', 'name'])]);
    }

    public function update(ActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->authorize('update', $activity);
        $this->activities->update($activity, $request->validated(), $request->user());

        return redirect()->route('activities.show', $activity)->with('success', __('activities.updated'));
    }

    /** Atualização de avanço no canteiro, com fotos (RF-041, RF-043). */
    public function progress(ActivityProgressRequest $request, Activity $activity): RedirectResponse
    {
        $this->authorize('updateProgress', $activity);
        $this->activities->registerProgress($activity, $request->safe()->only(['progress', 'status', 'comment']), $request->user(), $request->file('photos'));

        return redirect()->route('activities.show', $activity)->with('success', __('activities.progress_saved'));
    }

    /** Responsáveis possíveis: pessoas ativas da empresa, com a equipe da obra primeiro. */
    private function teamOf(Project $project)
    {
        $team = $project->members()->pluck('users.id')->all();

        return $this->current->get()->activeUsers()->get(['users.id', 'users.name'])
            ->sortBy(fn ($u) => [in_array($u->id, $team, true) ? 0 : 1, $u->name])->values();
    }
}
