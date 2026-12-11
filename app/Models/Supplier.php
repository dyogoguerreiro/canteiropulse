<?php

namespace App\Models;

use App\Enums\PersonType;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fornecedor da empresa (RF-074 a RF-083). Desativado não recebe cotação nova, mas mantém o histórico. */
class Supplier extends Model
{
    use BelongsToOrganization, HasFactory;

    protected $fillable = ['name', 'trade_name', 'person_type', 'document', 'email', 'phone', 'address', 'city', 'state', 'notes'];

    protected $attributes = ['is_active' => true, 'person_type' => 'PJ'];

    protected function casts(): array
    {
        return ['person_type' => PersonType::class, 'is_active' => 'boolean'];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(SupplierContact::class)->orderBy('name');
    }

    /** Categorias de fornecimento (o pivot também guarda a empresa, para a FK composta). */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function proposals(): HasMany
    {
        return $this->hasMany(SupplierProposal::class);
    }

    public function displayName(): string
    {
        return $this->trade_name ?: $this->name;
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
        $digits = preg_replace('/\D/', '', $term);

        return $query->where(fn ($q) => $q->whereLike('name', $like)->orWhereLike('trade_name', $like)
            ->when($digits !== '', fn ($w) => $w->orWhere('document', 'like', "%$digits%")));
    }
}
