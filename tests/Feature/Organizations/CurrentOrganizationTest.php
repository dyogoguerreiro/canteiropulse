<?php

use App\Enums\OrganizationRole;
use App\Services\Organizations\CurrentOrganization;
use App\Services\Organizations\OrganizationRegistrar;

// RN-001, RN-002, RN-005 e CA-008: empresa atual, vínculo ativo e permissões por empresa

test('CA-008 usuário sem vínculo ativo com nenhuma empresa tem o acesso negado', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $organization->users()->updateExistingPivot($user->id, ['is_active' => false]);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => __('auth_pages.no_organization')]);

    $this->assertGuest();
});

test('RN-002 a sessão não aceita uma empresa sem vínculo, mesmo se o ID for forçado', function () {
    [$organizationA, $user] = organizationWithUser();
    [$organizationB] = organizationWithUser();

    $this->actingAs($user)
        ->withSession([CurrentOrganization::SESSION_KEY => $organizationB->id])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($organizationA->name)
        ->assertDontSee($organizationB->name);
});

test('CA-006 trocar para uma empresa de outro cliente responde como inexistente', function () {
    [, $user] = organizationWithUser();
    [$other] = organizationWithUser();

    $this->actingAs($user)->post(route('organizations.switch'), ['organization_id' => $other->id])->assertNotFound();
});

test('RF-007 quem pertence a duas empresas troca de empresa e as permissões acompanham', function () {
    [$organizationA, $user] = organizationWithUser(); // administrador na A
    [$organizationB] = organizationWithUser();
    app(OrganizationRegistrar::class)->attachUser($organizationB, $user, OrganizationRole::Collaborator);

    // Na empresa A ele é administrador: vê Configurações no menu
    // (sem escolha na sessão, o sistema abre a primeira empresa em ordem alfabética, por isso a escolha explícita)
    $this->actingAs($user)->post(route('organizations.switch'), ['organization_id' => $organizationA->id]);
    $this->get(route('dashboard'))->assertOk()
        ->assertSee($organizationA->name)
        ->assertSee(__('app.nav.settings'));

    // Na empresa B ele é colaborador: o menu muda conforme as permissões de lá
    $this->post(route('organizations.switch'), ['organization_id' => $organizationB->id])->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertOk()
        ->assertSee($organizationB->name)
        ->assertDontSee(__('app.nav.settings'))
        ->assertSee(__('app.nav.issues'));
});

test('RN-005 papéis são criados separadamente para cada empresa', function () {
    [$organizationA] = organizationWithUser();
    [$organizationB] = organizationWithUser();

    $roles = \Spatie\Permission\Models\Role::query()->where('name', 'admin')->pluck('organization_id');

    expect($roles->all())->toEqualCanonicalizing([$organizationA->id, $organizationB->id]);
});

test('o menu mostra só os módulos permitidos ao papel', function () {
    [, $collaborator] = organizationWithUser(OrganizationRole::Collaborator);

    $this->actingAs($collaborator)->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('app.nav.issues'))
        ->assertDontSee(__('app.nav.settings'))
        ->assertDontSee(__('app.nav.suppliers'));
});
