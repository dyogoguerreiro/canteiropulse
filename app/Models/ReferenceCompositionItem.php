<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Item da composição de referência: insumo ou composição auxiliar, com coeficiente e preço. */
class ReferenceCompositionItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['position', 'kind', 'category', 'code', 'description', 'unit', 'coefficient', 'unit_price'];

    protected function casts(): array
    {
        return ['coefficient' => 'string', 'unit_price' => 'string'];
    }
}
