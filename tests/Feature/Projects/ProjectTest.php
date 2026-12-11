<?php

use App\Enums\OrganizationRole;
use App\Enums\ProjectStatus;
use App\Models\AuditLog;
use App\Models\Project;

// Cadastro, consulta, edição e arquivamento de obras (RF-019 a RF-032, CA-009 a CA-012)

function validProject(array $overrides = []): array
{
    return [
        'code' => 'ob-2026-010',
        'name' => 'Edifício Atlântico',
        'address' => 'Rua A, 100',
        'city' => 'Fortaleza',
        'state' => 'ce',
        'start_date' => '2026-01-10',
        'expected_end_date' => '2026-12-20',
        'estimated_value' => '1.250.000,50',
        'status' => ProjectStatus::Planning->value,
        ...$overrides,
    ];
}

test('CA-009 obra com os campos obrigatórios é gravada na empresa atual', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);

    $response = $this->actingAs($user)->post(route('projects.store'), validProject(['technical_manager_id' => $user->id]));

    $project = Project::withoutGlobalScopes()->sole();
    $response->assertRedirect(route('projects.show', $project));
    expect($project->organization_id)->toBe($organization->id)
        ->and($project->code)->toBe('OB-2026-010')          // padronizado em maiúsculas
        ->and($project->state)->toBe('CE')
        ->and($project->estimated_value)->toBe('1250000.50') // formato pt-BR convertido sem float
        ->and($project->members()->whereKey($user->id)->exists())->toBeTrue() // responsável entra na equipe
        ->and(AuditLog::where('action', 'project.created')->exists())->toBeTrue();
});

test('CA-010 campo obrigatório vazio mostra mensagem de validação', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->post(route('projects.store'), validProject(['name' => '', 'city' => '']))
        ->assertSessionHasErrors(['name', 'city']);

    expect(Project::withoutGlobalScopes()->count())->toBe(0);
});

test('CA-011 término anterior ao início impede o cadastro (RN-009)', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->post(route('projects.store'), validProject(['start_date' => '2026-05-10', 'expected_end_date' => '2026-05-09']))
        ->assertSessionHasErrors('expected_end_date');

    expect(Project::withoutGlobalScopes()->count())->toBe(0);
});

test('CA-012 a obra aparece na listagem com seus dados principais', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $project = projectFor($organization, ['name' => 'Residencial Sol', 'code' => 'OB-77', 'city' => 'Sobral']);

    $this->actingAs($user)->get(route('projects.index'))
        ->assertOk()
        ->assertSee('Residencial Sol')
        ->assertSee('OB-77')
        ->assertSee('Sobral')
        ->assertSee($project->status->label());
});

test('RF-029 a busca e o filtro por situação restringem a listagem', function () {
    [$organization, $user] = organizationWithUser();
    projectFor($organization, ['name' => 'Galpão Norte', 'status' => ProjectStatus::Paused]);
    projectFor($organization, ['name' => 'Casa Sul', 'status' => ProjectStatus::InProgress]);

    // Confere a lista da página (o seletor "obra ativa" do cabeçalho mostra todas as obras)
    $names = fn (array $query) => $this->actingAs($user)->get(route('projects.index', $query))
        ->assertOk()->viewData('projects')->pluck('name')->all();

    expect($names(['q' => 'galp']))->toBe(['Galpão Norte'])
        ->and($names(['status' => 'in_progress']))->toBe(['Casa Sul']);
});

test('RN-006 o código é único na empresa, mas pode repetir em outra empresa', function () {
    [$organization, $user] = organizationWithUser();
    [$other] = organizationWithUser();
    projectFor($other, ['code' => 'OB-2026-010']);

    $this->actingAs($user)->post(route('projects.store'), validProject())->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('projects.store'), validProject(['name' => 'Outra']))->assertSessionHasErrors('code');

    expect(Project::withoutGlobalScopes()->where('organization_id', $organization->id)->count())->toBe(1);
});

