<?php

namespace App\Services\Schedule;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Geometria do Gantt (etapa 4), desenhado em SVG no servidor (sem JS e sem style= por causa do CSP).
 * Cada linha da tabela tem um SVG da mesma largura, então as barras ficam alinhadas com a régua de meses.
 */
class GanttChart
{
    public const ROW_HEIGHT = 22;

    /**
     * @param  Collection<int, \App\Models\Activity>  $activities
     * @param  array<int, array{start: string, due: string}>  $baseline  id da atividade => datas da linha de base
     */
    public function build(Collection $activities, array $baseline = [], ?CarbonImmutable $today = null): ?array
    {
        $today ??= CarbonImmutable::today();
        $dates = $activities->flatMap(fn ($a) => [$a->start_date, $a->due_date])->filter();
        foreach ($baseline as $b) {
            $dates->push(CarbonImmutable::parse($b['start']), CarbonImmutable::parse($b['due']));
        }
        if ($dates->isEmpty()) {
            return null;
        }
        $start = $dates->min()->startOfMonth();
        $end = $dates->max()->endOfMonth()->startOfDay();
        $days = (int) $start->diffInDays($end) + 1;
        $px = max(2.0, min(20.0, 520 / $days));     // largura de um dia
        $width = (int) ceil($days * $px);
        $x = fn (CarbonImmutable $d) => round($start->diffInDays($d) * $px, 1);

        $months = [];
        for ($m = $start; $m->lte($end); $m = $m->addMonth()) {
            $months[] = ['x' => $x($m), 'label' => $m->translatedFormat($px * 30 < 60 ? 'M/y' : 'M Y')];
        }

        $rows = $activities->map(function ($a) use ($x, $px, $baseline, $today) {
            $bar = null;
            if ($a->start_date && $a->due_date) {
                $w = max($px, round(($a->start_date->diffInDays($a->due_date) + 1) * $px, 1));
                $bar = ['x' => $x($a->start_date), 'w' => $w, 'done' => round($w * (float) $a->progress / 100, 1)];
            }
            $base = null;
            if (isset($baseline[$a->id])) {
                $bs = CarbonImmutable::parse($baseline[$a->id]['start']);
                $bd = CarbonImmutable::parse($baseline[$a->id]['due']);
                $base = ['x' => $x($bs), 'w' => max($px, round(($bs->diffInDays($bd) + 1) * $px, 1)),
                    'slip' => $a->due_date ? (int) $bd->diffInDays($a->due_date, false) : 0];
            }

            return ['activity' => $a, 'bar' => $bar, 'baseline' => $base, 'late' => $a->isLate($today)];
        })->all();

        return [
            'width' => $width, 'height' => self::ROW_HEIGHT, 'months' => $months, 'rows' => $rows,
            'today' => $today->betweenIncluded($start, $end) ? $x($today) : null,
            'start' => $start, 'end' => $end,
        ];
    }
}
