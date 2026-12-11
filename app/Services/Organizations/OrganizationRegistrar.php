<?php

namespace App\Services\Organizations;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Cria uma organização com seus papéis padrão e vincula o primeiro usuário como administrador
 * (RF-011, RF-007, RF-017).
 */
class OrganizationRegistrar
{
    /** @param array{name: string, person_type: string, document?: ?string, email?: ?string, phone?: ?string, address?: ?string} $data */
    public function register(User $owner, array $data): Organization
    {
        return DB::transaction(function () use ($owner, $data) {
            $organization = Organization::create([
                ...$data,
                'settings' => [...Organization::DEFAULT_SETTINGS, 'locale' => app()->getLocale()],
            ]);

            $this->provisionRoles($organization);
            $this->attachUser($organization, $owner, OrganizationRole::Admin);

            return $organization;
        });
    }

    /** Vincula um usuário à organização com um papel (RN-002, RN-005). */
    public function attachUser(Organization $organization, User $user, OrganizationRole $role): void
    {
        $organization->users()->syncWithoutDetaching([$user->id => ['is_active' => true, 'joined_at' => now()]]);

        $this->withinTeam($organization, function () use ($user, $role) {
            $user->unsetRelation('roles');
            $user->assignRole($role->value);
        });
    }

    /** Cria (ou atualiza) os papéis da empresa com as permissões da matriz inicial. */
    public function provisionRoles(Organization $organization): void
    {
        foreach (OrganizationRole::allPermissions() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $this->withinTeam($organization, function () use ($organization) {
            foreach (OrganizationRole::cases() as $role) {
                Role::firstOrCreate([
                    'name' => $role->value,
                    'guard_name' => 'web',
                    'organization_id' => $organization->id,
                ])->syncPermissions($role->permissions());
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Executa o trecho no contexto de permissões da empresa e depois restaura o contexto anterior. */
    private function withinTeam(Organization $organization, callable $callback): void
    {
        $previous = getPermissionsTeamId();
        setPermissionsTeamId($organization->id);

        try {
            $callback();
        } finally {
            setPermissionsTeamId($previous);
        }
    }
}
