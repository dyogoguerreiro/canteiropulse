<?php

use App\Services\Audit\AuditLogger;

// RNF-013 e LGPD (RNF-032 a RNF-034): a auditoria nunca grava segredos e mascara documentos

test('senhas e tokens nunca vão para o log', function () {
    $clean = app(AuditLogger::class)->sanitize([
        'name' => 'Ana',
        'password' => 'segredo',
        'current_password' => 'segredo',
        'remember_token' => 'abc',
        'token' => 'xyz',
    ]);

    expect($clean)->toBe(['name' => 'Ana']);
});

test('CPF, CNPJ e e-mail são mascarados', function () {
    $clean = app(AuditLogger::class)->sanitize([
        'document' => '12.345.678/0001-90',
        'email' => 'joao@empresa.com',
    ]);

    expect($clean['document'])->toBe('****************90')
        ->and($clean['email'])->toBe('jo***@empresa.com');
});
