<?php

namespace App\Services\Budgets\Import;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;

/**
 * Abre o Excel e devolve as abas como linhas de valores.
 *
 * - As abas das tabelas de preço (SEINFRA, SINAPI... com milhares de linhas) não são carregadas: não interessam
 *   à importação e deixariam a leitura lenta.
 * - Só as primeiras colunas são lidas (os modelos têm até 250 colunas, quase todas vazias).
 * - Fórmulas: usa o valor que o Excel calculou e guardou no arquivo. Nada é recalculado aqui.
 */
final class WorkbookLoader
{
    public const MAX_ROWS = 5000;

    public const MAX_COLUMNS = 40;

    /** @return array<string, list<list<mixed>>> nome da aba => linhas (índice 0 = linha 1 do Excel) */
    public function load(string $path): array
    {
        // Sempre o leitor de .xlsx/.xlsm: um arquivo qualquer renomeado não é aberto "como CSV" por engano
        $reader = new Xlsx;
        if (! $reader->canRead($path)) {
            throw new ReaderException('Arquivo não é um Excel .xlsx/.xlsm válido.');
        }
        $wanted = [];
        foreach ($reader->listWorksheetInfo($path) as $info) {
            if ($info['totalRows'] <= self::MAX_ROWS) {
                $wanted[] = $info['worksheetName'];
            }
        }
        if ($wanted === []) {
            return [];
        }
        $reader->setReadDataOnly(true);
        $reader->setLoadSheetsOnly($wanted);
        $reader->setReadFilter(new class implements IReadFilter
        {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return Coordinate::columnIndexFromString($columnAddress) <= WorkbookLoader::MAX_COLUMNS;
            }
        });

        $book = $reader->load($path);
        $sheets = [];
        foreach ($book->getWorksheetIterator() as $sheet) {
            $rows = [];
            $collection = $sheet->getCellCollection();
            foreach ($collection->getCoordinates() as $coordinate) {
                $cell = $collection->get($coordinate);
                if ($cell === null) {
                    continue;
                }
                $value = $cell->getDataType() === DataType::TYPE_FORMULA ? $cell->getOldCalculatedValue() : $cell->getValue();
                if ($value instanceof RichText) {
                    $value = $value->getPlainText();
                }
                if ($value === null || $value === '') {
                    continue;
                }
                [$column, $row] = Coordinate::indexesFromString($coordinate);
                $rows[$row - 1][$column - 1] = $value;
            }
            $sheets[$sheet->getTitle()] = self::dense($rows);
        }
        $book->disconnectWorksheets();

        return $sheets;
    }

    /** Preenche os buracos com null, para cada linha ser uma lista com as colunas no lugar certo. */
    private static function dense(array $sparse): array
    {
        if ($sparse === []) {
            return [];
        }
        $lines = [];
        $last = max(array_keys($sparse));
        for ($r = 0; $r <= $last; $r++) {
            $cells = $sparse[$r] ?? [];
            $line = [];
            if ($cells !== []) {
                $width = max(array_keys($cells));
                for ($c = 0; $c <= $width; $c++) {
                    $line[] = $cells[$c] ?? null;
                }
            }
            $lines[] = $line;
        }

        return $lines;
    }
}
