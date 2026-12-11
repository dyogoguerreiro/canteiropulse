<?php

namespace App\Services\Schedule;

use App\Models\ActivityUpdate;
use App\Models\Measurement;
use App\Models\Project;
use App\Models\ScheduleBaseline;
use App\Support\Decimal;
use Carbon\CarbonImmutable;

/**
 * Cronograma físico-financeiro e curva S (etapa 5).
 *
 * Por mês, quatro séries (valor do mês e acumulado):
 * - baseline: valor das atividades na linha de base, espalhado por igual nos dias de cada uma;
 * - planned: o mesmo com as datas atuais do cronograma (reprogramado);
 * - done: avanço físico × valor da atividade, pelo histórico de avanço (até hoje);
 * - measured: medições aprovadas, no mês do fim do período.
 */
class PhysicalFinancial
{
    public function forProject(Project $project, ?CarbonImmutable $today = null): ?array
    {
        $today ??= CarbonImmutable::today();
        $activities = $project->activities()->where('status', '<>', 'cancelled')->get(['id', 'start_date', 'due_date', 'planned_value', 'progress']);
        $baseline = $project->baselines()->first();
        $base = $baseline?->byActivity() ?? [];

        $current = $activities->filter(fn ($a) => $a->start_date && $a->due_date && $a->planned_value !== null)
            ->map(fn ($a) => ['start' => $a->start_date, 'due' => $a->due_date, 'value' => (string) $a->planned_value])->values();
        $baseRows = collect($base)->filter(fn ($b) => $b['value'] !== null)
            ->map(fn ($b) => ['start' => CarbonImmutable::parse($b['start']), 'due' => CarbonImmutable::parse($b['due']), 'value' => (string) $b['value']])->values();
        $measurements = $project->measurements()->where('status', Measurement::APPROVED)->get(['period_end', 'total']);

        $dates = $current->flatMap(fn ($r) => [$r['start'], $r['due']])->merge($baseRows->flatMap(fn ($r) => [$r['start'], $r['due']]));
        if ($dates->isEmpty()) {
            return null;
        }
        $first = $dates->min()->startOfMonth();
        $last = $dates->max()->startOfMonth();
        $months = [];
        for ($m = $first; $m->lte($last) && count($months) < 120; $m = $m->addMonth()) {
            $months[] = $m;
        }

        $planned = $this->spread($current, $months);
        $baselineSeries = $baseRows->isEmpty() ? null : $this->spread($baseRows, $months);
        $done = $this->earned($project, $activities, $months, $today);
        $measured = array_map(fn ($m) => Decimal::money(Decimal::sum($measurements->filter(fn ($x) => $x->period_end->startOfMonth()->equalTo($m))
            ->map(fn ($x) => (string) $x->total))), $months);

        $reference = $baselineSeries !== null ? Decimal::sum($baselineSeries) : Decimal::sum($planned);
        $rows = [];
        $acc = ['baseline' => '0', 'planned' => '0', 'done' => '0', 'measured' => '0'];
        foreach ($months as $i => $m) {
            $row = ['month' => $m, 'future' => $m->gt($today->startOfMonth())];
            foreach (['baseline' => $baselineSeries, 'planned' => $planned, 'done' => $done, 'measured' => $measured] as $key => $series) {
                if ($series === null) {
                    $row[$key] = null;

                    continue;
                }
                $acc[$key] = bcadd($acc[$key], $series[$i], 2);
                $row[$key] = ['month' => $series[$i], 'acc' => $acc[$key],
                    'pct' => bccomp($reference, '0', 2) > 0 ? round((float) bcdiv(bcmul($acc[$key], '100', 6), $reference, 6), 2) : 0.0];
            }
            $rows[] = $row;
        }

        return ['rows' => $rows, 'reference' => Decimal::money($reference), 'baseline' => $baseline,
            'totals' => ['planned' => Decimal::money(Decimal::sum($planned)), 'done' => $acc['done'], 'measured' => $acc['measured']]];
    }

