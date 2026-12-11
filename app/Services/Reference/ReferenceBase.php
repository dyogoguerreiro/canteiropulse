<?php

namespace App\Services\Reference;

use App\Models\Budget;
use App\Models\ReferenceComposition;
use App\Services\Budgets\Import\Cell;

/**
 * Consulta à base SEINFRA/SINAPI (etapa 2b). A versão preferida é a da tabela de preços do orçamento
 * (ex.: SEINFRA 028.1, SINAPI 10/2026); sem ela, a versão mais recente do mesmo regime.
 */
class ReferenceBase
{
    /** @var array<string, ?ReferenceComposition> */
    private array $cache = [];

    private ?bool $available = null;

    public function available(): bool
    {
        return $this->available ??= ReferenceComposition::query()->exists();
    }

    public function find(?string $source, ?string $code, ?Budget $budget): ?ReferenceComposition
    {
        $source = $this->source($source);
        $code = trim((string) $code);
        if ($source === null || $code === '' || ! $this->available()) {
            return null;
        }
        $regime = $budget?->regime ?: 'desonerada';
        $version = $this->versionFor($source, $budget);
        $key = "$source|$regime|$version|$code";
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        $query = ReferenceComposition::query()->where(['source' => $source, 'regime' => $regime, 'code' => $code]);
        $found = ($version ? (clone $query)->where('version', $version)->first() : null) ?? $query->orderByDesc('version')->first();

        return $this->cache[$key] = $found?->load('items');
    }

    private function source(?string $source): ?string
    {
        $s = Cell::norm($source);

        return match (true) {
            str_contains($s, 'SEINFRA') => 'SEINFRA',
            str_contains($s, 'SINAPI') => 'SINAPI',
            default => null,
        };
    }

    private function versionFor(string $source, ?Budget $budget): ?string
    {
        foreach ($budget?->price_tables ?? [] as $table) {
            if (Cell::norm($table['source'] ?? '') !== $source || empty($table['ref'])) {
                continue;
            }
            $ref = trim((string) $table['ref']);
            if (preg_match('#^(\d{1,2})/(\d{4})$#', $ref, $m)) {
                return $m[2].'-'.str_pad($m[1], 2, '0', STR_PAD_LEFT);
            }

            return $ref;
        }

        return null;
    }
}
