<?php

namespace App\Services\Quotations;

use App\Exceptions\BusinessRuleException;
use App\Support\Decimal;

/**
 * Cálculos da proposta de fornecedor (RN-031 a RN-035). Sem banco: recebe e devolve texto decimal.
 *
 *   Subtotal do item = Quantidade × Preço unitário            (RN-031)
 *   Total da proposta = Soma dos subtotais + Frete − Desconto  (RN-032)
 *   O total nunca pode ficar negativo                          (RN-033)
 */
class ProposalCalculator
{
    public function subtotal(string $quantity, string $unitPrice): string
    {
        return Decimal::money(Decimal::mul($quantity, $unitPrice));
    }

    /**
     * @param  iterable<string>  $subtotals
     * @return array{items_total: string, total: string}
     *
     * @throws BusinessRuleException quando o desconto deixa o total negativo (RN-033)
     */
    public function totals(iterable $subtotals, string $freight = '0', string $discount = '0'): array
    {
        $itemsTotal = Decimal::money(Decimal::sum($subtotals));
        $total = Decimal::money(Decimal::sub(Decimal::sum([$itemsTotal, $freight]), $discount));

        if (Decimal::isNegative($total)) {
            throw new BusinessRuleException(__('quotations.negative_total'));
        }

        return ['items_total' => $itemsTotal, 'total' => $total];
    }

    /**
     * Menor total entre as propostas comparáveis (RN-034, RN-035). Empate: todas as empatadas são "a menor".
     *
     * @param  array<int|string, string>  $totals  id da proposta => total
     * @return list<int|string> ids das propostas de menor total (vazio se não houver propostas)
     */
    public function lowest(array $totals): array
    {
        if ($totals === []) {
            return [];
        }

        $min = null;
        foreach ($totals as $total) {
            if ($min === null || Decimal::compare($total, $min) < 0) {
                $min = $total;
            }
        }

        return array_keys(array_filter($totals, fn ($total) => Decimal::compare($total, $min) === 0));
    }
}
