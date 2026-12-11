<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Base comum de materiais e serviços: as duas tabelas têm os mesmos campos (Apêndice E, Quadro 42).
 * Cada filha só informa a tabela e o tipo ("material" ou "service", o mesmo nome do morph map).
 */
abstract class CatalogItem extends Model
{
    use BelongsToOrganization;

    // reference_price só muda pelo CatalogService, que grava o histórico (RN-025)
    protected $fillable = ['code', 'description', 'category_id', 'unit_id', 'is_active'];

    protected $attributes = ['reference_price' => '0.00', 'is_active' => true];

    /** "material" ou "service": nome curto usado nas rotas, no morph map e nas traduções. */
    abstract public function kind(): string;

    protected function casts(): array
    {
        return ['reference_price' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priceHistories(): MorphMany
    {
        return $this->morphMany(PriceHistory::class, 'priceable')->latest('created_at')->latest('id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->whereLike('description', $like)->orWhereLike('code', $like));
    }

    /** Classe do model a partir do nome curto da rota ("materials" ou "services"). */
    public static function classFor(string $kind): string
    {
        return match ($kind) {
            'materials', 'material' => Material::class,
            'services', 'service' => Service::class,
        };
    }
}
