<?php

use App\Enums\OrganizationRole;

// Matriz de permissões inicial (ERS seção 5 / TCC Quadro 3)

test('o administrador tem todas as permissões', function () {
    expect(OrganizationRole::Admin->permissions())->toEqualCanonicalizing(OrganizationRole::allPermissions());
});

test('toda permissão de um papel existe na lista geral', function (OrganizationRole $role) {
    expect(array_diff($role->permissions(), OrganizationRole::allPermissions()))->toBeEmpty();
})->with(OrganizationRole::cases());

test('a matriz segue o Quadro 3', function (OrganizationRole $role, array $has, array $hasNot) {
    $permissions = $role->permissions();

    expect($permissions)->toContain(...$has);
    foreach ($hasNot as $permission) {
        expect($permissions)->not->toContain($permission);
    }
})->with([
    'gerente consulta usuários mas não os administra' => [OrganizationRole::Manager, ['users.view', 'projects.manage', 'reports.manage'], ['users.manage', 'settings.manage', 'organization.manage']],
    'responsável técnico edita atividades e pendências' => [OrganizationRole::TechnicalLead, ['activities.manage', 'issues.manage', 'quotations.view'], ['quotations.manage', 'users.view']],
    'orçamentista edita compras e orçamentos' => [OrganizationRole::Estimator, ['materials.manage', 'suppliers.manage', 'quotations.manage', 'budgets.manage'], ['projects.manage', 'activities.manage', 'teams.view']],
    'colaborador só acessa o que lhe foi atribuído' => [OrganizationRole::Collaborator, ['activities.update_assigned', 'issues.create'], ['projects.view', 'settings.manage', 'quotations.view']],
]);
