<?php

namespace App\Services\Costs;

use App\Enums\CostType;
use App\Enums\QuotationStatus;
use App\Models\Expense;
use App\Models\Project;
use App\Models\ProposalItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Support\Decimal;

/**
 * Cotado × realizado da obra (RF-112, RN-046).
 * O CanteiroPulse não faz orçamento (decisão de 11/12/2026): o previsto virá do valor das atividades.
 *
 * - Cotado: itens das propostas ESCOLHIDAS nas cotações aprovadas ou encerradas (proposal_items).
 * - Realizado: despesas lançadas (expenses).
 * Cada valor vem da sua própria tabela; nada é somado entre as duas colunas.
 */
class CostComparison
{
    private const QUOTED = [QuotationStatus::Approved->value, QuotationStatus::Closed->value];

    /**
     * @return array{rows: array<string, array{quoted: string, actual: string}>, totals: array<string, string>}
     */
    public function forProject(Project $project): array
    {
        $quoted = $this->quotedByType($project);
        $actual = Expense::where('project_id', $project->id)
            ->groupBy('cost_type')->selectRaw('cost_type, sum(amount) as total')->pluck('total', 'cost_type');

        $rows = [];
        foreach (CostType::cases() as $type) {
            $rows[$type->value] = [
                'quoted' => Decimal::money((string) ($quoted[$type->value] ?? '0')),
                'actual' => Decimal::money((string) ($actual[$type->value] ?? '0')),
            ];
        }

        $selectedTotals = $this->selectedProposals($project)->get(['supplier_proposals.items_total', 'supplier_proposals.total']);

        return [
            'rows' => $rows,
            'totals' => [
                'quoted_items' => Decimal::money(Decimal::sum($selectedTotals->pluck('items_total')->map(fn ($v) => (string) $v))),
                'quoted_total' => Decimal::money(Decimal::sum($selectedTotals->pluck('total')->map(fn ($v) => (string) $v))),
                'actual_total' => Decimal::money(Decimal::sum($actual->map(fn ($v) => (string) $v))),
            ],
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
}
