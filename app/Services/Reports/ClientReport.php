<?php

namespace App\Services\Reports;

use App\Models\Attachment;
use App\Models\DailyLog;
use App\Models\Measurement;
use App\Models\Project;
use App\Services\Schedule\PhysicalFinancial;
use App\Support\Decimal;
use Carbon\CarbonImmutable;

/**
 * Relatório ao cliente (etapa 8): avanço físico ponderado pelo valor, previsto × executado × medido,
 * etapas, medições, últimos diários e fotos. Só dados da obra; nada de custos internos (cotações, despesas).
 */
class ClientReport
{
    public function __construct(private readonly PhysicalFinancial $financial) {}

    public function forProject(Project $project, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $activities = $project->activities()->where('status', '<>', 'cancelled')->orderBy('position')->orderBy('id')
            ->get(['id', 'name', 'stage', 'planned_value', 'progress', 'start_date', 'due_date', 'status']);
        $valued = $activities->filter(fn ($a) => $a->planned_value !== null && bccomp((string) $a->planned_value, '0', 2) > 0);
        $total = Decimal::sum($valued->map(fn ($a) => (string) $a->planned_value));
        $done = Decimal::sum($valued->map(fn ($a) => Decimal::div(Decimal::mul((string) $a->planned_value, (string) $a->progress), '100')));

        $stages = $valued->groupBy(fn ($a) => $a->stage ?: '—')->map(function ($group, $stage) {
            $value = Decimal::sum($group->map(fn ($a) => (string) $a->planned_value));
            $doneValue = Decimal::sum($group->map(fn ($a) => Decimal::div(Decimal::mul((string) $a->planned_value, (string) $a->progress), '100')));

            return ['stage' => $stage, 'value' => Decimal::money($value), 'progress' => $this->pct($doneValue, $value),
                'start' => $group->min('start_date'), 'due' => $group->max('due_date')];
        })->values();

        $financial = $this->financial->forProject($project, $today);
        $currentRow = $financial ? collect($financial['rows'])->last(fn ($r) => ! $r['future']) : null;
        $logs = $project->dailyLogs()->limit(7)->get();
        $photos = Attachment::query()->where('attachable_type', 'daily_log')
            ->whereIn('attachable_id', DailyLog::where('project_id', $project->id)->select('id'))
            ->where('mime', 'like', 'image/%')->latest('id')->limit(6)->get();

        return [
            'today' => $today,
            'progress' => bccomp($total, '0', 2) > 0 ? $this->pct($done, $total) : (float) $project->averageProgress(),
            'planned_pct' => $currentRow ? ($currentRow['baseline']['pct'] ?? $currentRow['planned']['pct']) : null,
            'total_value' => Decimal::money($total),
            'measured' => Decimal::money((string) $project->measurements()->where('status', Measurement::APPROVED)->sum('total')),
            'measurements' => $project->measurements()->where('status', Measurement::APPROVED)->orderBy('number')->get(),
            'stages' => $stages,
            'financial' => $financial,
            'logs' => $logs,
            'photos' => $photos,
            'late' => $project->activities()->late($today)->count(),
            'open_issues' => $project->issues()->whereIn('status', ['open', 'in_progress'])->count(),
        ];
    }

    private function pct(string $part, string $whole): float
    {
        return bccomp($whole, '0', 2) > 0 ? round((float) bcdiv(bcmul($part, '100', 6), $whole, 6), 1) : 0.0;
    }
}
