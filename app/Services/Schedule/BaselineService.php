<?php

namespace App\Services\Schedule;

use App\Exceptions\BusinessRuleException;
use App\Models\Project;
use App\Models\ScheduleBaseline;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;

/** Linha de base (etapa 5): grava a foto do cronograma atual; a mais recente é a referência do previsto. */
class BaselineService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(Project $project, string $name, User $user): ScheduleBaseline
    {
        $activities = $project->activities()->whereNotNull('start_date')->whereNotNull('due_date')
            ->where('status', '<>', 'cancelled')->get(['id', 'start_date', 'due_date', 'planned_value']);
        if ($activities->isEmpty()) {
            throw new BusinessRuleException(__('schedule.baseline.empty'));
        }

        return DB::transaction(function () use ($project, $name, $user, $activities) {
            $project->newQuery()->whereKey($project->id)->lockForUpdate()->first();
            $baseline = new ScheduleBaseline([
                'number' => (int) $project->baselines()->max('number') + 1,
                'name' => $name,
                'activities' => $activities->map(fn ($a) => [
                    'id' => $a->id, 'start' => $a->start_date->toDateString(), 'due' => $a->due_date->toDateString(), 'value' => $a->planned_value,
                ])->values()->all(),
                'total_value' => Decimal::money(Decimal::sum($activities->map(fn ($a) => (string) ($a->planned_value ?? '0')))),
            ]);
            $baseline->project()->associate($project);
            $baseline->forceFill(['organization_id' => $project->organization_id, 'created_by' => $user->id])->save();
            $this->audit->log('schedule.baseline', $baseline, new: ['number' => $baseline->number, 'name' => $name], userId: $user->id);

            return $baseline;
        });
    }
}
