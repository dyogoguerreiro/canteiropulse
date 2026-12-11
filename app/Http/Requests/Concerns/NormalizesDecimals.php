<?php

namespace App\Http\Requests\Concerns;

/**
 * Valores digitados no formato brasileiro ("1.234,56") ou inglês ("1,234.56") viram "1234.56"
 * antes da validação, sem passar por float. Valores já com ponto decimal ("1234.56") ficam como estão.
 */
trait NormalizesDecimals
{
    public static function decimal(mixed $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        // O último separador é o decimal: "1.234,56" (pt/es) ou "1,234.56" (en)
        $comma = strrpos($value, ',');
        $dot = strrpos($value, '.');
        if ($comma !== false && ($dot === false || $comma > $dot)) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif ($comma !== false) {
            $value = str_replace(',', '', $value);
        }

        return $value;
    }

    /** Converte os campos indicados da requisição (aceita "prices.*" para listas). */
    protected function normalizeDecimals(string ...$fields): void
    {
        $merge = [];
        foreach ($fields as $field) {
            if (str_ends_with($field, '.*')) {
                $key = substr($field, 0, -2);
                $list = $this->input($key);
                if (is_array($list)) {
                    $merge[$key] = array_map(fn ($v) => is_scalar($v) || $v === null ? self::decimal($v) : $v, $list);
                }
            } elseif ($this->has($field) && is_scalar($this->input($field))) {
                $merge[$field] = self::decimal($this->input($field));
            }
        }
        $this->merge($merge);
    }
}
