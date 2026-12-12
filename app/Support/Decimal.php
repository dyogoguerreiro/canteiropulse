<?php

namespace App\Support;

/**
 * Contas de dinheiro e quantidade com bcmath (texto com casas decimais exatas), nunca com float.
 * Exemplo do problema evitado: em float, 0,1 + 0,2 = 0,30000000000000004.
 * As contas intermediárias usam 6 casas; o valor final em reais é arredondado para 2 casas
 * (meio para cima, como na calculadora: 0,005 vira 0,01).
 */
final class Decimal
{
    private const SCALE = 6;

    public static function mul(string $a, string $b): string
    {
        return bcmul($a, $b, self::SCALE);
    }

    public static function div(string $a, string $b): string
    {
        return bcdiv($a, $b, self::SCALE);
    }

    public static function sub(string $a, string $b): string
    {
        return bcsub($a, $b, self::SCALE);
    }

    /** Soma qualquer quantidade de valores (lista vazia = 0). */
    public static function sum(iterable $values): string
    {
        $total = '0';
        foreach ($values as $value) {
            $total = bcadd($total, (string) $value, self::SCALE);
        }

        return $total;
    }

    /** Arredonda para centavos. */
    public static function money(string $value): string
    {
        return bcround($value, 2);
    }

    /** |a − b| ≤ tolerância (ex.: soma lida × total do Excel, com arredondamentos). */
    public static function near(string $a, string $b, string $tolerance): bool
    {
        return bccomp(ltrim(bcsub($a, $b, self::SCALE), '-'), $tolerance, self::SCALE) <= 0;
    }

    public static function compare(string $a, string $b): int
    {
        return bccomp($a, $b, self::SCALE);
    }

    public static function isNegative(string $value): bool
    {
        return self::compare($value, '0') < 0;
    }
}
