<?php

use App\Services\Budgets\BudgetCalculator;

// Cálculos do orçamento (RN-043, RN-045)

beforeEach(fn () => $this->calc = new BudgetCalculator);

test('CA-036 item com quantidade 50 × custo unitário R$ 20,00 = R$ 1.000,00 (RN-043)', function () {
    expect($this->calc->itemTotal('50', '20.00'))->toBe('1000.00');
});

test('CA-037 o custo direto é a soma dos itens', function () {
    expect($this->calc->directCost(['1000.00', '2500.50', '0.25']))->toBe('3500.75');
});

test('CA-038 custo direto R$ 10.000,00 com BDI 20% = total R$ 12.000,00 (RN-045)', function () {
    expect($this->calc->totals(['10000.00'], '20.00'))
        ->toBe(['direct_cost' => '10000.00', 'bdi_amount' => '2000.00', 'total' => '12000.00']);
});

test('RN-045 BDI com casas decimais arredonda o valor do BDI para centavos', function () {
    // 46.138,00 × 22,5% = 10.381,05
    expect($this->calc->totals(['46138.00'], '22.50'))
        ->toBe(['direct_cost' => '46138.00', 'bdi_amount' => '10381.05', 'total' => '56519.05']);
});

test('RN-045 BDI zero mantém o total igual ao custo direto', function () {
    expect($this->calc->totals(['1234.56'], '0')['total'])->toBe('1234.56');
});

test('CA-037 orçamento sem itens tem total zero', function () {
    expect($this->calc->totals([], '20')['total'])->toBe('0.00');
});
