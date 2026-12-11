<?php

namespace App\Services\Reports;

use App\Enums\ProposalStatus;
use App\Models\Activity;
use App\Models\Budget;
use App\Models\Issue;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\SupplierProposal;
use App\Models\User;
use App\Support\Decimal;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;

/**
 * Relatórios da empresa (RF-127 a RF-134; CA-043, CA-044).
 * Cada relatório devolve colunas, linhas já formatadas e um resumo; a tela e o PDF usam a mesma estrutura.
 * Os dados respeitam o que o usuário pode ver (scopes visibleTo) e só vêm da empresa atual (RN-001).
 */
class ReportService
{
    /** Máximo de linhas por relatório, para a tela e o PDF continuarem leves (RNF-002). */
    public const LIMIT = 500;

    /** Tipo => permissões que dão acesso (alguma delas). */
    public const TYPES = [
        'projects' => ['projects.view', 'projects.view_assigned'],
        'activities' => ['activities.view', 'activities.view_assigned'],
        'issues' => ['issues.view', 'issues.view_assigned'],
        'quotations' => ['quotations.view'],
        'suppliers' => ['quotations.view'],
        'budgets' => ['budgets.view'],
    ];

    /** @return list<string> tipos que o usuário pode gerar */
    public function available(User $user): array
    {
        return array_keys(array_filter(self::TYPES, fn ($abilities) => $user->canAny($abilities)));
    }

    /**
     * @param  array{project_id?: ?int, from?: ?string, to?: ?string}  $filters
     * @return array{columns: list<array{key: string, label: string, numeric: bool}>, rows: list<array<string, string>>, summary: list<array{0: string, 1: string}>, truncated: bool}
     */
    public function build(string $type, array $filters, User $user): array
    {
        return match ($type) {
            'projects' => $this->projects($filters, $user),
            'activities' => $this->activities($filters, $user),
            'issues' => $this->issues($filters, $user),
            'quotations' => $this->quotations($filters, $user),
            'suppliers' => $this->suppliers($filters, $user),
            'budgets' => $this->budgets($filters, $user),
        };
    }

    // RF-127: obras, filtradas pela data de início (RF-133)
    private function projects(array $f, User $user): array
    {
        $query = Project::visibleTo($user)->with('technicalManager:id,name')->withCount('activities')->orderBy('code');
        if ($f['project_id'] ?? null) {
            $query->whereKey($f['project_id']);
        }
        $this->period($query, 'start_date', $f);
        [$items, $truncated] = $this->take($query);

        $rows = $items->map(fn (Project $p) => [
            'code' => $p->code,
            'name' => $p->name,
            'client' => (string) $p->client_name,
            'city' => trim($p->city.'/'.$p->state, '/'),
            'status' => $p->status->label(),
            'start' => Format::date($p->start_date),
            'end' => Format::date($p->expected_end_date),
            'value' => Format::money($p->estimated_value),
        ])->all();

        return $this->result(
            ['code', 'name', 'client', 'city', 'status', 'start', 'end', 'value' => true],
            $rows,
            [[__('reports.summary.count'), (string) count($rows)],
                [__('reports.summary.estimated_total'), Format::money(Decimal::sum($items->map(fn ($p) => (string) ($p->estimated_value ?? '0'))))]],
            $truncated,
        );
    }

    // RF-128: atividades, filtradas pelo término previsto
    private function activities(array $f, User $user): array
    {
        $query = Activity::visibleTo($user)->whereHas('project', fn ($q) => $q->visibleTo($user))
            ->with(['project:id,code', 'responsible:id,name'])->orderBy('due_date')->orderBy('name');
        $this->project($query, $f);
        $this->period($query, 'due_date', $f);
        [$items, $truncated] = $this->take($query);

        $late = 0;
        $rows = $items->map(function (Activity $a) use (&$late) {
            $isLate = $a->isLate();
            $late += (int) $isLate;

            return [
                'project' => $a->project->code,
                'activity' => $a->name,
                'stage' => (string) $a->stage,
                'responsible' => (string) $a->responsible?->name,
                'end' => Format::date($a->due_date),
                'progress' => Format::percent($a->progress),
                'status' => $a->status->label().($isLate ? ' · '.__('reports.late') : ''),
            ];
        })->all();

        return $this->result(
            ['project', 'activity', 'stage', 'responsible', 'end', 'progress' => true, 'status'],
            $rows,
            [[__('reports.summary.count'), (string) count($rows)], [__('reports.summary.late'), (string) $late]],
            $truncated,
        );
    }

    // RF-129: pendências, filtradas pela data de registro
    private function issues(array $f, User $user): array
    {
        $query = Issue::visibleTo($user)->with(['project:id,code', 'responsible:id,name'])->latest();
        $this->project($query, $f);
        $this->period($query, 'created_at', $f);
        [$items, $truncated] = $this->take($query);

        $rows = $items->map(fn (Issue $i) => [
            'project' => $i->project->code,
            'title' => $i->title,
            'priority' => $i->priority->label(),
            'responsible' => (string) $i->responsible?->name,
            'created' => Format::date($i->created_at),
            'due' => Format::date($i->due_date),
            'status' => $i->status->label(),
        ])->all();

        $open = $items->filter(fn (Issue $i) => ! in_array($i->status->value, ['resolved', 'cancelled'], true))->count();

        return $this->result(
            ['project', 'title', 'priority', 'responsible', 'created', 'due', 'status'],
            $rows,
            [[__('reports.summary.count'), (string) count($rows)], [__('reports.summary.open'), (string) $open]],
            $truncated,
        );
    }

