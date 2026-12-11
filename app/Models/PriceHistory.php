<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Linha do histórico de preço de referência: de quanto, para quanto, quem e quando (RN-025, CA-033). */
class PriceHistory extends Model
{
    use BelongsToOrganization;

    public const UPDATED_AT = null;

    protected $fillable = ['price', 'new_price', 'changed_by'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'new_price' => 'decimal:2'];
    }

    public function priceable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by')->withTrashed();
    }
}