test('RN-008 responsável técnico de outra empresa é recusado', function () {
    [, $user] = organizationWithUser();
    [, $stranger] = organizationWithUser();

    $this->actingAs($user)->post(route('projects.store'), validProject(['technical_manager_id' => $stranger->id]))
        ->assertSessionHasErrors('technical_manager_id');
});

test('RF-032 / RN-010 só obra concluída ou cancelada é arquivada, e o histórico continua acessível', function () {
    [$organization, $user] = organizationWithUser();
    $running = projectFor($organization, ['status' => ProjectStatus::InProgress]);
    $done = projectFor($organization, ['status' => ProjectStatus::Completed]);

    $this->actingAs($user)->post(route('projects.archive', $running))->assertSessionHas('error', __('projects.archive_rule'));
    expect($running->fresh()->archived_at)->toBeNull();

    $this->actingAs($user)->post(route('projects.archive', $done))->assertSessionHas('success');
    expect($done->fresh()->archived_at)->not->toBeNull();

    // Some da lista principal, aparece no filtro de arquivadas e a página continua aberta (somente leitura)
    $this->actingAs($user)->get(route('projects.index'))->assertDontSee($done->name);
    $this->actingAs($user)->get(route('projects.index', ['archived' => 1]))->assertSee($done->name);
    $this->actingAs($user)->get(route('projects.show', $done))->assertOk();
    $this->actingAs($user)->get(route('projects.edit', $done))->assertForbidden();
});

test('RF-019 quem só consulta obras não cadastra nem edita', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::TechnicalLead);
    $project = projectFor($organization);

    $this->actingAs($user)->get(route('projects.create'))->assertForbidden();
    $this->actingAs($user)->post(route('projects.store'), validProject())->assertForbidden();
    $this->actingAs($user)->put(route('projects.update', $project), validProject())->assertForbidden();
});

test('RN-003 colaborador só vê as obras da equipe dele', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Collaborator);
    $mine = projectFor($organization, ['name' => 'Obra da minha equipe']);
    $notMine = projectFor($organization, ['name' => 'Obra de outra equipe']);
    addToTeam($mine, $user);

    $this->actingAs($user)->get(route('projects.index'))
        ->assertSee('Obra da minha equipe')
        ->assertDontSee('Obra de outra equipe');
    $this->actingAs($user)->get(route('projects.show', $notMine))->assertForbidden();
    $this->actingAs($user)->get(route('projects.show', $mine))->assertOk();
});

test('RF-033 equipe: adiciona pessoa ativa da empresa e o responsável técnico não pode ser removido', function () {
    [$organization, $admin] = organizationWithUser();
    $project = projectFor($organization, ['technical_manager_id' => $admin->id]);
    $worker = memberOf($organization, OrganizationRole::Collaborator);

    $this->actingAs($admin)->post(route('projects.members.store', $project), ['user_id' => $worker->id, 'role_in_project' => 'Pedreiro'])
        ->assertSessionHas('success');
    expect($project->members()->whereKey($worker->id)->first()->pivot->role_in_project)->toBe('Pedreiro');

    $this->actingAs($admin)->delete(route('projects.members.destroy', [$project, $admin]))
        ->assertSessionHas('error', __('projects.cannot_remove_manager'));
});

test('cada aba da página da obra abre sem erro', function (string $tab) {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);
    App\Models\Activity::factory()->late()->create(['project_id' => $project->id]);
    App\Models\Issue::factory()->create(['project_id' => $project->id, 'created_by' => $user->id]);

    $this->actingAs($user)->get(route('projects.show', [$project, 'tab' => $tab]))->assertOk()->assertSee($project->name);
})->with(['overview', 'activities', 'issues', 'team', 'files']);

test('SEG-05 texto digitado com HTML é exibido escapado (XSS armazenado)', function () {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization, ['name' => '<script>alert(1)</script>', 'description' => '<img src=x onerror=alert(1)>']);

    $this->actingAs($user)->get(route('projects.show', $project))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertDontSee('<img src=x onerror=alert(1)>', false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
});
