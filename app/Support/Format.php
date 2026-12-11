<?php

namespace App\Support;

use App\Services\Organizations\CurrentOrganization;
use DateTimeInterface;
use IntlDateFormatter;
use NumberFormatter;

/**
 * Formatação de datas, números e moeda conforme o idioma da interface (RF-145).
 * Datas: pt_BR e es = DD/MM/AAAA; en = MM/DD/YYYY. A moeda vem da empresa (padrão BRL), não do idioma.
 * Os valores ficam no banco no formato padrão e só são convertidos na tela (TCC, Quadro 7).
 */
class Format
{
    private const DATE_PATTERNS = ['en' => 'MM/dd/yyyy'];

    private const DEFAULT_DATE_PATTERN = 'dd/MM/yyyy';

    public static function date(?DateTimeInterface $date, ?string $locale = null): string
    {
        if ($date === null) {
            return '—';
        }
        $locale ??= app()->getLocale();
        $pattern = self::DATE_PATTERNS[$locale] ?? self::DEFAULT_DATE_PATTERN;

        return self::dateFormatter($locale, $pattern)->format($date);
    }

    public static function dateTime(?DateTimeInterface $date, ?string $locale = null): string
    {
        if ($date === null) {
            return '—';
        }
        $locale ??= app()->getLocale();
        $pattern = (self::DATE_PATTERNS[$locale] ?? self::DEFAULT_DATE_PATTERN).' HH:mm';

        return self::dateFormatter($locale, $pattern)->format($date);
    }

    /** Número com separadores do idioma. Recebe string (numeric do banco) para não perder precisão no cálculo. */
    public static function number(string|int|float|null $value, int $decimals = 2, ?string $locale = null): string
    {
        $formatter = new NumberFormatter($locale ?? app()->getLocale(), NumberFormatter::DECIMAL);
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);

        // A conversão para float é só para exibir: numeric(14,2) cabe com folga na precisão do float
        return $formatter->format((float) ($value ?? 0));
    }

    public static function money(string|int|float|null $value, ?string $currency = null, ?string $locale = null): string
    {
        $currency ??= app(CurrentOrganization::class)->get()?->setting('currency') ?? 'BRL';
        $formatter = new NumberFormatter($locale ?? app()->getLocale(), NumberFormatter::CURRENCY);

        return $formatter->formatCurrency((float) ($value ?? 0), $currency);
    }

    public static function percent(string|int|float|null $value, int $decimals = 0, ?string $locale = null): string
    {
        return self::number($value, $decimals, $locale).'%';
    }

    /** CPF (000.000.000-00) ou CNPJ (00.000.000/0000-00) a partir dos dígitos gravados. */
    public static function document(?string $digits): string
    {
        return match (strlen((string) $digits)) {
            11 => preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/', '$1.$2.$3-$4', $digits),
            14 => preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/', '$1.$2.$3/$4-$5', $digits),
            default => (string) $digits,
        };
    }

    private static function dateFormatter(string $locale, string $pattern): IntlDateFormatter
    {
        return new IntlDateFormatter(
            $locale,
            IntlDateFormatter::NONE,
            IntlDateFormatter::NONE,
            config('app.timezone'),
            IntlDateFormatter::GREGORIAN,
            $pattern,
        );
    }
}
