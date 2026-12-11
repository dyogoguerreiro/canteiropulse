<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Composição de preço unitário lida do Excel (insumos com coeficiente). */
class BudgetComposition extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['budget_item_id', 'number', 'code', 'description', 'unit', 'source', 'unit_cost', 'sheet', 'excel_row'];

    protected function casts(): array
    {
        return ['unit_cost' => 'string'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(BudgetItem::class, 'budget_item_id');
    }

    public function inputs(): HasMany
    {
        return $this->hasMany(BudgetCompositionItem::class)->orderBy('position');
    }
}
