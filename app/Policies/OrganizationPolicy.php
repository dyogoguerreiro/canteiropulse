<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;
use App\Services\Organizations\CurrentOrganization;

/**
 * Dados da empresa e configurações (Quadro 3: dados da empresa A admin / C gerente; configurações só admin).
 * Só vale para a empresa atual do usuário (RN-005).
 */
class OrganizationPolicy
{
    public function view(User $user, Organization $organization): bool
    {
        return $this->isCurrent($organization) && $user->can('organization.view');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->isCurrent($organization) && $user->can('organization.manage');
    }

    /** Preferências, papéis e permissões, auditoria (RF-137 a RF-139; SEG-03). */
    public function manageSettings(User $user, Organization $organization): bool
    {
        return $this->isCurrent($organization) && $user->can('settings.manage');
    }

    private function isCurrent(Organization $organization): bool
    {
        return app(CurrentOrganization::class)->id() === $organization->id;
    }
}
