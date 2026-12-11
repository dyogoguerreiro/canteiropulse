<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolamento entre empresas no código (TCC 4.2.2, RN-001, RN-011).
 *
 * 1. Filtro global: toda consulta ganha "where organization_id = empresa atual". Uma obra de outra empresa
 *    simplesmente "não existe" para o usuário, inclusive quando ele troca o ID na URL (CA-006).
 * 2. Ao criar um registro, o organization_id é preenchido com a empresa atual, nunca com dado do formulário.
 *
 * Sem empresa atual (por exemplo, numa requisição sem login), o filtro não devolve nada.
 * Só os comandos de terminal (seeders, migrações) ficam fora do filtro.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $query) {
            $organizationId = app(CurrentOrganization::class)->id();

            if ($organizationId !== null) {
                $query->where($query->qualifyColumn('organization_id'), $organizationId);
            } elseif (! app()->runningInConsole() || app()->runningUnitTests()) {
                $query->whereRaw('1 = 0'); // nega tudo quando não há empresa definida
            }
        });

        static::creating(function ($model) {
            $model->organization_id ??= app(CurrentOrganization::class)->id();
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
