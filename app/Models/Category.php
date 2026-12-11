<?php

namespace App\Models;

use App\Enums\CategoryType;
use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Categoria de material, serviço ou fornecedor (Apêndice E, Quadro 41). */
class Category extends Model
{
    use BelongsToOrganization;

    protected $fillable = ['name', 'type'];

    protected function casts(): array
    {
        return ['type' => CategoryType::class];
    }

    public function scopeOfType(Builder $query, CategoryType $type): Builder
    {
        return $query->where('type', $type->value)->orderBy('name');
    }
}
