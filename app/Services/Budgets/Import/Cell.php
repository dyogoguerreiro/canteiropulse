<?php

namespace App\Services\Budgets\Import;

use App\Support\Decimal;

/**
 * Normalização dos valores das células (porte de calccode/modelos/comum.py).
 * Números saem como string, para os cálculos com bcmath (nunca float nos totais).
 */
final class Cell
{
    /** Maiúsculas, sem acento, espaços simples: para comparar títulos ("Descrição" = "DESCRICAO"). */
    public static function norm(mixed $value): string
    {
        $text = (string) ($value ?? '');
        $text = \Normalizer::normalize($text, \Normalizer::FORM_D) ?: $text;
        $text = preg_replace('/\p{Mn}+/u', '', $text) ?? $text;            // tira os acentos
        $text = preg_replace('/[\x{200B}\x{FEFF}]/u', '', $text) ?? $text; // espaços de largura zero

        return trim(preg_replace('/\s+/u', ' ', mb_strtoupper($text)) ?? '');
    }

    /** Texto limpo ou null. Número inteiro vira "2", e não "2.0". */
    public static function text(mixed $value): ?string
    {
        if ($value === null || is_bool($value)) {
            return null;
        }
        if (is_float($value) && floor($value) === $value && abs($value) < 1e15) {
            $value = (string) (int) $value;
        }
        $text = trim(preg_replace('/[\x{200B}\x{FEFF}]/u', '', (string) $value) ?? '');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;

        return $text === '' ? null : $text;
    }

    /** Valor em dinheiro (centavos) ou null se a célula não for número. */
    public static function money(mixed $value): ?string
    {
        $n = self::number($value, 6);

        return $n === null ? null : Decimal::money($n);
    }

    /** Número de item ("4.1.2"; aceita vírgula e "1.0" = "1") ou null se a célula não for um número de item. */
    public static function itemNumber(mixed $value): ?string
    {
        $text = self::text($value);
        if ($text === null) {
            return null;
        }
        $text = str_replace(',', '.', $text);

        return preg_match('/^\d+(\.\d+)*$/', $text) === 1 ? preg_replace('/^(\d+)\.0$/', '$1', $text) : null;
    }

    /** Número da célula como string decimal (até 8 casas, sem zeros sobrando) ou null se não for número. */
    public static function number(mixed $value, int $scale = 8): ?string
    {
        if (is_bool($value) || ! (is_int($value) || is_float($value))) {
            return null;
        }
        if (is_float($value) && ! is_finite($value)) {
            return null;
        }
        $text = number_format((float) $value, $scale, '.', '');
        $text = rtrim(rtrim($text, '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
