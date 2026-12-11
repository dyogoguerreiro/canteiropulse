<?php

namespace App\Services\Organizations;

use App\Models\Organization;
use App\Models\User;

/**
 * Guarda a empresa em que o usuário está trabalhando nesta requisição (TCC 4.2.2).
 * É preenchida pelo middleware SetCurrentOrganization e usada pelo filtro global por empresa
 * (trait BelongsToOrganization) e pelas permissões do spatie (modo teams).
 */
class CurrentOrganization
{
    public const SESSION_KEY = 'current_organization_id';

    private ?Organization $organization = null;

    public function set(Organization $organization, ?User $user = null): void
    {
        $this->organization = $organization;

        // Os papéis do spatie passam a ser lidos só desta empresa
        setPermissionsTeamId($organization->id);
        $user?->unsetRelation('roles')->unsetRelation('permissions');
    }

    public function get(): ?Organization
    {
        return $this->organization;
    }

    public function id(): ?int
    {
        return $this->organization?->id;
    }

    public function clear(): void
    {
        $this->organization = null;
        setPermissionsTeamId(null);
    }
}
