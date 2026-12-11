<?php

use App\Exceptions\BusinessRuleException;
use App\Services\Quotations\ProposalCalculator;

// Cálculos da proposta (RN-031 a RN-035)

beforeEach(fn () => $this->calc = new ProposalCalculator);

test('CA-028 quantidade 100 × R$ 35,00 = subtotal R$ 3.500,00 (RN-031)', function () {
    expect($this->calc->subtotal('100', '35.00'))->toBe('3500.00');
});

test('RN-031 subtotal com quantidade fracionada arredonda para centavos (meio para cima)', function () {
    expect($this->calc->subtotal('2.5000', '10.01'))->toBe('25.03')   // 25,025 → 25,03
        ->and($this->calc->subtotal('0.3333', '3.00'))->toBe('1.00'); // 0,9999 → 1,00
});

test('CA-029 subtotal R$ 3.500,00 + frete R$ 100,00 − desconto R$ 50,00 = R$ 3.550,00 (RN-032)', function () {
    expect($this->calc->totals(['3500.00'], '100.00', '50.00'))
        ->toBe(['items_total' => '3500.00', 'total' => '3550.00']);
});

test('RN-032 soma vários subtotais sem erro de arredondamento de float', function () {
    // Em float, 0,1 + 0,2 = 0,30000000000000004
    expect($this->calc->totals(['0.10', '0.20'])['total'])->toBe('0.30')
        ->and($this->calc->totals(array_fill(0, 1000, '0.01'))['total'])->toBe('10.00');
});

test('RN-033 desconto que deixaria o total negativo é recusado', function () {
    $this->calc->totals(['100.00'], '0', '100.01');
})->throws(BusinessRuleException::class);

test('RN-033 desconto igual ao valor dá total zero, que é permitido', function () {
    expect($this->calc->totals(['100.00'], '0', '100.00')['total'])->toBe('0.00');
});

test('RN-035 identifica a menor proposta entre as comparáveis', function () {
    expect($this->calc->lowest([10 => '22667.00', 11 => '22351.00', 12 => '24370.00']))->toBe([11]);
});

test('RN-035 empate: todas as propostas de menor total são destacadas', function () {
    expect($this->calc->lowest([1 => '500.00', 2 => '499.99', 3 => '499.99']))->toBe([2, 3]);
});

test('RN-034 sem propostas comparáveis não há menor proposta', function () {
    expect($this->calc->lowest([]))->toBe([]);
});
