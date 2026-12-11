<?php

namespace App\Services\Budgets;

use App\Enums\QuotationStatus;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\QuotationItem;
use App\Support\Decimal;

/**
 * Previsto × cotado × realizado por insumo (CanteiroPulse, etapa 3; RN-046: cada valor da sua tabela).
 *
 * - Previsto: lista de insumos do orçamento (quantidade × preço de referência).
 * - Cotado: preço da proposta ESCOLHIDA nas cotações aprovadas/encerradas, ligada pela chave do insumo.
 * - Realizado: despesas lançadas com a chave do insumo.
 */
class InputTracking
{
    private const QUOTED = [QuotationStatus::Approved->value, QuotationStatus::Closed->value];

    public function __construct(private readonly BudgetInputs $inputs) {}

    /** @return array BudgetInputs::forBudget() + quoted/actual por linha e totais. */
    public function forBudget(Budget $budget): array
    {
        $result = $this->inputs->forBudget($budget);

        $items = QuotationItem::query()
            ->join('quotations', 'quotations.id', '=', 'quotation_items.quotation_id')
            ->leftJoin('proposal_items', fn ($j) => $j->on('proposal_items.quotation_item_id', '=', 'quotation_items.id')
                ->on('proposal_items.supplier_proposal_id', '=', 'quotations.selected_proposal_id'))
            ->where('quotations.project_id', $budget->project_id)
            ->whereNotNull('quotation_items.budget_input_key')
            ->where('quotations.status', '<>', QuotationStatus::Cancelled->value)
            ->get(['quotation_items.budget_input_key', 'quotation_items.quantity', 'quotations.id as quotation_id', 'quotations.code',
                'quotations.status', 'proposal_items.unit_price as selected_price', 'proposal_items.subtotal as selected_subtotal'])
            ->groupBy('budget_input_key');

        $actual = Expense::where('project_id', $budget->project_id)->whereNotNull('budget_input_key')
            ->groupBy('budget_input_key')->selectRaw('budget_input_key, sum(amount) as total')->pluck('total', 'budget_input_key');

        $totals = ['planned' => '0', 'quoted' => '0', 'quoted_planned' => '0', 'actual' => '0'];
        foreach ($result['inputs'] as &$row) {
            $group = $items->get($row['key'], collect());
            $approved = $group->filter(fn ($i) => in_array($i->status instanceof \BackedEnum ? $i->status->value : $i->status, self::QUOTED, true)
                && $i->selected_price !== null);
            $row['quotations'] = $group->map(fn ($i) => ['id' => $i->quotation_id, 'code' => $i->code])->unique('id')->values()->all();
            $row['quoted_total'] = $approved->isEmpty() ? null : Decimal::money(Decimal::sum($approved->map(fn ($i) => (string) $i->selected_subtotal)));
            $row['quoted_quantity'] = $approved->isEmpty() ? null : Decimal::sum($approved->map(fn ($i) => (string) $i->quantity));
            $row['quoted_price'] = $approved->isEmpty() ? null : Decimal::money(Decimal::div($row['quoted_total'], $row['quoted_quantity']));
            $row['actual'] = isset($actual[$row['key']]) ? Decimal::money((string) $actual[$row['key']]) : null;
            // Diferença do cotado sobre o previsto da MESMA quantidade (positivo = mais caro que a referência)
            $row['variance'] = null;
            if ($row['quoted_total'] !== null && $row['unit_price'] !== null) {
                $plannedSame = Decimal::money(Decimal::mul($row['quoted_quantity'], $row['unit_price']));
                $row['variance'] = Decimal::money(Decimal::sub($row['quoted_total'], $plannedSame));
                $totals['quoted'] = bcadd($totals['quoted'], $row['quoted_total'], 2);
                $totals['quoted_planned'] = bcadd($totals['quoted_planned'], $plannedSame, 2);
            }
            $totals['planned'] = bcadd($totals['planned'], $row['total'], 2);
            $totals['actual'] = bcadd($totals['actual'], $row['actual'] ?? '0', 2);
        }
        unset($row);
        $result['tracking'] = $totals;

        return $result;
    }
}
