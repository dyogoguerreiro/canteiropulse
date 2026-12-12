<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Linha (etapa) do cronograma físico-financeiro do engenheiro, lido do Excel do orçamento (etapa 9). */
class BudgetScheduleRow extends Model
{
    use BelongsToOrganization;

    public $timestamps = false;

    protected $fillable = ['budget_item_id', 'position', 'number', 'description', 'total'];

    protected function casts(): array
    {
        return ['total' => 'string'];
    }

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(BudgetItem::class, 'budget_item_id');
    }

    public function values(): HasMany
    {
        return $this->hasMany(BudgetScheduleValue::class)->orderBy('period');
    }
}
