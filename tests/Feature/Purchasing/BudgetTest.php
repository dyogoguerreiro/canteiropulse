<?php

use App\Enums\BudgetStatus;
use App\Enums\OrganizationRole;
use App\Models\Budget;
use App\Models\Expense;
use App\Services\Budgets\BudgetService;
use App\Services\Budgets\CostComparison;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Orçamentos, versões, despesas e comparação (RF-102 a RF-115, CA-035 a CA-040)

test('CA-035 orçamento cadastrado fica vinculado à obra, versão 1 em rascunho', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('budgets.store'), ['project_id' => $project->id, 'description' => 'Execução', 'bdi_percent' => '20'])
        ->assertRedirect();

    $budget = Budget::withoutGlobalScopes()->sole();
    expect($budget->project_id)->toBe($project->id)
        ->and($budget->version)->toBe(1)
        ->and($budget->status)->toBe(BudgetStatus::Draft);
});

test('CA-036 / CA-038 item 50 × R$ 20,00 = R$ 1.000,00 e o BDI de 20% leva o total a R$ 1.200,00', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $budget = budgetWithItem($organization, $user);
    $stage = $budget->stages()->sole();

    $this->actingAs($user)->post(route('budgets.items.store', $budget), [
        'budget_stage_id' => $stage->id, 'cost_type' => 'labor', 'description' => 'Pedreiro', 'unit_id' => unitId('h'), 'quantity' => '450', 'unit_cost' => '20,00', 'total' => '1',
    ])->assertSessionHasNoErrors();
    $this->actingAs($user)->put(route('budgets.update', $budget), ['description' => 'Execução', 'bdi_percent' => '20'])->assertSessionHasNoErrors();

    $budget->refresh();
    expect((string) $budget->items()->where('description', 'Bloco')->value('total'))->toBe('1000.00')
        ->and((string) $budget->direct_cost)->toBe('10000.00')   // CA-037: 1.000 + 9.000
        ->and((string) $budget->total)->toBe('12000.00');        // CA-038
});

test('RN-042 quantidade zero e etapa de outro orçamento são recusadas', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $budget = budgetWithItem($organization, $user);
    $other = budgetWithItem($organization, $user);

    $this->actingAs($user)->post(route('budgets.items.store', $budget), ['budget_stage_id' => $budget->stages()->sole()->id, 'cost_type' => 'material', 'description' => 'X', 'unit_id' => unitId(), 'quantity' => '0', 'unit_cost' => '1'])
        ->assertSessionHasErrors('quantity');
    $this->actingAs($user)->post(route('budgets.items.store', $budget), ['budget_stage_id' => $other->stages()->sole()->id, 'cost_type' => 'material', 'description' => 'X', 'unit_id' => unitId(), 'quantity' => '1', 'unit_cost' => '1'])
        ->assertSessionHas('error');
    expect($budget->items()->count())->toBe(1);
});

test('CA-039 orçamento aprovado não é editado; a revisão cria a versão 2 e a 1 continua disponível (RN-047)', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $budget = budgetWithItem($organization, $user, '10', '100.00');
    $this->actingAs($user)->post(route('budgets.approve', $budget))->assertSessionMissing('error');

    $this->actingAs($user)->put(route('budgets.update', $budget), ['description' => 'Mudou', 'bdi_percent' => '50'])->assertSessionHas('error');

    $this->actingAs($user)->post(route('budgets.revise', $budget))->assertRedirect();
    $v2 = Budget::withoutGlobalScopes()->where('version', 2)->sole();
    expect($v2->code)->toBe($budget->code)
        ->and($v2->status)->toBe(BudgetStatus::Draft)
        ->and($v2->parent_budget_id)->toBe($budget->id)
        ->and((string) $v2->total)->toBe('1000.00')
        ->and($v2->items()->withoutGlobalScopes()->count())->toBe(1);

    $this->actingAs($user)->post(route('budgets.approve', $v2));
    expect($budget->fresh()->status)->toBe(BudgetStatus::Superseded)
        ->and($v2->fresh()->status)->toBe(BudgetStatus::Approved);
    $this->actingAs($user)->get(route('budgets.show', $budget))->assertOk()->assertSee('v1');
});

test('CA-040 previsto, cotado e realizado aparecem separados, sem misturar as tabelas (RN-046, RN-048)', function () {
    Storage::fake('local');
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00', '100']]);
    $project = $quotation->project()->withoutGlobalScopes()->first();
    $material = $quotation->items()->withoutGlobalScopes()->sole()->itemable()->withoutGlobalScopes()->first();
    app(App\Services\Quotations\QuotationService::class)->select($quotation, $p['Alfa'], null, $user);

    $service = app(BudgetService::class);
    $budget = $service->create($project, ['description' => 'Execução', 'bdi_percent' => '10'], $user);
    $stage = $service->addStage($budget, 'Estrutura');
    $service->addItem($budget, ['budget_stage_id' => $stage->id, 'cost_type' => 'material', 'itemable_type' => 'material', 'itemable_id' => $material->id,
        'description' => 'Cimento', 'unit_id' => $material->unit_id, 'quantity' => '100', 'unit_cost' => '30.00']);
    $service->approve($budget, $user);

    $this->actingAs($user)->post(route('expenses.store', $project), [
        'cost_type' => 'material', 'description' => 'NF cimento', 'amount' => '1.200,00', 'expense_date' => now()->toDateString(),
        'receipt' => UploadedFile::fake()->createWithContent('nf.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
    ])->assertSessionHasNoErrors();

    actingIn($organization, $user);
    $costs = app(CostComparison::class)->forProject($project);
    expect($costs['rows']['material'])->toBe(['planned' => '3000.00', 'quoted' => '3500.00', 'actual' => '1200.00'])
        ->and($costs['totals']['planned_total'])->toBe('3300.00')   // com BDI 10%
        ->and($costs['totals']['quoted_total'])->toBe('3600.00')    // com frete
        ->and($costs['items'][0]['difference'])->toBe('5.00')       // 35,00 − 30,00 por saco
        ->and($costs['items'][0]['compatible'])->toBeTrue();

    $this->actingAs($user)->get(route('projects.show', [$project, 'tab' => 'budget']))->assertOk();
});

test('RF-111 despesa com valor zero ou data futura é recusada', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('expenses.store', $project), ['cost_type' => 'material', 'description' => 'X', 'amount' => '0', 'expense_date' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors(['amount', 'expense_date']);
    expect(Expense::withoutGlobalScopes()->count())->toBe(0);
});

test('SEG-03 orçamento de outra empresa não é encontrado e colaborador não acessa orçamentos', function () {
    [$orgA, $userA] = organizationWithUser();
    [$orgB, $userB] = organizationWithUser();
    $foreign = budgetWithItem($orgB, $userB);
    $worker = memberOf($orgA, OrganizationRole::Collaborator);

    $this->actingAs($userA)->get(route('budgets.show', $foreign))->assertNotFound();
    $this->actingAs($userA)->post(route('budgets.approve', $foreign))->assertNotFound();
    $this->actingAs($worker)->get(route('budgets.index'))->assertForbidden();
});
