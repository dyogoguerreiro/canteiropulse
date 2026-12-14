<?php

namespace App\Services\Schedule;

use App\Exceptions\BusinessRuleException;
use App\Models\Budget;
use App\Models\BudgetItem;
use App\Models\BudgetScheduleValue;
use App\Models\Project;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cronograma físico-financeiro do engenheiro, editável (como a aba CRONOGRAMA dos orçamentos-modelo):
 * linhas = etapas do orçamento ativo, colunas = meses corridos desde o início da obra,
 * célula = % da etapa executado no mês (cada etapa fecha em 100%). Valor = % × valor da etapa com BDI.
 */
class EngineerSchedulePlanner
{
    public const MAX_MONTHS = 60;

    public function __construct(private readonly AuditLogger $audit) {}

    /** Etapas (nível 1) com o valor proporcional ao total do orçamento (com BDI), na ordem da EAP. */
    public function stages(Budget $budget): array
    {
        $items = $budget->items()->orderBy('position')->get(['id', 'parent_id', 'level', 'number', 'description', 'total']);
        $parent = $items->pluck('parent_id', 'id');
        $root = function (int $id) use ($parent) {
            for ($i = 0; $i < 10 && $parent[$id] !== null; $i++) {
                $id = $parent[$id];
            }

            return $id;
        };
        $sums = [];
        foreach ($items->where('level', BudgetItem::SERVICE) as $service) {
            $r = $root($service->id);
            $sums[$r] = Decimal::sum([$sums[$r] ?? '0', $service->total ?? '0']);
        }
        $stages = $items->where('level', 1)->values();
        $direct = Decimal::sum(array_values($sums));
        $total = bccomp((string) $budget->declared_total, '0', 2) > 0 ? (string) $budget->declared_total : $direct;

        // Valor da etapa com BDI: participação no custo × total do orçamento; a última recebe o resto (fecha no centavo)
        $out = [];
        $used = '0';
        foreach ($stages as $i => $stage) {
            // Multiplica antes de dividir: evita perder centavos na participação arredondada
            $value = $i === $stages->count() - 1 ? bcsub($total, $used, 2) : Decimal::money(bccomp($direct, '0', 2) > 0
                ? Decimal::div(Decimal::mul($sums[$stage->id] ?? '0', $total), $direct)
                : Decimal::div($total, (string) $stages->count()));
            $used = bcadd($used, $value, 2);
            $out[] = ['id' => $stage->id, 'number' => $stage->number, 'description' => $stage->description, 'total' => $value,
                'share' => bccomp($total, '0', 2) > 0 ? bcmul(Decimal::div($value, $total), '100', 4) : '0'];
        }

        return $out;
    }

    /** Meses do prazo: do início ao término previsto da obra (mínimo 1), ou o informado. */
    public function months(Project $project, Budget $budget, ?int $requested): int
    {
        if ($requested !== null) {
            return max(1, min(self::MAX_MONTHS, $requested));
        }
        $saved = (int) $budget->scheduleRows()->join('budget_schedule_values as v', 'v.budget_schedule_row_id', '=', 'budget_schedule_rows.id')->max('v.period');
        if ($saved > 0) {
            return min(self::MAX_MONTHS, $saved);
        }
        if ($project->start_date && $project->expected_end_date) {
            $m = (int) ceil(CarbonImmutable::parse($project->start_date)->floatDiffInMonths(CarbonImmutable::parse($project->expected_end_date)->addDay()));

            return max(1, min(self::MAX_MONTHS, $m));
        }

        return 12;
    }

    /** % já gravados (0–100) por etapa e mês, casando a linha pela etapa do orçamento ou pelo número. */
    public function saved(Budget $budget, array $stages): array
    {
        $rows = $budget->scheduleRows()->with('values')->get();
        $out = [];
        foreach ($stages as $stage) {
            $row = $rows->firstWhere('budget_item_id', $stage['id']) ?? $rows->first(fn ($r) => rtrim((string) $r->number, '.0') === rtrim((string) $stage['number'], '.0'));
            foreach ($row?->values ?? [] as $v) {
                if ($v->percent !== null && bccomp($v->percent, '0', 6) > 0) {
                    $out[$stage['id']][$v->period] = $this->trim(bcmul($v->percent, '100', 4));
                }
            }
        }

        return $out;
    }

