<?php

use App\Support\Format;
use Carbon\CarbonImmutable;

// RF-145: conversão de formatos conforme o idioma

$date = CarbonImmutable::create(2026, 3, 25, 14, 30, 0, 'America/Sao_Paulo');

test('datas: pt_BR e es em DD/MM/AAAA, en em MM/DD/YYYY', function (string $locale, string $expected) use ($date) {
    expect(Format::date($date, $locale))->toBe($expected);
})->with([
    ['pt_BR', '25/03/2026'],
    ['es', '25/03/2026'],
    ['en', '03/25/2026'],
]);

test('data e hora seguem o idioma', function () use ($date) {
    expect(Format::dateTime($date, 'pt_BR'))->toBe('25/03/2026 14:30')
        ->and(Format::dateTime($date, 'en'))->toBe('03/25/2026 14:30');
});

test('data vazia aparece como traço', function () {
    expect(Format::date(null))->toBe('—');
});

test('números usam o separador decimal do idioma', function (string $locale, string $expected) {
    expect(Format::number('1234567.891', 2, $locale))->toBe($expected);
})->with([
    ['pt_BR', '1.234.567,89'],
    ['en', '1,234,567.89'],
]);

test('a moeda é independente do idioma', function () {
    // Mesmo valor em reais, escrito à maneira de cada idioma (espaços do intl normalizados)
    $brl = fn (string $locale) => preg_replace('/\s/u', ' ', Format::money('1234.5', 'BRL', $locale));

    expect($brl('pt_BR'))->toBe('R$ 1.234,50')
        ->and($brl('en'))->toBe('R$1,234.50')
        ->and(preg_replace('/\s/u', ' ', Format::money('99.9', 'USD', 'en')))->toBe('$99.90');
});

test('percentual', function () {
    expect(Format::percent('74.4', 0, 'pt_BR'))->toBe('74%')
        ->and(Format::percent('2.5', 1, 'pt_BR'))->toBe('2,5%');
});
