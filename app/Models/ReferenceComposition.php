<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Composição da base pública SEINFRA/SINAPI (etapa 2b). Sem empresa: é a mesma para todas. */
class ReferenceComposition extends Model
{
    public $timestamps = false;

    protected $fillable = ['source', 'version', 'regime', 'code', 'description', 'unit', 'cost'];

    public function items(): HasMany
    {
        return $this->hasMany(ReferenceCompositionItem::class)->orderBy('position');
    }
}
