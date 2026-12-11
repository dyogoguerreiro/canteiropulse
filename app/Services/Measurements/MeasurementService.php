<?php

namespace App\Services\Measurements;

use App\Enums\ActivityStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\Measurement;
use App\Models\MeasurementItem;
use App\Models\Project;
use App\Models\User;
use App\Services\Activities\ActivityService;
use App\Services\Audit\AuditLogger;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Medições (etapa 6). Cada boletim mede o % ACUMULADO de cada atividade com valor;
 * o valor do período = valor da atividade × (acumulado − anterior) ÷ 100.
 * Só um rascunho por obra; aprovado não muda e leva o avanço físico das atividades junto.
 */
class MeasurementService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly ActivityService $activities,
    ) {}

    public function create(Project $project, array $data, User $user): Measurement
    {
        if ($project->measurements()->where('status', Measurement::DRAFT)->exists()) {
            throw new BusinessRuleException(__('measurements.draft_exists'));
        }
        $last = $project->measurements()->where('status', Measurement::APPROVED)->first();
        if ($last && CarbonImmutable::parse($data['period_start'])->lte($last->period_end)) {
            throw new BusinessRuleException(__('measurements.period_overlap', ['date' => $last->period_end->format('d/m/Y')]));
        }
        $activities = $project->activities()->whereNotNull('planned_value')->where('planned_value', '>', 0)
            ->where('status', '<>', ActivityStatus::Cancelled->value)->orderBy('position')->orderBy('id')->get();
        if ($activities->isEmpty()) {
            throw new BusinessRuleException(__('measurements.no_activities'));
        }
        $previous = $last ? $last->items()->pluck('accumulated_percent', 'activity_id') : collect();

        return DB::transaction(function () use ($project, $data, $user, $activities, $previous) {
            $project->newQuery()->whereKey($project->id)->lockForUpdate()->first();
            $measurement = new Measurement($data);
            $measurement->project()->associate($project);
            $measurement->forceFill(['organization_id' => $project->organization_id, 'created_by' => $user->id,
                'number' => (int) $project->measurements()->max('number') + 1])->save();
            foreach ($activities as $a) {
                $prev = (string) ($previous[$a->id] ?? '0');
                // Sugestão: o avanço físico atual, nunca menor que o já medido
                $acc = bccomp((string) $a->progress, $prev, 2) > 0 ? (string) $a->progress : $prev;
                $measurement->items()->create(['activity_id' => $a->id, 'planned_value' => $a->planned_value,
                    'previous_percent' => $prev, 'accumulated_percent' => $acc, 'amount' => $this->amount((string) $a->planned_value, $prev, $acc)]);
            }
            $this->refreshTotal($measurement);
            $this->audit->log('measurement.created', $measurement, new: ['number' => $measurement->number], userId: $user->id);

            return $measurement;
        });
    }

    /** @param  array<int, string>  $percents  id do item => % acumulado */
    public function update(Measurement $measurement, array $data, array $percents): Measurement
    {
        $this->ensureDraft($measurement);

        return DB::transaction(function () use ($measurement, $data, $percents) {
            $measurement->fill($data)->save();
            foreach ($measurement->items as $item) {
                if (! array_key_exists($item->id, $percents)) {
                    continue;
                }
                $acc = bcround((string) $percents[$item->id], 2);
                if (bccomp($acc, (string) $item->previous_percent, 2) < 0 || bccomp($acc, '100', 2) > 0) {
                    throw new BusinessRuleException(__('measurements.percent_range', ['previous' => $item->previous_percent]));
                }
                $item->update(['accumulated_percent' => $acc, 'amount' => $this->amount((string) $item->planned_value, (string) $item->previous_percent, $acc)]);
            }
            $this->refreshTotal($measurement);

            return $measurement;
        });
    }

    /** Aprova o boletim e leva o avanço medido para as atividades (só sobe, nunca desce). */
    public function approve(Measurement $measurement, User $user): Measurement
    {
        $this->ensureDraft($measurement);

        return DB::transaction(function () use ($measurement, $user) {
            $measurement->forceFill(['status' => Measurement::APPROVED, 'approved_by' => $user->id, 'approved_at' => now()])->save();
            foreach ($measurement->items()->with('activity')->get() as $item) {
                $activity = $item->activity;
                if (bccomp((string) $item->accumulated_percent, (string) $activity->progress, 2) > 0) {
                    $status = bccomp((string) $item->accumulated_percent, '100', 2) === 0 ? ActivityStatus::Completed : ActivityStatus::InProgress;
                    $this->activities->registerProgress($activity, ['progress' => (string) $item->accumulated_percent, 'status' => $status->value,
                        'comment' => __('measurements.progress_comment', ['number' => $measurement->number])], $user);
                }
            }
            $this->audit->log('measurement.approved', $measurement, new: ['number' => $measurement->number, 'total' => $measurement->total], userId: $user->id);

            return $measurement;
        });
    }

    public function delete(Measurement $measurement, User $user): void
    {
        $this->ensureDraft($measurement);
        $this->audit->log('measurement.deleted', $measurement, old: ['number' => $measurement->number], userId: $user->id);
        $measurement->delete();
    }

    private function amount(string $value, string $previous, string $accumulated): string
    {
        return Decimal::money(Decimal::div(Decimal::mul($value, Decimal::sub($accumulated, $previous)), '100'));
    }

    private function refreshTotal(Measurement $measurement): void
    {
        $measurement->forceFill(['total' => Decimal::money((string) $measurement->items()->sum('amount'))])->save();
        $measurement->unsetRelation('items');
    }

    private function ensureDraft(Measurement $measurement): void
    {
        if (! $measurement->isDraft()) {
            throw new BusinessRuleException(__('measurements.locked'));
        }
    }
}
