<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Insumo de uma composição: material, mão de obra, equipamento... com coeficiente e preço da tabela. */
class BudgetCompositionItem extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['position', 'category', 'source', 'code', 'description', 'unit', 'coefficient', 'unit_price', 'total'];

    protected function casts(): array
    {
        return ['coefficient' => 'string', 'unit_price' => 'string', 'total' => 'string'];
    }

    public function composition(): BelongsTo
    {
        return $this->belongsTo(BudgetComposition::class, 'budget_composition_id');
    }
}