    // RF-130: cotações, filtradas pela data da cotação
    private function quotations(array $f, User $user): array
    {
        $query = Quotation::visibleTo($user)->with(['project:id,code', 'selectedProposal.supplier'])
            ->withCount('currentProposals')->orderByDesc('quotation_date')->orderByDesc('id');
        $this->project($query, $f);
        $this->period($query, 'quotation_date', $f);
        [$items, $truncated] = $this->take($query);

        $rows = $items->map(fn (Quotation $q) => [
            'code' => $q->code,
            'project' => $q->project->code,
            'description' => $q->description,
            'date' => Format::date($q->quotation_date),
            'status' => $q->status->label(),
            'proposals' => (string) $q->current_proposals_count,
            'supplier' => (string) $q->selectedProposal?->supplier?->displayName(),
            'total' => $q->selectedProposal ? Format::money($q->selectedProposal->total) : '—',
        ])->all();

        $chosen = $items->map(fn ($q) => (string) ($q->selectedProposal?->total ?? '0'));

        return $this->result(
            ['code', 'project', 'description', 'date', 'status', 'proposals' => true, 'supplier', 'total' => true],
            $rows,
            [[__('reports.summary.count'), (string) count($rows)], [__('reports.summary.chosen_total'), Format::money(Decimal::sum($chosen))]],
            $truncated,
        );
    }

    // RF-131: comparação de fornecedores nas cotações do período
    private function suppliers(array $f, User $user): array
    {
        $proposals = SupplierProposal::query()
            ->where('status', '<>', ProposalStatus::Superseded->value)
            ->whereHas('quotation', function ($q) use ($f, $user) {
                $q->visibleTo($user);
                $this->project($q, $f);
                $this->period($q, 'quotation_date', $f);
            })
            ->with('supplier')->get();

        $rows = $proposals->groupBy('supplier_id')->map(function ($group) {
            $selected = $group->filter(fn ($p) => $p->status === ProposalStatus::Selected);
            $days = $group->pluck('delivery_days')->filter(fn ($d) => $d !== null);

            return [
                'supplier' => $group->first()->supplier->displayName(),
                'proposals' => (string) $group->count(),
                'selected' => (string) $selected->count(),
                'average' => Format::money(Decimal::div(Decimal::sum($group->map(fn ($p) => (string) $p->total)), (string) $group->count())),
                'selected_total' => Format::money(Decimal::sum($selected->map(fn ($p) => (string) $p->total))),
                'delivery' => $days->isEmpty() ? '—' : Format::number($days->avg(), 0),
            ];
        })->sortBy('supplier', SORT_NATURAL | SORT_FLAG_CASE)->values();

        $truncated = $rows->count() > self::LIMIT;

        return $this->result(
            ['supplier', 'proposals' => true, 'selected' => true, 'average' => true, 'selected_total' => true, 'delivery' => true],
            $rows->take(self::LIMIT)->all(),
            [[__('reports.summary.suppliers'), (string) $rows->count()], [__('reports.summary.proposals'), (string) $proposals->count()]],
            $truncated,
        );
    }

    // RF-132: orçamentos (todas as versões), filtrados pela data de criação
    private function budgets(array $f, User $user): array
    {
        $query = Budget::visibleTo($user)->with('project:id,code')->orderBy('code')->orderBy('version');
        $this->project($query, $f);
        $this->period($query, 'created_at', $f);
        [$items, $truncated] = $this->take($query);

        $rows = $items->map(fn (Budget $b) => [
            'code' => $b->code.' v'.$b->version,
            'project' => $b->project->code,
            'description' => (string) $b->description,
            'status' => $b->status->label(),
            'direct_cost' => Format::money($b->direct_cost),
            'bdi' => Format::percent($b->bdi_percent, 2),
            'total' => Format::money($b->total),
        ])->all();

        $approved = $items->filter(fn (Budget $b) => $b->status->value === 'approved')->map(fn ($b) => (string) $b->total);

        return $this->result(
            ['code', 'project', 'description', 'status', 'direct_cost' => true, 'bdi' => true, 'total' => true],
            $rows,
            [[__('reports.summary.count'), (string) count($rows)], [__('reports.summary.approved_total'), Format::money(Decimal::sum($approved))]],
            $truncated,
        );
    }

    private function project(Builder $query, array $f): void
    {
        if ($f['project_id'] ?? null) {
            $query->where('project_id', $f['project_id']);
        }
    }

    /** RF-133: período pela coluna de data de cada relatório; datas e horários comparados pelo dia. */
    private function period(Builder $query, string $column, array $f): void
    {
        if ($f['from'] ?? null) {
            $query->whereDate($column, '>=', $f['from']);
        }
        if ($f['to'] ?? null) {
            $query->whereDate($column, '<=', $f['to']);
        }
    }

    private function take(Builder $query): array
    {
        $items = $query->limit(self::LIMIT + 1)->get();

        return [$items->take(self::LIMIT), $items->count() > self::LIMIT];
    }

    /** @param  array<int|string, string|bool>  $columns  chave ou chave => true (coluna numérica, alinhada à direita) */
    private function result(array $columns, array $rows, array $summary, bool $truncated): array
    {
        $cols = [];
        foreach ($columns as $key => $value) {
            [$key, $numeric] = is_int($key) ? [$value, false] : [$key, true];
            $cols[] = ['key' => $key, 'label' => __('reports.columns.'.$key), 'numeric' => $numeric];
        }

        return ['columns' => $cols, 'rows' => array_values($rows), 'summary' => $summary, 'truncated' => $truncated];
    }
}
