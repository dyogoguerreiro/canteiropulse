<?php

namespace App\Services\Users;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Organizations\OrganizationRegistrar;
use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** Usuários e papéis dentro de uma empresa (RF-011 a RF-018, RN-003 a RN-005). */
class OrganizationUserService
{
    public function __construct(
        private readonly OrganizationRegistrar $registrar,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Cadastra o usuário (ou vincula quem já tem conta com o mesmo e-mail) e envia o link para definir a senha.
     * A senha nunca é criada nem vista pelo administrador.
     */
    public function invite(Organization $organization, array $data, OrganizationRole $role): User
    {
        $user = DB::transaction(function () use ($organization, $data, $role) {
            $email = Str::lower(trim($data['email']));
            $user = User::withTrashed()->where('email', $email)->first();

            if ($user && $organization->users()->whereKey($user->id)->exists()) {
                throw new BusinessRuleException(__('users.already_member'));
            }
            if (! $user) {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $email,
                    'phone' => $data['phone'] ?? null,
                    'password' => Str::password(32), // provisória e desconhecida: o usuário define a dele pelo link
                ]);
                $user->forceFill(['email_verified_at' => now()])->save(); // o link de senha chega no mesmo e-mail
            } elseif ($user->trashed()) {
                $user->restore();
            }

            $this->registrar->attachUser($organization, $user, $role);
            $this->audit->log('user.invited', $user, new: ['role' => $role->value]);

            return $user;
        });

        Password::broker()->sendResetLink(['email' => $user->email]);

        return $user;
    }

    public function roleOf(User $user): ?OrganizationRole
    {
        return OrganizationRole::tryFrom((string) $user->roles()->value('name'));
    }

    /** RN-004: troca o papel. A empresa nunca fica sem administrador ativo. */
    public function changeRole(Organization $organization, User $user, OrganizationRole $role): void
    {
        $current = $this->roleOf($user);
        if ($current === $role) {
            return;
        }
        if ($current === OrganizationRole::Admin) {
            $this->ensureAnotherAdmin($organization, $user);
        }

        $user->syncRoles([$role->value]);
        $this->audit->log('user.role_changed', $user, ['role' => $current?->value], ['role' => $role->value]);
    }

    /**
     * RF-016 / RN-005: desativa só o vínculo com ESTA empresa. O histórico é mantido e o acesso cai
     * na próxima requisição, porque o middleware só aceita vínculos ativos.
     */
    public function setActive(Organization $organization, User $user, bool $active): void
    {
        if (! $active && $this->roleOf($user) === OrganizationRole::Admin) {
            $this->ensureAnotherAdmin($organization, $user);
        }

        $organization->users()->updateExistingPivot($user->id, ['is_active' => $active]);
        $this->audit->log($active ? 'user.activated' : 'user.deactivated', $user);
    }

    public function isActiveIn(Organization $organization, User $user): bool
    {
        return (bool) $organization->users()->whereKey($user->id)->value('organization_users.is_active');
    }

    private function ensureAnotherAdmin(Organization $organization, User $user): void
    {
        $others = $organization->users()
            ->wherePivot('is_active', true)
            ->whereKeyNot($user->id)
            ->whereHas('roles', fn ($q) => $q->where('name', OrganizationRole::Admin->value))
            ->exists();

        if (! $others) {
            throw new BusinessRuleException(__('users.last_admin'));
        }
    }
}
