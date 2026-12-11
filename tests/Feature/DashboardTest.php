<?php

use App\Enums\OrganizationRole;
use App\Enums\ProjectStatus;
use App\Models\Activity;
use App\Models\Issue;

// RF-118 a RF-126: indicadores calculados no banco, só da empresa atual e do que o usuário pode ver

test('RF-118 os indicadores contam os dados reais da empresa', function () {
    [$organization, $user] = organizationWithUser();
    [$other] = organizationWithUser();
    $running = projectFor($organization, ['status' => ProjectStatus::InProgress]);
    projectFor($organization, ['status' => ProjectStatus::Completed]);
    projectFor($other); // de outra empresa: não entra na conta
    Activity::factory()->late()->create(['project_id' => $running->id, 'name' => 'Reboco atrasado']);
    Issue::factory()->create(['project_id' => $running->id, 'priority' => 'critical', 'title' => 'Vazamento crítico', 'created_by' => $user->id]);

    $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();
    $kpis = collect($response->viewData('kpis'))->pluck('value', 'key');

    expect($kpis['projects_total'])->toBe(2)
        ->and($kpis['projects_in_progress'])->toBe(1)
        ->and($kpis['projects_completed'])->toBe(1)
        ->and($kpis['activities_late'])->toBe(1)
        ->and($kpis['issues_open'])->toBe(1);
    $response->assertSee('Reboco atrasado')->assertSee('Vazamento crítico');
});

test('RN-003 o colaborador vê no painel só os números das obras da equipe dele', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Collaborator);
    $mine = projectFor($organization);
    projectFor($organization);
    addToTeam($mine, $user);

    $kpis = collect($this->actingAs($user)->get(route('dashboard'))->viewData('kpis'))->pluck('value', 'key');

    expect($kpis['projects_total'])->toBe(1);
});

test('CA-041 / CA-042 concluir uma atividade atrasada atualiza os indicadores do painel', function () {
    [$organization, $user] = organizationWithUser();
    $activity = Activity::factory()->late()->create(['project_id' => projectFor($organization)->id]);
    $kpis = fn () => collect($this->actingAs($user)->get(route('dashboard'))->viewData('kpis'))->pluck('value', 'key');

    expect($kpis()['activities_late'])->toBe(1);

    $this->post(route('activities.progress', $activity), ['progress' => '100', 'status' => 'completed'])
        ->assertSessionHasNoErrors();

    expect($kpis()['activities_late'])->toBe(0);
});

test('RF-123 / RF-124 cotações em andamento e orçamentos vigentes vêm do banco, só da empresa atual', function () {
    [$organization, $user] = organizationWithUser();
    [$other, $otherUser] = organizationWithUser();
    quotationWithProposals($organization, $user, ['A' => ['10.00']]);   // aguardando propostas: em andamento
    quotationWithProposals($other, $otherUser, ['B' => ['10.00']]);     // outra empresa: não conta
    $budget = budgetWithItem($organization, $user);
    budgetWithItem($other, $otherUser);
    actingIn($organization, $user);
    app(App\Services\Budgets\BudgetService::class)->approve($budget, $user);
    app(App\Services\Budgets\BudgetService::class)->revise($budget->fresh(), $user); // a versão 2 não conta como outro orçamento

    $kpis = collect($this->actingAs($user)->get(route('dashboard'))->viewData('kpis'))->pluck('value', 'key');
    expect($kpis['quotations_open'])->toBe(1)->and($kpis['budgets_total'])->toBe(1);

    // O colaborador não vê cotações nem orçamentos: os cartões nem aparecem
    $worker = memberOf($organization, OrganizationRole::Collaborator);
    $keys = collect($this->actingAs($worker)->get(route('dashboard'))->viewData('kpis'))->pluck('key');
    expect($keys)->not->toContain('quotations_open')->not->toContain('budgets_total');
});
