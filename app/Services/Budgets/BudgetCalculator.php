<?php

namespace App\Services\Budgets;

use App\Support\Decimal;

/**
 * Cálculos do orçamento (RN-043, RN-045). Sem banco: recebe e devolve texto decimal.
 *
 *   Custo do item = Quantidade × Custo unitário          (RN-043)
 *   Custo direto  = Soma dos custos dos itens
 *   Valor do BDI  = Custo direto × BDI% ÷ 100             (RN-045: BDI aplicado sobre o custo direto)
 *   Total         = Custo direto + Valor do BDI           (CA-038: 10.000,00 com 20% = 12.000,00)
 */
class BudgetCalculator
{
    public function itemTotal(string $quantity, string $unitCost): string
    {
        return Decimal::money(Decimal::mul($quantity, $unitCost));
    }

    /** @param iterable<string> $itemTotals */
    public function directCost(iterable $itemTotals): string
    {
        return Decimal::money(Decimal::sum($itemTotals));
    }

    public function bdiAmount(string $directCost, string $bdiPercent): string
    {
        return Decimal::money(Decimal::div(Decimal::mul($directCost, $bdiPercent), '100'));
    }

    /** @return array{direct_cost: string, bdi_amount: string, total: string} */
    public function totals(iterable $itemTotals, string $bdiPercent): array
    {
        $direct = $this->directCost($itemTotals);
        $bdi = $this->bdiAmount($direct, $bdiPercent);

        return ['direct_cost' => $direct, 'bdi_amount' => $bdi, 'total' => Decimal::money(Decimal::sum([$direct, $bdi]))];
    }
}
