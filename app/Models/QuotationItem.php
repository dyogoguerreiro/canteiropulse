<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Item da cotação. Descrição e unidade são copiadas do catálogo na criação (Apêndice E, Quadro 46):
 * se o catálogo mudar depois, a cotação continua mostrando o que foi pedido (RN-025).
 */
class QuotationItem extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['itemable_type', 'itemable_id', 'description', 'unit_id', 'quantity', 'position', 'budget_input_key'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4'];
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function itemable(): MorphTo
    {
        return $this->morphTo();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
