<?php

namespace App\Services\Budgets\Import;

use App\Support\Decimal;

/**
 * Lê o orçamento em Excel no padrão do escritório (docs/FORMATO_ORCAMENTO.md).
 * Porte de calccode/modelos/orcamento.py e composicoes.py, que já leem os orçamentos-modelo do banco.
 *
 * As abas são reconhecidas pelo CONTEÚDO, porque o nome muda de arquivo para arquivo
 * (ORÇAMENTO, ORC_CD, ORC_GERAL...; COMP.UNIT., COMPOSIÇÃO ou arquivo separado).
 *
 * Níveis da estrutura: 1 = etapa, 2 = subetapa, 3 = serviço (linha com código ou unidade).
 */
final class BudgetWorkbookReader
{
    private const ITEM_NUMBER = '/^\d+(\.\d+)*$/';

    private const TABLE = '/TABELA\s+(SEINFRA|SINAPI|SICRO|ORSE)\s+([\d.\/]+)\s*(N[ÃA]O\s+DESONERAD[AO]|DESONERAD[AO]|ONERAD[AO])?/iu';

    private const COMPOSITION_TITLE = '/^(\d+(?:\.\d+)*)\.?\s+(\S+)\s+(.+?)(?:\s*\(([^()]{1,10})\))?\s*$/u';

    private const MONTHS = ['JANEIRO', 'FEVEREIRO', 'MARCO', 'ABRIL', 'MAIO', 'JUNHO', 'JULHO', 'AGOSTO', 'SETEMBRO', 'OUTUBRO', 'NOVEMBRO', 'DEZEMBRO'];

    /** Diferença aceita entre a soma dos serviços e o TOTAL GERAL do Excel (arredondamentos por item). */
    public const TOTAL_TOLERANCE = '0.10';

    public function __construct(private readonly WorkbookLoader $loader) {}

    /**
     * @return array{budgets: list<array>, compositions: list<array>, warnings: list<string>}
     */
    public function read(string $budgetPath, ?string $compositionsPath = null): array
    {
        $sheets = $this->loader->load($budgetPath);
        if ($compositionsPath !== null) {
            foreach ($this->loader->load($compositionsPath) as $name => $rows) {
                $sheets['[composições] '.$name] = $rows;
            }
        }

        $budgets = [];
        $compositions = [];
        $warnings = [];
        foreach ($sheets as $name => $rows) {
            if ($this->findBudgetHeader($rows) !== null) {
                $budget = $this->readBudget($name, $rows);
                // Só conta como orçamento a aba com TOTAL GERAL e serviços com valor
                // (ADM e QUANT.RESUMO têm o mesmo cabeçalho, mas não são o orçamento).
                if ($budget['declared_total'] !== null && array_filter($budget['items'], fn ($i) => $i['level'] === 3 && $i['total'] !== null) !== []) {
                    $budgets[] = $budget;
                }
            } elseif ($this->isCompositionSheet($rows)) {
                [$found, $notes] = $this->readCompositions($name, $rows);
                $compositions = [...$compositions, ...$found];
                $warnings = [...$warnings, ...$notes];
            }
        }
        if ($budgets === []) {
            $warnings[] = __('budgets.import.no_budget_sheet');
        }
        if ($compositions === []) {
            $warnings[] = __('budgets.import.no_compositions');
        }

        return ['budgets' => $budgets, 'compositions' => $compositions, 'warnings' => $warnings];
    }

    // ------------------------------------------------------------------ orçamento

    /** @return array{0: int, 1: array<string, int>}|null linha do cabeçalho e coluna de cada campo */
    private function findBudgetHeader(array $rows): ?array
    {
        foreach (array_slice($rows, 0, 80) as $i => $line) {
            $texts = array_map([Cell::class, 'norm'], $line);
            if (! in_array('ITEM', $texts, true) || ! $this->any($texts, 'DESCRI') || ! $this->any($texts, 'UNID')) {
                continue;
            }
            $col = [];
            foreach ($texts as $j => $t) {
                match (true) {
                    $t === 'ITEM' => $col['number'] ??= $j,
                    $t === 'FONTE' => $col['source'] ??= $j,
                    str_starts_with($t, 'CODIGO') => $col['code'] ??= $j,
                    str_starts_with($t, 'DESCRI') => $col['description'] ??= $j,
                    str_starts_with($t, 'UNID') => $col['unit'] ??= $j,
                    str_starts_with($t, 'QUANT') => $col['quantity'] ??= $j,
                    str_contains($t, 'S/ BDI') || str_contains($t, 'S/BDI') => $col['unit_cost'] ??= $j,
                    str_contains($t, 'C/ BDI') || str_contains($t, 'C/BDI') => $col['unit_price'] ??= $j,
                    str_contains($t, 'TOTAL') => $col['total'] ??= $j,
                    default => null,
                };
            }

            return [$i, $col];
        }

        return null;
    }

