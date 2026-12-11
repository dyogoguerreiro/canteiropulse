<?php

namespace App\Services\Budgets;

use App\Models\CatalogItem;
use App\Models\Material;
use App\Models\Service;
use App\Models\Unit;
use App\Support\Decimal;
use Illuminate\Support\Str;

/**
 * Acha ou cria no catálogo o material/serviço de um insumo do orçamento (etapa 3).
 * Material vira "material"; mão de obra, equipamento e serviço viram "serviço" (contratação).
 * O código do catálogo é "FONTE CÓDIGO" (ex.: "SINAPI 00367"); unidade diferente ganha sufixo.
 */
class InputCatalog
{
    public function itemFor(array $row): CatalogItem
    {
        $class = $row['type'] === 'material' ? Material::class : Service::class;
        $unit = $this->unit($row['unit'] ?: 'un');
        $base = trim(($row['source'] ?? '').' '.($row['code'] ?? '')) ?: 'INS-'.substr(md5($row['key']), 0, 8);
        $code = Str::limit($base, 30, '');

        $item = $class::where('code', $code)->first();
        if ($item !== null && $item->unit_id !== $unit->id) {
            $code = Str::limit($base, 29 - mb_strlen($unit->symbol), '').'/'.$unit->symbol;
            $item = $class::where('code', $code)->first();
        }
        if ($item === null) {
            $item = new $class(['code' => $code, 'description' => Str::limit($row['description'], 255, ''), 'unit_id' => $unit->id, 'is_active' => true]);
            $item->forceFill(['reference_price' => Decimal::money($row['unit_price'] ?? '0')])->save();
        }

        return $item;
    }

    /** Unidade pelo símbolo (padrão do sistema ou da empresa); cria a da empresa quando não existe. */
    private function unit(string $symbol): Unit
    {
        $symbol = Str::limit(trim($symbol), 10, '');

        return Unit::query()->whereRaw('lower(symbol) = ?', [mb_strtolower($symbol)])->orderByRaw('organization_id is not null')->first()
            ?? Unit::create(['symbol' => $symbol, 'name' => $symbol]);
    }
}
