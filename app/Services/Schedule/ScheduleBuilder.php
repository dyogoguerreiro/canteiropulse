<?php

namespace App\Services\Schedule;

use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\Project;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Budgets\BudgetInputs;
use App\Support\Decimal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Monta o cronograma a partir do orçamento importado (etapa 4).
 *
 * - Cada serviço (nível 3, fora os de %) vira uma atividade, com a etapa (nível 1) e o item da EAP.
 * - Valor da atividade = total do serviço no orçamento (com BDI).
 * - Duração sugerida = horas de mão de obra da composição ÷ (equipe × horas por dia), arredondada para cima.
 *   Sem composição: duração padrão.
 * - Sequência real: cada serviço começa depois do anterior da mesma etapa; a primeira de uma etapa
 *   começa depois da primeira da etapa anterior (as etapas se sobrepõem, como na obra). O usuário ajusta depois.
 */
class ScheduleBuilder
{
    public const DEFAULT_DURATION = 5;

    public function __construct(
        private readonly BudgetInputs $inputs,
        private readonly Scheduler $scheduler,
        private readonly AuditLogger $audit,
    ) {}

    /** @param  array{start_date: string, crew_size: int, hours_per_day: int}  $options */
    public function fromBudget(Project $project, Budget $budget, array $options, User $user): int
    {
        if ($project->activities()->whereNotNull('budget_item_id')->exists()) {
            throw new BusinessRuleException(__('schedule.already_built'));
        }
        $budget->loadMissing('items.composition.inputs');
        $parents = $budget->items->keyBy('id');
        $position = (int) $project->activities()->max('position');
        $count = 0;

        DB::transaction(function () use ($project, $budget, $options, $parents, &$position, &$count, $user) {
            $previousInStage = [];
            $firstOfStage = [];
            $lastStage = null;
            if ($project->start_date === null) {
                $project->forceFill(['start_date' => $options['start_date']])->save();
            }

            foreach ($budget->items as $item) {
                if (! $item->isService() || BudgetInputs::isPercent($item->unit)) {
                    continue;
                }
                $stage = $this->stageOf($item, $parents);
                $hours = $this->laborHours($item);
                $duration = $hours !== null && bccomp($hours, '0', 2) > 0
                    ? max(1, (int) ceil((float) $hours / max(1, $options['crew_size'] * $options['hours_per_day'])))
                    : self::DEFAULT_DURATION;

                $activity = new Activity([
                    'name' => Str::limit(trim($item->number.' '.$item->description), 150, ''),
                    'stage' => $stage ? Str::limit($stage->description, 100, '') : null,
                    'wbs' => Str::limit((string) $item->number, 30, ''),
                    'position' => ++$position,
                    'duration_days' => $duration,
                    'planned_value' => $item->total !== null ? Decimal::money($item->total) : null,
                    'labor_hours' => $hours !== null ? Decimal::money($hours) : null,
                    'crew_size' => $options['crew_size'],
                    'start_date' => $options['start_date'],
                ]);
                $activity->project()->associate($project);
                $activity->forceFill(['budget_item_id' => $item->id])->save();

                $stageKey = $stage?->id ?? 0;
                if (isset($previousInStage[$stageKey])) {
                    $this->scheduler->setPredecessors($activity, [$previousInStage[$stageKey] => 0]);
                } elseif ($lastStage !== null && isset($firstOfStage[$lastStage])) {
                    $this->scheduler->setPredecessors($activity, [$firstOfStage[$lastStage] => 0]);
                }
                $firstOfStage[$stageKey] ??= $activity->id;
                $previousInStage[$stageKey] = $activity->id;
                $lastStage = $stageKey;
                $count++;
            }
            $this->scheduler->recalculate($project);
            $this->audit->log('schedule.built', $project, new: ['budget_id' => $budget->id, 'activities' => $count], userId: $user->id);
        });

        return $count;
    }

    /** Horas de mão de obra do serviço: Σ (quantidade do serviço × coeficiente) dos insumos de mão de obra em hora. */
    public function laborHours(BudgetItem $item): ?string
    {
        $composition = $item->composition;
        if ($composition === null || $composition->inputs->isEmpty() || $item->quantity === null || ! $this->inputs->closes($composition)) {
            return null;
        }
        $hours = '0';
        foreach ($composition->inputs as $input) {
            if (BudgetInputs::type($input->category) === 'labor' && in_array(mb_strtolower(trim((string) $input->unit)), ['h', 'hr', 'hora'], true)) {
                $hours = bcadd($hours, Decimal::mul($item->quantity, $input->coefficient ?? '0'), 6);
            }
        }

        return bccomp($hours, '0', 6) > 0 ? $hours : null;
    }

    private function stageOf(BudgetItem $item, $parents): ?BudgetItem
    {
        $current = $item;
        while ($current->parent_id !== null && isset($parents[$current->parent_id])) {
            $current = $parents[$current->parent_id];
        }

        return $current->id === $item->id ? null : $current;
    }
}