    /** Espalha o valor de cada atividade pelos dias dela e soma por mês. @return list<string> */
    private function spread($rows, array $months): array
    {
        $index = [];
        foreach ($months as $i => $m) {
            $index[$m->format('Y-m')] = $i;
        }
        $out = array_fill(0, count($months), '0');
        foreach ($rows as $r) {
            $days = (int) $r['start']->diffInDays($r['due']) + 1;
            $perDay = Decimal::div($r['value'], (string) $days);
            $distributed = '0';
            for ($d = $r['start'], $n = 1; $d->lte($r['due']); $d = $d->addDay(), $n++) {
                $key = $d->format('Y-m');
                if (! isset($index[$key])) {
                    continue;
                }
                // O último dia leva o resto, para a soma fechar no centavo
                $part = $n === $days ? Decimal::sub($r['value'], $distributed) : $perDay;
                $distributed = bcadd($distributed, $part, 6);
                $out[$index[$key]] = bcadd($out[$index[$key]], $part, 6);
            }
        }

        return array_map(fn ($v) => Decimal::money($v), $out);
    }

    /** Valor executado por mês: (avanço no fim do mês − avanço no fim do mês anterior) × valor da atividade. */
    private function earned(Project $project, $activities, array $months, CarbonImmutable $today): array
    {
        $updates = ActivityUpdate::query()->whereIn('activity_id', $activities->pluck('id'))
            ->orderBy('created_at')->orderBy('id')->get(['activity_id', 'progress_after', 'created_at'])->groupBy('activity_id');
        $out = [];
        $previous = [];
        foreach ($months as $i => $m) {
            if ($m->gt($today->startOfMonth())) {
                $out[$i] = '0';

                continue;
            }
            $end = $m->endOfMonth();
            $total = '0';
            foreach ($activities as $a) {
                if ($a->planned_value === null) {
                    continue;
                }
                $history = $updates->get($a->id);
                $pct = $end->gte($today) ? (string) $a->progress
                    : (string) ($history?->filter(fn ($u) => $u->created_at->lte($end))->last()?->progress_after ?? '0');
                $value = Decimal::div(Decimal::mul((string) $a->planned_value, $pct), '100');
                $total = bcadd($total, Decimal::sub($value, $previous[$a->id] ?? '0'), 6);
                $previous[$a->id] = $value;
            }
            $out[$i] = Decimal::money($total);
        }

        return $out;
    }

    /** Pontos da curva S (SVG 0..100 %) por série. @return array<string, list<array{x: float, y: float}>> */
    public function curve(array $data, int $width = 720, int $height = 260): array
    {
        $n = count($data['rows']);
        $pad = ['l' => 40, 'r' => 34, 't' => 10, 'b' => 28];
        $step = $n > 1 ? ($width - $pad['l'] - $pad['r']) / ($n - 1) : 0;
        $y = fn (float $pct) => round($pad['t'] + ($height - $pad['t'] - $pad['b']) * (1 - min(max($pct, 0), 110) / 110), 1);
        $series = [];
        foreach (['baseline', 'planned', 'done', 'measured'] as $key) {
            $points = [];
            foreach ($data['rows'] as $i => $row) {
                if ($row[$key] === null || (in_array($key, ['done', 'measured'], true) && $row['future'])) {
                    continue;
                }
                $points[] = ['x' => round($pad['l'] + $i * $step, 1), 'y' => $y($row[$key]['pct'])];
            }
            $series[$key] = $points;
        }
        $ticks = [];
        foreach ([0, 25, 50, 75, 100] as $p) {
            $ticks[] = ['y' => $y($p), 'label' => $p.'%'];
        }
        $labels = [];
        $every = max(1, (int) ceil($n / 12));
        foreach ($data['rows'] as $i => $row) {
            if ($i % $every === 0) {
                $labels[] = ['x' => round($pad['l'] + $i * $step, 1), 'label' => $row['month']->translatedFormat('M/y')];
            }
        }

        return ['series' => $series, 'ticks' => $ticks, 'labels' => $labels, 'width' => $width, 'height' => $height,
            'left' => $pad['l'], 'right' => $width - $pad['r'], 'bottom' => $height - $pad['b']];
    }
}
