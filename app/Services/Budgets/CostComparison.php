<?php

namespace App\Services\Budgets;

use App\Enums\BudgetStatus;
use App\Enums\CostType;
use App\Enums\QuotationStatus;
use App\Models\BudgetItem;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProposalItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Support\Decimal;

/**
 * Previsto × cotado × realizado da obra (RF-112, RN-046, RN-048, CA-040).
 *
 * - Previsto: itens das versões APROVADAS dos orçamentos (budget_items).
 * - Cotado: itens das propostas ESCOLHIDAS nas cotações aprovadas ou encerradas (proposal_items).
 * - Realizado: despesas lançadas (expenses).
 * Cada valor vem da sua própria tabela; nada é somado entre as três colunas.
 */
class CostComparison
{
    private const QUOTED = [QuotationStatus::Approved->value, QuotationStatus::Closed->value];

    /**
     * @return array{rows: array<string, array{planned: string, quoted: string, actual: string}>, totals: array<string, string>, items: list<array>}
     */
    public function forProject(Project $project): array
    {
        $planned = $this->plannedByType($project);
        $quoted = $this->quotedByType($project);
        $actual = Expense::where('project_id', $project->id)
            ->groupBy('cost_type')->selectRaw('cost_type, sum(amount) as total')->pluck('total', 'cost_type');

        $rows = [];
        foreach (CostType::cases() as $type) {
            $rows[$type->value] = [
                'planned' => Decimal::money((string) ($planned[$type->value] ?? '0')),
                'quoted' => Decimal::money((string) ($quoted[$type->value] ?? '0')),
                'actual' => Decimal::money((string) ($actual[$type->value] ?? '0')),
            ];
        }

        $budgets = $project->budgets()->where('status', BudgetStatus::Approved->value)->get(['direct_cost', 'total']);
        $selectedTotals = $this->selectedProposals($project)->get(['supplier_proposals.items_total', 'supplier_proposals.total']);

        return [
            'rows' => $rows,
            'totals' => [
                'planned_direct' => Decimal::money(Decimal::sum($budgets->pluck('direct_cost')->map(fn ($v) => (string) $v))),
                'planned_total' => Decimal::money(Decimal::sum($budgets->pluck('total')->map(fn ($v) => (string) $v))),
                'quoted_items' => Decimal::money(Decimal::sum($selectedTotals->pluck('items_total')->map(fn ($v) => (string) $v))),
                'quoted_total' => Decimal::money(Decimal::sum($selectedTotals->pluck('total')->map(fn ($v) => (string) $v))),
                'actual_total' => Decimal::money(Decimal::sum($actual->map(fn ($v) => (string) $v))),
            ],
            'items' => $this->itemComparison($project),
        ];
    }

    /**
     * Aba "Materiais" da obra: materiais e serviços pedidos nas cotações (exceto canceladas),
     * somados por item do catálogo e unidade, com o preço da proposta escolhida quando houver.
     *
     * @return list<array{kind: string, description: string, unit: string, quantity: string, quotations: string, unit_price: ?string}>
     */
    public function quotedItems(Project $project): array
    {
        $items = QuotationItem::query()
            ->join('quotations', 'quotations.id', '=', 'quotation_items.quotation_id')
            ->leftJoin('proposal_items', fn ($j) => $j->on('proposal_items.quotation_item_id', '=', 'quotation_items.id')
                ->on('proposal_items.supplier_proposal_id', '=', 'quotations.selected_proposal_id'))
            ->where('quotations.project_id', $project->id)
            ->where('quotations.status', '<>', QuotationStatus::Cancelled->value)
            ->with('unit:id,symbol')
            ->orderBy('quotation_items.description')
            ->get(['quotation_items.*', 'quotations.code as quotation_code', 'proposal_items.unit_price as selected_price']);

        return $items->groupBy(fn ($i) => $i->itemable_type.':'.$i->itemable_id.':'.$i->unit_id)
            ->map(fn ($group) => [
                'kind' => $group->first()->itemable_type,
                'description' => $group->first()->description,
                'unit' => $group->first()->unit->symbol,
                'quantity' => Decimal::sum($group->map(fn ($i) => (string) $i->quantity)),
                'quotations' => $group->pluck('quotation_code')->unique()->join(', '),
                'unit_price' => $group->whereNotNull('selected_price')->last()?->selected_price,
            ])->values()->all();
    }

