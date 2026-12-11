<?php

namespace App\Services\Dashboard;

use App\Enums\IssueStatus;
use App\Enums\ProjectStatus;
use App\Enums\QuotationStatus;
use App\Models\Activity;
use App\Models\Budget;
use App\Models\ActivityUpdate;
use App\Models\Issue;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores do painel, sempre calculados no banco e só da empresa atual (RN-049, RN-050).
 * O filtro global por empresa (BelongsToOrganization) já restringe cada consulta; o filtro
 * "visibleTo" mostra ao colaborador só as obras da equipe dele.
 */
class DashboardMetrics
{
    private const WEEKS = 8;

    /**
     * @return list<array{key: string, icon: string, value: int, tone: string, series: list<int>}>
     */
    public function kpis(Organization $organization, User $user): array
    {
        $byStatus = Project::visibleTo($user)->whereNull('archived_at')
            ->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $issues = fn () => Issue::visibleTo($user);
        $updates = fn () => ActivityUpdate::query()->whereHas('activity', fn ($q) => $q->visibleTo($user));
        $late = Activity::visibleTo($user)->whereHas('project', fn ($q) => $q->visibleTo($user))->late()->count();

        $card = fn (string $key, string $icon, int $value, string $tone = 'primary', array $series = []) => [
            'key' => $key, 'icon' => $icon, 'value' => $value, 'tone' => $tone, 'series' => $series,
        ];

        $cards = [
            $card('projects_total', 'bi-buildings', (int) $byStatus->sum()),
            $card('projects_in_progress', 'bi-cone-striped', (int) ($byStatus[ProjectStatus::InProgress->value] ?? 0), 'warning'),
            $card('projects_completed', 'bi-check2-circle', (int) ($byStatus[ProjectStatus::Completed->value] ?? 0), 'success'),
            $card('activities_late', 'bi-alarm', $late, $late > 0 ? 'danger' : 'success'),
            // Série: pendências registradas por semana nas últimas 8 semanas
            $card('issues_open', 'bi-exclamation-triangle',
                $issues()->whereIn('status', [IssueStatus::Open->value, IssueStatus::InProgress->value])->count(),
                'warning', $this->weekly($issues())),
            // Série: atualizações de avanço por semana (ritmo do canteiro)
            $card('progress_updates', 'bi-activity',
                $updates()->where('activity_updates.created_at', '>=', now()->subDays(7))->count(),
                'primary', $this->weekly($updates())),
        ];
        // RF-123: cotações ainda sem decisão. Só aparece para quem pode ver cotações.
        if ($user->can('quotations.view')) {
            $cards[] = $card('quotations_open', 'bi-cart3', Quotation::visibleTo($user)->whereIn('status', [
                QuotationStatus::Draft->value, QuotationStatus::AwaitingProposals->value, QuotationStatus::UnderAnalysis->value,
            ])->count());
        }
        // RF-124: orçamentos da empresa; as versões de um mesmo orçamento têm o mesmo código e contam uma vez.
        if ($user->can('budgets.view')) {
            $cards[] = $card('budgets_total', 'bi-calculator', Budget::visibleTo($user)->distinct()->count('code'), 'success');
        }

        return $cards;
    }

    /** Atividades atrasadas mais antigas (RN-016). */
    public function lateActivities(User $user, int $limit = 5): Collection
    {
        return Activity::visibleTo($user)->whereHas('project', fn ($q) => $q->visibleTo($user))
            ->late()->with(['project:id,code', 'responsible:id,name'])->orderBy('due_date')->limit($limit)->get();
    }

    /** Pendências abertas mais urgentes. */
    public function urgentIssues(User $user, int $limit = 5): Collection
    {
        return Issue::visibleTo($user)
            ->whereIn('status', [IssueStatus::Open->value, IssueStatus::InProgress->value])
            ->with('project:id,code')
            ->orderByRaw("case priority when 'critical' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
            ->orderBy('created_at')->limit($limit)->get();
    }

    /**
     * Primeiros passos para quem acabou de criar a conta.
     *
     * @return list<array{key: string, done: bool}>
     */
    public function onboarding(Organization $organization): array
    {
        return [
            ['key' => 'account', 'done' => true],
            ['key' => 'company', 'done' => filled($organization->document) && filled($organization->address)],
            ['key' => 'team', 'done' => $organization->users()->wherePivot('is_active', true)->count() > 1],
            ['key' => 'project', 'done' => Project::query()->exists()],
        ];
    }

    /** Contagem por semana (da mais antiga para a atual), agrupada no banco. */
    private function weekly(Builder $query): array
    {
        $start = CarbonImmutable::now()->startOfWeek()->subWeeks(self::WEEKS - 1);
        $table = $query->getModel()->getTable();

        $rows = $query->where("$table.created_at", '>=', $start)
            ->selectRaw("to_char(date_trunc('week', $table.created_at), 'YYYY-MM-DD') as week, count(*) as total")
            ->groupByRaw('1')
            ->pluck('total', 'week');

        return collect(range(0, self::WEEKS - 1))
            ->map(fn ($i) => (int) ($rows[$start->addWeeks($i)->toDateString()] ?? 0))
            ->all();
    }
}
