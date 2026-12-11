<?php

use App\Enums\OrganizationRole;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Issue;
use App\Models\Project;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// RN-001, RN-011, CA-005 e CA-006: uma empresa nunca vê nem altera dados de outra

test('CA-005 a listagem de obras não mostra obras de outra empresa', function () {
    [$organizationA, $userA] = organizationWithUser();
    [$organizationB] = organizationWithUser();
    projectFor($organizationA, ['name' => 'Obra da empresa A']);
    projectFor($organizationB, ['name' => 'Obra da empresa B']);

    $this->actingAs($userA)->get(route('projects.index'))
        ->assertSee('Obra da empresa A')
        ->assertDontSee('Obra da empresa B');

    $this->actingAs($userA)->get(route('dashboard'))->assertDontSee('Obra da empresa B');
});

test('CA-006 trocar o ID da obra na URL responde como inexistente', function (string $method, string $route) {
    [, $userA] = organizationWithUser();
    [$organizationB] = organizationWithUser();
    $foreign = projectFor($organizationB, ['status' => 'completed']);

    $this->actingAs($userA)->{$method}(route($route, $foreign))->assertNotFound();

    expect($foreign->fresh()->archived_at)->toBeNull();
})->with([
    'ver' => ['get', 'projects.show'],
    'editar' => ['get', 'projects.edit'],
    'salvar' => ['put', 'projects.update'],
    'arquivar' => ['post', 'projects.archive'],
    'nova atividade' => ['get', 'activities.create'],
    'nova pendência' => ['get', 'issues.create'],
    'anexar' => ['post', 'projects.attachments.store'],
]);

test('CA-006 atividade, pendência e anexo de outra empresa respondem como inexistentes', function () {
    [, $userA] = organizationWithUser();
    [$organizationB, $userB] = organizationWithUser();
    $project = projectFor($organizationB);
    $activity = Activity::factory()->create(['project_id' => $project->id]);
    $issue = Issue::factory()->create(['project_id' => $project->id, 'created_by' => $userB->id]);
    $attachment = $project->attachments()->forceCreate([
        'organization_id' => $organizationB->id, 'path' => 'organizations/x/y.pdf', 'original_name' => 'contrato.pdf',
        'mime' => 'application/pdf', 'size' => 10, 'uploaded_by' => $userB->id,
    ]);

    $this->actingAs($userA)->get(route('activities.show', $activity))->assertNotFound();
    $this->actingAs($userA)->post(route('activities.progress', $activity), ['progress' => 50, 'status' => 'in_progress'])->assertNotFound();
    $this->actingAs($userA)->get(route('issues.show', $issue))->assertNotFound();
    $this->actingAs($userA)->post(route('issues.status', $issue), ['status' => 'cancelled'])->assertNotFound();
    $this->actingAs($userA)->get(route('attachments.show', $attachment))->assertNotFound();
    $this->actingAs($userA)->delete(route('attachments.destroy', $attachment))->assertNotFound();

    expect(Attachment::withoutGlobalScopes()->count())->toBe(1)
        ->and($activity->fresh()->progress)->toBe('0.00');
});

test('CA-006 administrador não altera usuário de outra empresa', function () {
    [, $adminA] = organizationWithUser();
    [, $userB] = organizationWithUser(OrganizationRole::Collaborator);

    $this->actingAs($adminA)->get(route('users.edit', $userB))->assertForbidden();
    $this->actingAs($adminA)->put(route('users.update', $userB), ['role' => 'admin'])->assertForbidden();
    $this->actingAs($adminA)->post(route('users.toggle', $userB))->assertForbidden();
});

test('RN-011 o banco recusa ligar uma atividade à obra de outra empresa (FK composta)', function () {
    [$organizationA] = organizationWithUser();
    [$organizationB] = organizationWithUser();
    $projectB = projectFor($organizationB);

    expect(fn () => DB::table('activities')->insert([
        'organization_id' => $organizationA->id, 'project_id' => $projectB->id, 'name' => 'Invasora',
        'progress' => 0, 'status' => 'not_started', 'created_at' => now(), 'updated_at' => now(),
    ]))->toThrow(QueryException::class);
});

test('RN-011 o banco recusa responsável sem vínculo com a empresa da obra (FK composta)', function () {
    [$organizationA] = organizationWithUser();
    [, $userB] = organizationWithUser();

    expect(fn () => projectFor($organizationA, ['technical_manager_id' => $userB->id]))->toThrow(QueryException::class);
});

test('RN-001 sem empresa atual as consultas não devolvem nada', function () {
    [$organization] = organizationWithUser();
    projectFor($organization);
    app(App\Services\Organizations\CurrentOrganization::class)->clear();

    expect(Project::count())->toBe(0)
        ->and(Project::withoutGlobalScopes()->count())->toBe(1);
});