    /**
     * Sugestão (dica, não regra): preliminares no 1º mês, serviços finais no último, demais etapas em
     * sequência com sobreposição (janela de ~metade do prazo), administração acompanhando o ritmo da obra.
     */
    public function suggest(array $stages, int $months): array
    {
        $isAdmin = fn ($s) => Str::contains(Str::upper(Str::ascii($s['description'])), ['ADMINISTRACAO', 'ADM. LOCAL', 'ADMINISTRACAO LOCAL', 'CANTEIRO E ADM']);
        $isFirst = fn ($s) => Str::contains(Str::upper(Str::ascii($s['description'])), ['PRELIMINAR', 'MOBILIZACAO', 'INSTALACAO DO CANTEIRO', 'PLACA']);
        $isLast = fn ($s) => Str::contains(Str::upper(Str::ascii($s['description'])), ['FINAIS', 'LIMPEZA', 'DESMOBILIZACAO', 'COMPLEMENTARES']);

        $out = [];
        $middle = array_values(array_filter($stages, fn ($s) => ! $isAdmin($s) && ! $isFirst($s) && ! $isLast($s)));
        $window = max(1, (int) ceil($months / 2));
        foreach ($stages as $s) {
            if ($isAdmin($s)) {
                continue;
            }
            if ($isFirst($s)) {
                $out[$s['id']] = $this->spread(1, 1);
            } elseif ($isLast($s)) {
                $out[$s['id']] = $this->spread($months, $months);
            } else {
                $k = array_search($s, $middle, true);
                $n = max(1, count($middle));
                $from = $n === 1 ? 1 : 1 + (int) round($k * ($months - $window) / ($n - 1));
                $out[$s['id']] = $this->spread(max(1, $from), min($months, $from + $window - 1));
            }
        }

        // Administração: % de cada mês = participação do mês no valor das outras etapas (como nos modelos)
        $perMonth = array_fill(1, $months, '0');
        foreach ($stages as $s) {
            foreach ($out[$s['id']] ?? [] as $p => $pct) {
                $perMonth[$p] = bcadd($perMonth[$p], Decimal::mul($s['total'], $pct), 6);
            }
        }
        $sum = Decimal::sum($perMonth);
        foreach ($stages as $s) {
            if ($isAdmin($s)) {
                $out[$s['id']] = bccomp($sum, '0', 6) > 0
                    ? $this->closeTo100(array_filter(array_map(fn ($v) => bcmul(Decimal::div($v, $sum), '100', 2), $perMonth), fn ($v) => bccomp($v, '0', 2) > 0))
                    : $this->spread(1, $months);
            }
        }

        return $out;
    }

    /**
     * Grava o cronograma do orçamento ativo (substitui o anterior). Etapa que não fecha em 100% é aceita
     * como rascunho e aparece em vermelho; o valor de cada mês = % × valor da etapa, o último mês fecha no centavo.
     *
     * @param  array<int, array<int, string>>  $percents  [budget_item_id][mês] => % (0–100)
     */
    public function save(Project $project, Budget $budget, array $percents, int $months, User $user): void
    {
        $stages = $this->stages($budget);
        if ($stages === []) {
            throw new BusinessRuleException(__('schedule.engineer.no_stages'));
        }

        DB::transaction(function () use ($budget, $percents, $months, $user, $stages) {
            Budget::whereKey($budget->id)->lockForUpdate()->first();
            $budget->scheduleRows()->delete();
            $grand = '0';
            foreach ($stages as $position => $stage) {
                $cells = array_filter($percents[$stage['id']] ?? [], fn ($v, $p) => $p >= 1 && $p <= $months && bccomp((string) $v, '0', 4) > 0, ARRAY_FILTER_USE_BOTH);
                ksort($cells);
                $row = $budget->scheduleRows()->create([
                    'budget_item_id' => $stage['id'], 'position' => $position + 1, 'number' => Str::limit((string) $stage['number'], 20, ''),
                    'description' => Str::limit($stage['description'], 250, ''), 'total' => $stage['total'],
                ]);
                $values = [];
                $used = '0';
                $last = array_key_last($cells);
                $closes = Decimal::near(Decimal::sum(array_values($cells)), '100', '0.01');
                foreach ($cells as $period => $pct) {
                    $fraction = Decimal::div((string) $pct, '100');
                    $value = $period === $last && $closes ? bcsub($stage['total'], $used, 2) : Decimal::money(Decimal::mul($fraction, $stage['total']));
                    $used = bcadd($used, $value, 2);
                    $values[] = ['organization_id' => $budget->organization_id, 'budget_schedule_row_id' => $row->id,
                        'period' => $period, 'percent' => bcadd($fraction, '0', 6), 'value' => $value];
                }
                $grand = bcadd($grand, $used, 2);
                BudgetScheduleValue::insert($values);
            }
            $budget->forceFill(['schedule_sheet' => null, 'schedule_period_days' => 30, 'schedule_total' => $grand])->save();

            $this->audit->log('budget.schedule_edited', $budget, new: ['months' => $months, 'total' => $grand], userId: $user->id);
        });
    }

    private function spread(int $from, int $to): array
    {
        $n = $to - $from + 1;
        $cells = [];
        for ($p = $from; $p <= $to; $p++) {
            $cells[$p] = Decimal::money(Decimal::div('100', (string) $n));
        }

        return $this->closeTo100($cells);
    }

    /** Ajusta o último mês para a soma dar exatamente 100. */
    private function closeTo100(array $cells): array
    {
        if ($cells === []) {
            return [];
        }
        $last = array_key_last($cells);
        $cells[$last] = bcsub('100', Decimal::sum(array_values(array_diff_key($cells, [$last => 0]))), 2);

        return array_map(fn ($v) => $this->trim($v), $cells);
    }

    private function trim(string $v): string
    {
        return str_contains($v, '.') ? rtrim(rtrim($v, '0'), '.') : $v;
    }
}
