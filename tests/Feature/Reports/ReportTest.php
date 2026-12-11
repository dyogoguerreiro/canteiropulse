<?php

use App\Enums\OrganizationRole;
use App\Models\Activity;
use App\Models\Issue;

// Relatórios com filtros e PDF (RF-127 a RF-134; CA-043, CA-044) e PDF do orçamento (RF-132)

test('CA-043 o relatório de obras mostra só os registros dos filtros e da própria empresa', function () {
    [$organization, $user] = organizationWithUser();
    [$other] = organizationWithUser();
    projectFor($organization, ['name' => 'Obra de março', 'start_date' => '2026-03-10']);
    projectFor($organization, ['name' => 'Obra de julho', 'start_date' => '2026-07-05']);
    projectFor($other, ['name' => 'Obra de outra empresa', 'start_date' => '2026-03-15']);

    $response = $this->actingAs($user)->get(route('reports.index', ['type' => 'projects', 'from' => '2026-03-01', 'to' => '2026-03-31']))
        ->assertOk();

    // o seletor de obra ativa do cabeçalho lista todas as obras: confere-se o conteúdo do relatório
    expect(collect($response->viewData('report')['rows'])->pluck('name')->all())->toBe(['Obra de março']);
});

test('CA-043 o filtro por obra restringe o relatório de atividades', function () {
    [$organization, $user] = organizationWithUser();
    $a = projectFor($organization);
    $b = projectFor($organization);
    Activity::factory()->create(['project_id' => $a->id, 'name' => 'Reboco interno']);
    Activity::factory()->late()->create(['project_id' => $b->id, 'name' => 'Pintura externa']);

    $rows = $this->actingAs($user)->get(route('reports.index', ['type' => 'activities', 'project_id' => $a->id]))->viewData('report')['rows'];
    expect(collect($rows)->pluck('activity')->all())->toBe(['Reboco interno']);

    $report = $this->get(route('reports.index', ['type' => 'activities']))->viewData('report');
    expect(collect($report['summary'])->firstWhere(0, __('reports.summary.late'))[1])->toBe('1');
});

test('CA-044 o relatório exportado é um PDF legível com os mesmos filtros', function () {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);
    Issue::factory()->create(['project_id' => $project->id, 'title' => 'Infiltração na laje', 'created_by' => $user->id]);

    $response = $this->actingAs($user)->get(route('reports.pdf', ['type' => 'issues', 'project_id' => $project->id]))->assertOk();

    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($response->getContent(), 0, 4))->toBe('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain('relatorio-issues');
});

test('RF-127 a RF-132 os seis relatórios abrem e exportam para quem tem permissão', function (string $type) {
    [$organization, $user] = organizationWithUser();
    quotationWithProposals($organization, $user, ['Alfa' => ['35.00'], 'Beta' => ['30.00']]);
    budgetWithItem($organization, $user);

    $this->actingAs($user)->get(route('reports.index', ['type' => $type]))->assertOk();
    $this->get(route('reports.pdf', ['type' => $type]))->assertOk()->assertHeader('content-type', 'application/pdf');
})->with(['projects', 'activities', 'issues', 'quotations', 'suppliers', 'budgets']);

test('RF-131 a comparação de fornecedores soma as propostas de cada fornecedor', function () {
    [$organization, $user] = organizationWithUser();
    quotationWithProposals($organization, $user, ['Alfa' => ['35.00'], 'Beta' => ['30.00']]);

    $rows = $this->actingAs($user)->get(route('reports.index', ['type' => 'suppliers']))->viewData('report')['rows'];

    expect($rows)->toHaveCount(2)
        ->and(collect($rows)->pluck('proposals')->all())->toBe(['1', '1']);
});

test('RF-133 período com data final anterior à inicial é recusado', function () {
    [, $user] = organizationWithUser();

    $this->actingAs($user)->get(route('reports.index', ['type' => 'projects', 'from' => '2026-05-10', 'to' => '2026-05-01']))
        ->assertSessionHasErrors('to');
});

test('RN-001 obra de outra empresa não pode ser usada como filtro do relatório', function () {
    [, $user] = organizationWithUser();
    [$other] = organizationWithUser();
    $foreign = projectFor($other);

    $this->actingAs($user)->get(route('reports.index', ['type' => 'projects', 'project_id' => $foreign->id]))
        ->assertSessionHasErrors('project_id');
});

test('RN-003 colaborador sem permissão de relatórios recebe 403', function () {
    [, $user] = organizationWithUser(OrganizationRole::Collaborator);

    $this->actingAs($user)->get(route('reports.index'))->assertForbidden();
    $this->get(route('reports.pdf'))->assertForbidden();
});

test('RF-132 o orçamento sai em PDF com etapas, itens e totais', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $budget = budgetWithItem($organization, $user, '50', '20.00', '20');

    $response = $this->actingAs($user)->get(route('budgets.pdf', $budget))->assertOk();

    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($response->getContent(), 0, 4))->toBe('%PDF')
        ->and($response->headers->get('content-disposition'))->toContain($budget->code.'-v1.pdf');
});

test('RN-001 PDF do orçamento de outra empresa não é encontrado', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$other, $otherUser] = organizationWithUser(OrganizationRole::Estimator);
    $foreign = budgetWithItem($other, $otherUser);

    $this->actingAs($user)->get(route('budgets.pdf', $foreign))->assertNotFound();
});
