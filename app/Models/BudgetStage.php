<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Etapa da obra dentro do orçamento (fundação, estrutura, alvenaria...). */
class BudgetStage extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['name', 'position'];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class)->orderBy('id');
    }
}
