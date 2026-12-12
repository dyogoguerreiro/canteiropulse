<?php

namespace App\Services\Schedule;

use App\Models\Project;
use App\Models\User;

/** Dados da aba "Cronograma" da obra: Gantt (etapa 4) e físico-financeiro com curva S (etapa 5). */
class ScheduleView
{
    public function __construct(
        private readonly GanttChart $gantt,
        private readonly PhysicalFinancial $financial,
        private readonly EngineerSchedule $engineer,
    ) {}

    public function forProject(Project $project, User $user, ?string $view): array
    {
        $view = in_array($view, ['curve', 'engineer'], true) ? $view : 'gantt';
        $baseline = $project->baselines()->with('creator:id,name')->first();
        $data = [
            'scheduleView' => $view,
            'scheduleTabs' => true,
            'baselineInfo' => $baseline,
            'hasBudget' => $project->activeBudget()->exists(),
            'scheduleBuilt' => $project->activities()->whereNotNull('budget_item_id')->exists(),
        ];

        if ($view === 'engineer') {
            return $data + ['engineer' => $this->engineer->forProject($project)];
        }

        if ($view === 'curve') {
            $financial = $this->financial->forProject($project);

            return $data + ['financial' => $financial, 'curve' => $financial ? $this->financial->curve($financial) : null];
        }

        $activities = $project->activities()->visibleTo($user)
            ->with(['predecessors:id,wbs,name', 'responsible:id,name'])
            ->orderBy('position')->orderByRaw('start_date is null, start_date')->orderBy('id')->get();

        return $data + [
            'scheduleActivities' => $activities,
            'gantt' => $this->gantt->build($activities, $baseline?->byActivity() ?? []),
        ];
    }
}