    private function readBudget(string $name, array $rows): array
    {
        [$start, $col] = $this->findBudgetHeader($rows);
        $header = $this->readHeader($rows);
        $budget = [
            'sheet' => $name, ...$header, 'regime' => $this->regime($header['tables'], $name),
            'items' => [], 'declared_total' => null, 'computed_total' => '0.00', 'budget_date' => null, 'warnings' => [],
        ];
        $byName = $this->regimeByName($name);
        if ($byName !== null && $budget['regime'] !== null && $byName !== $budget['regime']) {
            $budget['warnings'][] = __('budgets.import.regime_conflict', ['sheet' => $name, 'header' => $budget['regime'], 'name' => $byName]);
        }

        $get = fn (array $line, string $field) => isset($col[$field]) ? ($line[$col[$field]] ?? null) : null;
        $stageIndex = null;       // última etapa (nível 1)
        $subStageIndex = null;    // última subetapa sem número dentro da etapa
        $byNumber = [];           // número => índice, para achar o "pai" de 4.1.2
        $end = count($rows);

        for ($i = $start + 1; $i < count($rows); $i++) {
            $line = $rows[$i];
            $number = Cell::text($get($line, 'number'));
            if ($number !== null && str_contains(Cell::norm($number), 'TOTAL GERAL')) {
                $budget['declared_total'] = $this->money($get($line, 'total')) ?? $this->lastNumber($line);
                $end = $i;
                break;
            }
            $description = Cell::text($get($line, 'description')) ?? '';
            $code = Cell::text($get($line, 'code'));
            $unit = Cell::text($get($line, 'unit'));

            if ($number === null) {
                // Subtítulo sem número dentro da etapa (só a descrição preenchida)
                $others = array_filter($line, fn ($v, $j) => $j !== ($col['description'] ?? -1) && Cell::text($v) !== null, ARRAY_FILTER_USE_BOTH);
                if ($description !== '' && $stageIndex !== null && $others === []) {
                    $subStageIndex = $this->push($budget, 2, null, $stageIndex, $description, $i);
                }

                continue;
            }
            $number = str_replace(',', '.', $number);
            if (! preg_match(self::ITEM_NUMBER, $number)) {
                continue;
            }
            if ($code !== null || $unit !== null) {
                $parent = $this->parentOf($number, $byNumber) ?? $subStageIndex ?? $stageIndex;
                $index = $this->push($budget, 3, $number, $parent, $description, $i, [
                    'source' => Cell::text($get($line, 'source')), 'code' => $code, 'unit' => $unit,
                    'quantity' => Cell::number($get($line, 'quantity'), 4),
                    'unit_cost' => $this->money($get($line, 'unit_cost')),
                    'unit_price' => $this->money($get($line, 'unit_price')),
                    'total' => $this->money($get($line, 'total')),
                ]);
            } elseif (! str_contains($number, '.')) {
                $index = $stageIndex = $this->push($budget, 1, $number, null, $description, $i);
                $subStageIndex = null;
            } else {
                $index = $this->push($budget, 2, $number, $this->parentOf($number, $byNumber) ?? $stageIndex, $description, $i);
            }
            $byNumber[$number] = $index;
        }

        foreach (array_slice($rows, $end, 6) as $line) {
            foreach ($line as $value) {
                if (is_string($value) && ($date = $this->dateInWords($value))) {
                    $budget['budget_date'] = $date;
                    break 2;
                }
            }
        }

        $services = array_filter($budget['items'], fn ($item) => $item['level'] === 3);
        $budget['computed_total'] = Decimal::money(Decimal::sum(array_map(fn ($s) => $s['total'] ?? '0', $services)));
        if ($services === []) {
            $budget['warnings'][] = __('budgets.import.no_services', ['sheet' => $name]);
        }
        if (array_filter($services, fn ($s) => $s['total'] === null) !== []) {
            $budget['warnings'][] = __('budgets.import.missing_values', ['sheet' => $name]);
        }
        if ($budget['declared_total'] === null) {
            $budget['warnings'][] = __('budgets.import.no_grand_total', ['sheet' => $name]);
        } elseif (bccomp(Decimal::sub($budget['computed_total'], $budget['declared_total']), self::TOTAL_TOLERANCE, 2) > 0
            || bccomp(Decimal::sub($budget['declared_total'], $budget['computed_total']), self::TOTAL_TOLERANCE, 2) > 0) {
            $budget['warnings'][] = __('budgets.import.total_mismatch', ['sheet' => $name]);
        }

        return $budget;
    }

