<?php

namespace App\Http\Requests\Concerns;

use App\Services\Organizations\CurrentOrganization;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Rule;

/**
 * Regras "exists" e "unique" sempre presas à empresa atual: um ID de outra empresa é recusado
 * como se não existisse (RN-001, RN-026).
 */
trait ScopedToOrganization
{
    protected function organizationId(): ?int
    {
        return app(CurrentOrganization::class)->id();
    }

    protected function existsInOrganization(string $table, string $column = 'id'): Exists
    {
        return Rule::exists($table, $column)->where('organization_id', $this->organizationId());
    }

    protected function uniqueInOrganization(string $table, string $column, ?int $ignoreId = null): Unique
    {
        return Rule::unique($table, $column)->where('organization_id', $this->organizationId())->ignore($ignoreId);
    }

    /** Unidade padrão do sistema ou da própria empresa (RN-023). */
    protected function validUnit(): Exists
    {
        return Rule::exists('units', 'id')->where(fn ($q) => $q->whereNull('organization_id')->orWhere('organization_id', $this->organizationId()));
    }
}
