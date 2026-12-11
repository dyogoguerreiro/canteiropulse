<?php

use App\Enums\OrganizationRole;
use App\Models\Expense;
use App\Services\Costs\CostComparison;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Despesas realizadas e comparação cotado × realizado (RF-111, RF-112, RN-046). O CanteiroPulse não faz orçamento.

test('CA-040 cotado e realizado aparecem separados, sem misturar as tabelas (RN-046)', function () {
    Storage::fake('local');
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00', '100']]);
    $project = $quotation->project()->withoutGlobalScopes()->first();
    app(App\Services\Quotations\QuotationService::class)->select($quotation, $p['Alfa'], null, $user);

    $this->actingAs($user)->post(route('expenses.store', $project), [
        'cost_type' => 'material', 'description' => 'NF cimento', 'amount' => '1.200,00', 'expense_date' => now()->toDateString(),
        'receipt' => UploadedFile::fake()->createWithContent('nf.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF"),
    ])->assertSessionHasNoErrors();

    actingIn($organization, $user);
    $costs = app(CostComparison::class)->forProject($project);
    expect($costs['rows']['material'])->toBe(['quoted' => '3500.00', 'actual' => '1200.00'])
        ->and($costs['totals']['quoted_total'])->toBe('3600.00')    // com frete
        ->and($costs['totals']['actual_total'])->toBe('1200.00');

    $this->actingAs($user)->get(route('projects.show', [$project, 'tab' => 'costs']))->assertOk()->assertSee('NF cimento');
});

test('RF-111 despesa com valor zero ou data futura é recusada', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('expenses.store', $project), ['cost_type' => 'material', 'description' => 'X', 'amount' => '0', 'expense_date' => now()->addDay()->toDateString()])
        ->assertSessionHasErrors(['amount', 'expense_date']);
    expect(Expense::withoutGlobalScopes()->count())->toBe(0);
});

test('SEG-03 despesa de outra empresa não é encontrada e colaborador não lança despesas', function () {
    [$orgA, $userA] = organizationWithUser();
    [$orgB, $userB] = organizationWithUser();
    $foreign = expenseFor($orgB, $userB);
    $worker = memberOf($orgA, OrganizationRole::Collaborator);
    $project = projectFor($orgA);

    $this->actingAs($userA)->delete(route('expenses.destroy', [$foreign->project_id, $foreign]))->assertNotFound();
    $this->actingAs($worker)->post(route('expenses.store', $project), ['cost_type' => 'material', 'description' => 'X', 'amount' => '10', 'expense_date' => now()->toDateString()])
        ->assertForbidden();
    expect(Expense::withoutGlobalScopes()->count())->toBe(1);
});
