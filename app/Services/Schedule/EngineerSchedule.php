<?php

namespace App\Services\Schedule;

use App\Models\Project;
use App\Services\Budgets\Import\EngineerScheduleReader;
use App\Support\Decimal;
use Carbon\CarbonImmutable;

/**
 * Cronograma físico-financeiro do engenheiro (etapa 9), lido do Excel do orçamento ativo.
 * Período p = mês p corrido desde o início da obra (decisão do usuário: prazo em meses de calendário).
 */
class EngineerSchedule
{
    /** @return array{sheet: string, period_days: int, periods: list<array>, rows: list<array>, total: string, budget_total: string, matches: bool}|null */
    public function forProject(Project $project): ?array
    {
        $budget = $project->activeBudget()->with('scheduleRows.values')->first();
        if ($budget === null || $budget->scheduleRows->isEmpty()) {
            return null;
        }
        $days = max(1, (int) $budget->schedule_period_days);
        $byPeriod = $budget->scheduleRows->flatMap->values->groupBy('period')->sortKeys();
        $start = $project->start_date ? CarbonImmutable::parse($project->start_date) : null;

        $periods = [];
        $accumulated = '0';
        foreach ($byPeriod as $p => $values) {
            $value = Decimal::money(Decimal::sum($values->pluck('value')));
            $accumulated = bcadd($accumulated, $value, 2);
            $periods[] = [
                'period' => $p, 'value' => $value, 'accumulated' => $accumulated,
                'start' => $start?->addMonthsNoOverflow($p - 1), 'end' => $start?->addMonthsNoOverflow($p)->subDay(),
            ];
        }
        $total = $accumulated;
        // % de 0 a 100, prontos para Format::percent()
        $percent = fn (string $v) => bccomp($total, '0', 2) > 0 ? bcmul(Decimal::div($v, $total), '100', 4) : '0';
        foreach ($periods as &$period) {
            $period['percent'] = $percent($period['value']);
            $period['accumulated_percent'] = $percent($period['accumulated']);
        }
        unset($period);

        $rows = $budget->scheduleRows->map(fn ($row) => [
            'number' => $row->number, 'description' => $row->description, 'total' => $row->total,
            'values' => $row->values->keyBy('period')->map(fn ($v) => ['value' => $v->value,
                'percent' => $v->percent !== null ? bcmul($v->percent, '100', 4) : null]),
        ])->all();

        return [
            'sheet' => $budget->schedule_sheet, 'period_days' => $days, 'periods' => $periods, 'rows' => $rows,
            'total' => $total, 'budget_total' => $budget->declared_total, 'start' => $start,
            'matches' => Decimal::near($total, $budget->declared_total, EngineerScheduleReader::TOLERANCE),
        ];
    }
}
