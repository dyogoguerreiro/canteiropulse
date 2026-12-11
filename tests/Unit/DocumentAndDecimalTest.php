<?php

use App\Http\Requests\Projects\ProjectRequest;
use App\Rules\CpfCnpj;
use App\Support\Format;

// Validação de CPF/CNPJ (fornecedores) e conversão de valores digitados

test('CPF e CNPJ válidos são aceitos pelos dígitos verificadores', function () {
    expect(CpfCnpj::validCpf('52998224725'))->toBeTrue()
        ->and(CpfCnpj::validCnpj('11222333000181'))->toBeTrue();
});

test('CPF e CNPJ com dígito errado ou repetidos são recusados', function () {
    expect(CpfCnpj::validCpf('52998224724'))->toBeFalse()
        ->and(CpfCnpj::validCpf('11111111111'))->toBeFalse()
        ->and(CpfCnpj::validCnpj('11222333000180'))->toBeFalse()
        ->and(CpfCnpj::validCnpj('00000000000000'))->toBeFalse();
});

test('documento é exibido com a pontuação de CPF ou CNPJ', function () {
    expect(Format::document('52998224725'))->toBe('529.982.247-25')
        ->and(Format::document('11222333000181'))->toBe('11.222.333/0001-81');
});

test('RF-145 valores digitados em pt/es e em en viram decimal com ponto, sem float', function () {
    expect(ProjectRequest::decimal('1.234,56'))->toBe('1234.56')
        ->and(ProjectRequest::decimal('1,234.56'))->toBe('1234.56')
        ->and(ProjectRequest::decimal('35,5'))->toBe('35.5')
        ->and(ProjectRequest::decimal('1234.56'))->toBe('1234.56')
        ->and(ProjectRequest::decimal(''))->toBeNull();
});