    private function push(array &$budget, int $level, ?string $number, ?int $parent, string $description, int $row, array $extra = []): int
    {
        $budget['items'][] = [
            'level' => $level, 'number' => $number, 'parent' => $parent, 'description' => $description,
            'source' => null, 'code' => null, 'unit' => null, 'quantity' => null,
            'unit_cost' => null, 'unit_price' => null, 'total' => null, ...$extra, 'excel_row' => $row + 1,
        ];

        return array_key_last($budget['items']);
    }

    /** Pai de "4.1.2": o item "4.1", se existir, senão "4". */
    private function parentOf(string $number, array $byNumber): ?int
    {
        $parts = explode('.', $number);
        while (count($parts) > 1) {
            array_pop($parts);
            if (isset($byNumber[implode('.', $parts)])) {
                return $byNumber[implode('.', $parts)];
            }
        }

        return null;
    }

    /** Cabeçalho: OBRA:, LOCAL:, MUNICÍPIO: (valor na linha de baixo), BDI e as linhas "TABELA ...". */
    private function readHeader(array $rows): array
    {
        $header = ['work' => null, 'location' => null, 'municipality' => null, 'bdi_percent' => null, 'tables' => []];
        $labels = ['OBRA:' => 'work', 'LOCAL:' => 'location', 'MUNICIPIO:' => 'municipality'];
        foreach (array_slice($rows, 0, 30) as $i => $line) {
            foreach ($line as $j => $value) {
                $t = Cell::norm($value);
                if ($t === '') {
                    continue;
                }
                if (isset($labels[$t]) && $header[$labels[$t]] === null) {
                    $below = Cell::text($rows[$i + 1][$j] ?? null);
                    if ($below !== null && ! preg_match('/^(TABELA|DATA|MUNICIPIO|LOCAL|FONTE)/', Cell::norm($below))) {
                        $header[$labels[$t]] = $below;
                    }
                } elseif (in_array($t, ['BDI UTILIZADO', 'BDI'], true) && $header['bdi_percent'] === null) {
                    foreach (array_slice($line, $j + 1, 2) as $candidate) {
                        if (($n = Cell::number($candidate)) !== null) {
                            $header['bdi_percent'] = $this->bdiPercent($n);
                            break;
                        }
                    }
                }
                if (is_string($value) && preg_match(self::TABLE, $value, $m)) {
                    $regime = Cell::norm($m[3] ?? '');
                    $header['tables'][] = [
                        'source' => mb_strtoupper($m[1]), 'ref' => rtrim($m[2], '.'),
                        'regime' => $regime === '' ? null : (str_contains($regime, 'NAO') || str_starts_with($regime, 'ONERAD') ? 'onerada' : 'desonerada'),
                        'reference' => $this->referenceBelow($rows, $i),
                    ];
                }
            }
        }

        return $header;
    }

    private function referenceBelow(array $rows, int $i): ?string
    {
        for ($k = $i + 1; $k < min($i + 3, count($rows)); $k++) {
            $joined = implode(' ', array_map(fn ($v) => (string) $v, $rows[$k]));
            if (str_contains(Cell::norm($joined), 'REFER') && preg_match('/(\d{2})\/(\d{4})/', $joined, $m)) {
                return "$m[2]-$m[1]";
            }
        }

        return null;
    }

    /** BDI do Excel (1,263 ou 0,263 ou 26,3) => percentual "26.3000". */
    private function bdiPercent(string $value): ?string
    {
        return match (true) {
            bccomp($value, '0', 8) <= 0 => null,
            bccomp($value, '1', 8) < 0 => bcmul($value, '100', 4),
            bccomp($value, '2', 8) < 0 => bcmul(bcsub($value, '1', 8), '100', 4),
            default => bcadd($value, '0', 4),
        };
    }

    /** Regime pelas tabelas do cabeçalho ou, se não der, pelo nome da aba (ORC_CD = desonerada). */
    private function regime(array $tables, string $sheet): ?string
    {
        $regimes = array_values(array_unique(array_filter(array_column($tables, 'regime'))));
        if (count($regimes) === 1) {
            return $regimes[0];
        }
        return $this->regimeByName($sheet) ?? ($regimes[0] ?? null);
    }

    /** ORC_SD / N_DES / ONERADA = onerada; ORC_CD / DESONERADA = desonerada. */
    private function regimeByName(string $sheet): ?string
    {
        $name = Cell::norm($sheet);

        return match (true) {
            str_contains($name, 'N_DES') || str_ends_with($name, '_SD') || (str_contains($name, 'ONERADA') && ! str_contains($name, 'DESONERADA')) => 'onerada',
            str_ends_with($name, '_CD') || str_contains($name, 'DESON') => 'desonerada',
            default => null,
        };
    }

