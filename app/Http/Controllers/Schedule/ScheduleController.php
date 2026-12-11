<?php

namespace App\Http\Controllers\Schedule;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Project;
use App\Services\Schedule\ScheduleBuilder;
use App\Services\Schedule\Scheduler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Cronograma da obra (etapa 4): montar a partir do orçamento e recalcular as datas pelas predecessoras. */
class ScheduleController extends Controller
{
    public function build(Request $request, Project $project, ScheduleBuilder $builder): RedirectResponse
    {
        $this->authorize('create', [Activity::class, $project]);
        $this->authorize('view', $project);
        $budget = $project->activeBudget()->firstOrFail();
        $this->authorize('view', $budget);
        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'crew_size' => ['required', 'integer', 'between:1,200'],
            'hours_per_day' => ['required', 'integer', 'between:1,24'],
        ]);

        $count = $builder->fromBudget($project, $budget, [
            'start_date' => $data['start_date'], 'crew_size' => (int) $data['crew_size'], 'hours_per_day' => (int) $data['hours_per_day'],
        ], $request->user());

        return redirect()->route('projects.show', [$project, 'tab' => 'schedule'])->with('success', __('schedule.built', ['count' => $count]));
    }

    public function recalculate(Project $project, Scheduler $scheduler): RedirectResponse
    {
        $this->authorize('create', [Activity::class, $project]);
        $this->authorize('view', $project);
        $changed = $scheduler->recalculate($project);

        return redirect()->route('projects.show', [$project, 'tab' => 'schedule'])->with('success', __('schedule.recalculated', ['count' => $changed]));
    }
}
