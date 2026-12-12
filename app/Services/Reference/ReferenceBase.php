<?php

namespace App\Services\Reference;

use App\Models\Budget;
use App\Models\ReferenceComposition;
use App\Services\Budgets\Import\Cell;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Consulta à base SEINFRA/SINAPI (etapa 2b). A versão preferida é a da tabela de preços do orçamento
 * (ex.: SEINFRA 028.1, SINAPI 10/2026); sem ela, a versão mais recente do mesmo regime.
 */
class ReferenceBase
{
    /** @var array<string, ?ReferenceComposition> */
    private array $cache = [];

    private ?bool $available = null;

    private bool $thresholdsSet = false;

    /** Chave "FONTE|CÓDIGO" usada por codesWithItems(). */
    public function key(?string $source, ?string $code): string
    {
        return ($this->source($source) ?? '').'|'.trim((string) $code);
    }

    /**
     * Quais (fonte, código) têm composição com insumos na base, no regime do orçamento, numa consulta só (etapa 9).
     *
     * @param  list<array{0: ?string, 1: ?string}>  $pairs
     * @return array<string, true> chave key() => true
     */
    public function codesWithItems(array $pairs, ?Budget $budget): array
    {
        $codes = collect($pairs)->filter(fn ($p) => $this->source($p[0]) !== null && trim((string) $p[1]) !== '');
        if ($codes->isEmpty() || ! $this->available()) {
            return [];
        }

        return ReferenceComposition::query()->where('regime', $budget?->regime ?: 'desonerada')
            ->whereIn('code', $codes->map(fn ($p) => trim((string) $p[1]))->unique()->values())
            ->whereHas('items')->get(['source', 'code'])
            ->mapWithKeys(fn ($r) => [$r->source.'|'.$r->code => true])->all();
    }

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

    /**
     * Etapa 9: composições da base com descrição parecida (pg_trgm), no regime do orçamento.
     * Nota = maior entre a semelhança do texto inteiro e a das palavras; mesma unidade ganha um pouco.
     * Cada código aparece uma vez, na versão preferida do orçamento ou na mais recente.
     *
     * @return Collection<int, ReferenceComposition> com o atributo score (0 a 1)
     */
    public function search(string $text, ?Budget $budget, ?string $unit = null, int $limit = 8): Collection
    {
        $query = mb_strtolower(Str::ascii(trim($text)));
        if (mb_strlen($query) < 3 || ! $this->available()) {
            return collect();
        }
        // Limites menores que o padrão (0,3 e 0,6): descrições de orçamento costumam ser curtas (uma vez por conexão)
        if (! $this->thresholdsSet) {
            DB::select("select set_config('pg_trgm.similarity_threshold', '0.2', false), set_config('pg_trgm.word_similarity_threshold', '0.45', false)");
            $this->thresholdsSet = true;
        }
        $preferred = array_filter(['SEINFRA' => $this->versionFor('SEINFRA', $budget), 'SINAPI' => $this->versionFor('SINAPI', $budget)]);

        return ReferenceComposition::query()
            ->select('*')
            ->selectRaw('greatest(similarity(search_text, ?), word_similarity(?, search_text))
                + case when lower(unit) = lower(?) then 0.05 else 0 end as score', [$query, $query, (string) $unit])
            ->where('regime', $budget?->regime ?: 'desonerada')
            ->whereRaw('(search_text % ? or ? <% search_text)', [$query, $query])
            ->orderByDesc('score')->orderByRaw('similarity(search_text, ?) desc', [$query])->orderByDesc('version')
            ->limit($limit * 4)->get()
            ->sortByDesc(fn ($r) => [round((float) $r->score, 3), ($preferred[$r->source] ?? null) === $r->version ? 1 : 0, $r->version])
            ->unique(fn ($r) => $r->source.'|'.$r->code)
            ->take($limit)->values();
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