    private function dateInWords(string $text): ?string
    {
        if (preg_match('/('.implode('|', self::MONTHS).')\s+(?:DE\s+)?(\d{4})/', Cell::norm($text), $m)) {
            return sprintf('%04d-%02d-01', $m[2], array_search($m[1], self::MONTHS, true) + 1);
        }

        return null;
    }

    // ------------------------------------------------------------------ composições (CPU)

    /** @return array<string, int>|null colunas do cabeçalho "Material | | FONTE | UNID | COEFICIENTE | PREÇO | TOTAL" */
    private function compositionHeader(array $line): ?array
    {
        $texts = array_map([Cell::class, 'norm'], $line);
        $source = array_search('FONTE', $texts, true);
        if ($source === false || ! $this->any($texts, 'COEF')) {
            return null;
        }
        $col = ['source' => $source];
        foreach ($texts as $j => $t) {
            match (true) {
                str_starts_with($t, 'UNID') => $col['unit'] ??= $j,
                str_starts_with($t, 'COEF') => $col['coefficient'] ??= $j,
                str_starts_with($t, 'PRECO UNIT') => $col['unit_price'] ??= $j,
                $t === 'TOTAL' => $col['total'] ??= $j,
                default => null,
            };
        }

        return $col;
    }

    private function isCompositionSheet(array $rows): bool
    {
        foreach (array_slice($rows, 0, 200) as $line) {
            if ($this->compositionHeader($line) !== null) {
                return true;
            }
        }

        return false;
    }

    /** @return array{0: list<array>, 1: list<string>} */
    private function readCompositions(string $sheet, array $rows): array
    {
        $found = [];
        $warnings = [];
        $current = null;
        $col = null;
        $category = null;
        foreach ($rows as $i => $line) {
            $first = Cell::text($line[0] ?? null);
            if (($header = $this->compositionHeader($line)) !== null) {
                [$col, $category] = [$header, $first];

                continue;
            }
            $rest = array_filter(array_slice($line, 1), fn ($v) => Cell::text($v) !== null);
            if ($first !== null && $rest === []) {
                if (preg_match(self::COMPOSITION_TITLE, $first, $m) && str_contains(explode(' ', $first)[0], '.')) {
                    $found[] = ['sheet' => $sheet, 'number' => $m[1], 'code' => $m[2], 'description' => trim($m[3]),
                        'unit' => $m[4] ?? null, 'source' => null, 'unit_cost' => null, 'excel_row' => $i + 1, 'items' => []];
                    $current = array_key_last($found);
                    $col = null;
                }

                continue;
            }
            if ($current === null || $col === null) {
                continue;
            }
            $labels = array_map([Cell::class, 'norm'], array_filter($line, 'is_string'));
            if ($this->any($labels, 'VALOR')) {
                $found[$current]['unit_cost'] = $this->lastNumber($line, 4);
                $col = null;

                continue;
            }
            if ($this->any($labels, 'TOTAL') || $first === null) {
                continue;
            }
            $get = fn (string $field) => isset($col[$field]) ? ($line[$col[$field]] ?? null) : null;
            $found[$current]['items'][] = [
                'category' => $category, 'source' => Cell::text($get('source')), 'code' => $first,
                'description' => Cell::text($line[1] ?? null) ?? '', 'unit' => Cell::text($get('unit')),
                'coefficient' => Cell::number($get('coefficient'), 7),
                'unit_price' => Cell::number($get('unit_price'), 4), 'total' => Cell::number($get('total'), 4),
            ];
        }

        foreach ($found as &$composition) {
            $sources = array_values(array_unique(array_filter(array_column($composition['items'], 'source'))));
            $same = null;
            foreach ($composition['items'] as $item) {
                if (ltrim(Cell::norm($item['code']), '0') === ltrim(Cell::norm($composition['code']), '0')) {
                    $same = $item['source'];
                    break;
                }
            }
            $composition['source'] = str_starts_with(Cell::norm($composition['code']), 'COMP')
                ? 'PRÓPRIA' : ($same ?? (count($sources) === 1 ? $sources[0] : null));
            if ($composition['unit_cost'] === null) {
                $warnings[] = __('budgets.import.composition_without_value', ['number' => $composition['number'], 'code' => $composition['code']]);
            }
        }

        return [$found, $warnings];
    }

    // ------------------------------------------------------------------ auxiliares

    private function any(array $texts, string $prefix): bool
    {
        foreach ($texts as $t) {
            if (str_starts_with((string) $t, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function money(mixed $value): ?string
    {
        $n = Cell::number($value, 6);

        return $n === null ? null : Decimal::money($n);
    }

    private function lastNumber(array $line, int $scale = 2): ?string
    {
        foreach (array_reverse($line) as $value) {
            if (($n = Cell::number($value, 6)) !== null) {
                return $scale === 2 ? Decimal::money($n) : bcadd($n, '0', $scale);
            }
        }

        return null;
    }
}