    /** @return \Illuminate\Support\Collection<string, string> */
    private function plannedByType(Project $project)
    {
        return BudgetItem::query()
            ->join('budgets', 'budgets.id', '=', 'budget_items.budget_id')
            ->where('budgets.project_id', $project->id)
            ->where('budgets.status', BudgetStatus::Approved->value)
            ->groupBy('budget_items.cost_type')
            ->selectRaw('budget_items.cost_type, sum(budget_items.total) as total')
            ->pluck('total', 'cost_type');
    }

    /** Cotado por tipo: material e serviço, conforme a origem do item da cotação. */
    private function quotedByType(Project $project)
    {
        return ProposalItem::query()
            ->join('quotation_items', 'quotation_items.id', '=', 'proposal_items.quotation_item_id')
            ->join('quotations', 'quotations.selected_proposal_id', '=', 'proposal_items.supplier_proposal_id')
            ->where('quotations.project_id', $project->id)
            ->whereIn('quotations.status', self::QUOTED)
            ->groupBy('quotation_items.itemable_type')
            ->selectRaw('quotation_items.itemable_type as cost_type, sum(proposal_items.subtotal) as total')
            ->pluck('total', 'cost_type');
    }

    private function selectedProposals(Project $project)
    {
        return Quotation::query()
            ->join('supplier_proposals', 'supplier_proposals.id', '=', 'quotations.selected_proposal_id')
            ->where('quotations.project_id', $project->id)
            ->whereIn('quotations.status', self::QUOTED);
    }

    /**
     * RN-048: item a item, só quando o orçamento e a cotação usam o MESMO material/serviço do catálogo
     * e a MESMA unidade. Com unidade diferente o item aparece marcado como incompatível, sem diferença.
     *
     * @return list<array{description: string, unit: string, planned_quantity: string, planned_unit: string, quoted_quantity: ?string, quoted_unit: ?string, difference: ?string, compatible: bool}>
     */
    private function itemComparison(Project $project): array
    {
        $planned = BudgetItem::query()
            ->join('budgets', 'budgets.id', '=', 'budget_items.budget_id')
            ->where('budgets.project_id', $project->id)
            ->where('budgets.status', BudgetStatus::Approved->value)
            ->whereNotNull('budget_items.itemable_id')
            ->with('unit:id,symbol')
            ->get(['budget_items.*']);

        if ($planned->isEmpty()) {
            return [];
        }

        $quoted = ProposalItem::query()
            ->join('quotation_items', 'quotation_items.id', '=', 'proposal_items.quotation_item_id')
            ->join('quotations', 'quotations.selected_proposal_id', '=', 'proposal_items.supplier_proposal_id')
            ->where('quotations.project_id', $project->id)
            ->whereIn('quotations.status', self::QUOTED)
            ->get(['proposal_items.unit_price', 'quotation_items.quantity', 'quotation_items.unit_id', 'quotation_items.itemable_type', 'quotation_items.itemable_id'])
            ->groupBy(fn ($q) => $q->itemable_type.':'.$q->itemable_id);

        $rows = [];
        foreach ($planned as $item) {
            $matches = $quoted->get($item->itemable_type.':'.$item->itemable_id);
            if ($matches === null) {
                continue;
            }
            $sameUnit = $matches->firstWhere('unit_id', $item->unit_id);
            $match = $sameUnit ?? $matches->first();
            $rows[] = [
                'description' => $item->description,
                'unit' => $item->unit->symbol,
                'planned_quantity' => (string) $item->quantity,
                'planned_unit' => (string) $item->unit_cost,
                'quoted_quantity' => (string) $match->quantity,
                'quoted_unit' => (string) $match->unit_price,
                'difference' => $sameUnit ? Decimal::money(Decimal::sub((string) $match->unit_price, (string) $item->unit_cost)) : null,
                'compatible' => $sameUnit !== null,
            ];
        }

        return $rows;
    }
}
