<?php

namespace App\Policies;

use App\Models\User;
use App\Services\Organizations\CurrentOrganization;

/**
 * Gestão dos usuários da empresa (RF-008, RF-009, RN-005).
 * Quadro 3: usuários A para o admin e C para o gerente. O alvo precisa ter vínculo com a empresa atual.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, User $member): bool
    {
        return $user->can('users.manage') && $this->belongsToCurrentOrganization($member);
    }

    /** Ninguém desativa o próprio acesso (evita a empresa ficar sem administrador por engano). */
    public function toggleActive(User $user, User $member): bool
    {
        return $user->id !== $member->id && $this->update($user, $member);
    }

    private function belongsToCurrentOrganization(User $member): bool
    {
        $organizationId = app(CurrentOrganization::class)->id();

        return $organizationId !== null && $member->organizations()->whereKey($organizationId)->exists();
    }
}
