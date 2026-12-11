<?php

namespace App\Models;

use App\Services\Organizations\CurrentOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Unidade de medida (RN-023). Sem empresa = unidade padrão do sistema (m², m³, kg...), vista por todas;
 * com empresa = unidade personalizada, vista só pela própria empresa.
 */
class Unit extends Model
{
    protected $fillable = ['symbol', 'name'];

    protected static function booted(): void
    {
        static::addGlobalScope('organization', function (Builder $query) {
            $organizationId = app(CurrentOrganization::class)->id();
            $query->where(fn ($q) => $q->whereNull($q->qualifyColumn('organization_id'))
                ->when($organizationId, fn ($w) => $w->orWhere($q->qualifyColumn('organization_id'), $organizationId)));
        });

        static::creating(function (Unit $unit) {
            $unit->organization_id ??= app(CurrentOrganization::class)->id();
        });
    }

    public function isSystem(): bool
    {
        return $this->organization_id === null;
    }

    /** @return array<int, string> id => "m² – metro quadrado" */
    public static function options(): array
    {
        return static::query()->orderBy('symbol')->get()
            ->mapWithKeys(fn (Unit $u) => [$u->id => "$u->symbol – $u->name"])->all();
    }
}
