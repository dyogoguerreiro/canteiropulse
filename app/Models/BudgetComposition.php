<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Composição de preço unitário do serviço (insumos com coeficiente).
 * Origem (etapa 9): file = do Excel; reference = escolhida na base SEINFRA/SINAPI; manual = montada pelo engenheiro;
 * adapted = cópia ajustada de outra (based_on_id). Só uma fica ativa por serviço.
 */
class BudgetComposition extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['budget_item_id', 'number', 'code', 'description', 'unit', 'source', 'unit_cost', 'sheet', 'excel_row',
        'origin', 'active', 'reference_composition_id', 'based_on_id', 'created_by'];

    protected function casts(): array
    {
        return ['unit_cost' => 'string', 'active' => 'boolean'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BudgetItem::class, 'budget_item_id');
    }

    public function basedOn(): BelongsTo
    {
        return $this->belongsTo(self::class, 'based_on_id');
    }

    public function inputs(): HasMany
    {
        return $this->hasMany(BudgetCompositionItem::class)->orderBy('position');
    }
}
