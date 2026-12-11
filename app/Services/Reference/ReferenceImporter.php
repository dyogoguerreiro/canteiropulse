<?php

namespace App\Services\Reference;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Importa a base SEINFRA/SINAPI dos CSV gerados por scripts/exportar_base_referencia.py (etapa 2b).
 * Cada (fonte, regime, versão) presente no CSV é apagada e gravada de novo, numa transação.
 */
class ReferenceImporter
{
    private const BATCH = 1000;

    /** @return array{compositions: int, items: int} */
    public function import(string $directory): array
    {
        $compositionsFile = $directory.DIRECTORY_SEPARATOR.'compositions.csv';
        $itemsFile = $directory.DIRECTORY_SEPARATOR.'items.csv';
        foreach ([$compositionsFile, $itemsFile] as $file) {
            if (! is_readable($file)) {
                throw new RuntimeException("Arquivo não encontrado: $file");
            }
        }

        return DB::transaction(function () use ($compositionsFile, $itemsFile) {
            $ids = [];
            $sets = [];
            $rows = [];
            $count = ['compositions' => 0, 'items' => 0];
            foreach ($this->rows($compositionsFile) as $r) {
                $set = $r['source'].'|'.$r['regime'].'|'.$r['version'];
                if (! isset($sets[$set])) {
                    DB::table('reference_compositions')->where(['source' => $r['source'], 'regime' => $r['regime'], 'version' => $r['version']])->delete();
                    $sets[$set] = true;
                }
                $rows[] = ['source' => $r['source'], 'version' => $r['version'], 'regime' => $r['regime'], 'code' => mb_substr($r['code'], 0, 30),
                    'description' => $r['description'], 'unit' => $this->nullable($r['unit'], 20), 'cost' => $this->number($r['cost'])];
                if (count($rows) >= self::BATCH) {
                    $count['compositions'] += $this->insertCompositions($rows, $ids);
                }
            }
            $count['compositions'] += $this->insertCompositions($rows, $ids);
            foreach (array_keys($sets) as $set) {
                [$source, $regime, $version] = explode('|', $set);
                DB::table('reference_compositions')->where(compact('source', 'regime', 'version'))->select('id', 'code')->orderBy('id')
                    ->each(function ($c) use (&$ids, $set) {
                        $ids[$set.'|'.$c->code] = $c->id;
                    });
            }

            foreach ($this->rows($itemsFile) as $r) {
                $id = $ids[$r['source'].'|'.$r['regime'].'|'.$r['version'].'|'.$r['composition']] ?? null;
                if ($id === null) {
                    continue;
                }
                $rows[] = ['reference_composition_id' => $id, 'position' => (int) $r['position'], 'kind' => mb_substr($r['kind'], 0, 12),
                    'category' => $this->nullable($r['category'], 80), 'code' => mb_substr($r['code'], 0, 30), 'description' => $r['description'],
                    'unit' => $this->nullable($r['unit'], 20), 'coefficient' => $this->number($r['coefficient']) ?? '0', 'unit_price' => $this->number($r['unit_price'])];
                if (count($rows) >= self::BATCH) {
                    DB::table('reference_composition_items')->insert($rows);
                    $count['items'] += count($rows);
                    $rows = [];
                }
            }
            if ($rows) {
                DB::table('reference_composition_items')->insert($rows);
                $count['items'] += count($rows);
            }

            return $count;
        });
    }

    private function insertCompositions(array &$rows, array &$ids): int
    {
        if ($rows === []) {
            return 0;
        }
        DB::table('reference_compositions')->insert($rows);
        $n = count($rows);
        $rows = [];

        return $n;
    }

    private function rows(string $file): \Generator
    {
        $handle = fopen($file, 'r');
        $header = fgetcsv($handle, escape: '');
        while (($line = fgetcsv($handle, escape: '')) !== false) {
            if (count($line) === count($header)) {
                yield array_combine($header, $line);
            }
        }
        fclose($handle);
    }

    private function number(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' || ! is_numeric($value) ? null : $value;
    }

    private function nullable(?string $value, int $max): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $max);
    }
}
