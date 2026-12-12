<?php

namespace App\Services\Budgets\Import;

use App\Support\Decimal;

/**
 * Lê o cronograma físico-financeiro que vem no Excel do orçamento (etapa 9): o cronograma do engenheiro responsável.
 *
 * Layout dos orçamentos-modelo (abas CRONOGRAMA, CRONO_CD, CRONO_SD):
 *   ITEM | DESCRIÇÃO | % | VALOR (R$) | 30 DIAS |        | 60 DIAS |        | ... | (total)
 *                                     | %       | VALOR  | %       | VALOR  |
 *   1    | ADMINISTRAÇÃO DA OBRA | 0,03 | 60.640,00 | 0,20 | 12.152,26 | ...
 *   TOTAL GERAL DA OBRA ...
 * O cabeçalho de cada período pode ser "30 DIAS", "MÊS 1" ou "1º MÊS"; o % fica na coluna do título e o valor na seguinte.
 */
final class EngineerScheduleReader
{
    /** Diferença aceita entre a soma dos períodos e o valor da etapa (arredondamentos do Excel). */
    public const TOLERANCE = '1.00';

    /** @return array{sheet: string, period_days: int, periods: int, rows: list<array>, total: string, warnings: list<string>}|null */
    public function read(string $sheet, array $rows): ?array
    {
        $found = $this->header($rows);
        if ($found === null) {
            return null;
        }
        [$start, $periods, $periodDays] = $found;

        $result = ['sheet' => $sheet, 'period_days' => $periodDays, 'periods' => count($periods), 'rows' => [],
            'total' => '0.00', 'warnings' => []];
        $total = '0';
        for ($i = $start + 1; $i < count($rows); $i++) {
            $line = $rows[$i];
            if (str_starts_with(Cell::norm($line[0] ?? null), 'TOTAL')) {
                break;
            }
            $number = Cell::itemNumber($line[0] ?? null);
            if ($number === null) {
                continue;
            }
            $values = [];
            foreach ($periods as $p => [$percentCol, $valueCol]) {
                $values[] = ['period' => $p + 1, 'percent' => $this->fraction($line[$percentCol] ?? null),
                    'value' => Cell::money($line[$valueCol] ?? null) ?? '0.00'];
            }
            $sum = Decimal::money(Decimal::sum(array_column($values, 'value')));
            $total = bcadd($total, $sum, 2);
            $description = Cell::text($line[1] ?? null) ?? '';
            $stageTotal = Cell::money($line[3] ?? null) ?? $sum;
            if (! Decimal::near($sum, $stageTotal, self::TOLERANCE)) {
                $result['warnings'][] = __('budgets.import.schedule_row_mismatch', ['sheet' => $sheet, 'number' => $number, 'description' => $description]);
            }
            $result['rows'][] = ['number' => $number, 'description' => $description, 'total' => $stageTotal, 'values' => $values];
        }
        if ($result['rows'] === []) {
            return null;
        }
        $result['total'] = Decimal::money($total);

        return $result;
    }

    /** @return array{0: int, 1: list<array{0: int, 1: int}>, 2: int}|null linha do cabeçalho, colunas (% e valor) de cada período e dias por período */
    private function header(array $rows): ?array
    {
        foreach (array_slice($rows, 0, 60) as $i => $line) {
            if (Cell::norm($line[0] ?? null) !== 'ITEM') {
                continue;
            }
            $periods = [];
            $days = [];
            foreach ($line as $j => $value) {
                $t = Cell::norm($value);
                if (preg_match('/^(\d+)\s*DIAS$/', $t, $m)) {
                    $days[] = (int) $m[1];
                } elseif (preg_match('/^(MES\s*\d+|\d+\s*[ºO°]?\s*MES)$/', $t) !== 1) {
                    continue;
                }
                // % na coluna do título e valor na seguinte, salvo se o subtítulo disser o contrário
                $here = Cell::norm($rows[$i + 1][$j] ?? null);
                $next = Cell::norm($rows[$i + 1][$j + 1] ?? null);
                $periods[] = $next === '%' || ($here !== '%' && (str_starts_with($here, 'VALOR') || str_starts_with($here, 'R$'))) ? [$j + 1, $j] : [$j, $j + 1];
            }
            if (count($periods) < 1) {
                continue;
            }
            $periodDays = count($days) >= 2 ? $days[1] - $days[0] : ($days[0] ?? 30);

            return [$i + 1, $periods, max(1, $periodDays)];
        }

        return null;
    }

    /** % do período como fração (0,25). Aceita 25 (em %); fora de 0 a 100% vira null (não é um percentual). */
    private function fraction(mixed $value): ?string
    {
        $n = Cell::number($value, 6);
        if ($n === null || bccomp($n, '0', 6) < 0) {
            return null;
        }
        if (bccomp($n, '1.5', 6) > 0) {
            $n = rtrim(rtrim(bcdiv($n, '100', 6), '0'), '.');
        }

        return bccomp($n, '1.5', 6) > 0 ? null : $n;
    }
}
