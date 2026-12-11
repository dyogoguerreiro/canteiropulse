<?php

use App\Enums\OrganizationRole;
use App\Models\Budget;
use App\Models\Expense;
use App\Models\Quotation;
use Illuminate\Support\Facades\Storage;


beforeEach(fn () => Storage::fake('local'));

test('COT-INS-01 gera a cotação com os insumos marcados, criando os itens no catálogo', function () {
    [$organization, $user, $project, $keys] = projectWithBudget();

    $this->post(route('budgets.inputs.quotation', $project), [
        'keys' => [$keys['I2543'], $keys['I0537'], $keys['94267']], 'description' => 'Insumos da etapa 1',
    ])->assertRedirect();

    $quotation = Quotation::with('items.unit')->sole();
    $items = $quotation->items->keyBy('budget_input_key');
    expect($quotation->items)->toHaveCount(3)
        ->and($items[$keys['I2543']]->quantity)->toBe('15.0000')
        ->and($items[$keys['I2543']]->itemable_type)->toBe('service')     // mão de obra é contratada
        ->and($items[$keys['I0537']]->itemable_type)->toBe('material')
        ->and($items[$keys['94267']]->quantity)->toBe('40.0000')
        ->and(App\Models\Material::where('code', 'SEINFRA I0537')->exists())->toBeTrue();
});

test('COT-INS-02 cotado aprovado e despesa ligada aparecem no previsto × cotado × realizado do insumo', function () {
    [$organization, $user, $project, $keys] = projectWithBudget();
    $service = app(App\Services\Quotations\QuotationService::class);
    $rows = collect(app(App\Services\Budgets\BudgetInputs::class)->forBudget(Budget::sole())['inputs'])->keyBy('code');
    $quotation = $service->createFromInputs($project, [$rows['I2543']], ['description' => 'MO', 'quotation_date' => now()], $user);
    $service->send($quotation, $user);
    $item = $quotation->items()->sole();
    $proposal = $service->registerProposal($quotation, supplierFor($organization), [], [$item->id => '22.00'], $user);
    $service->select($quotation->fresh(), $proposal, null, $user);

    $this->post(route('expenses.store', $project), [
        'cost_type' => 'labor', 'description' => 'Serventes semana 1', 'amount' => '150,00',
        'expense_date' => today()->toDateString(), 'budget_input_key' => $keys['I2543'],
    ])->assertSessionHasNoErrors();

    $r = app(App\Services\Budgets\InputTracking::class)->forBudget(Budget::sole());
    $row = collect($r['inputs'])->keyBy('code')['I2543'];
    // 15 h × R$ 22,00 = 330,00 cotado; referência 15 h × 19,60 = 294,00; diferença +36,00
    expect($row['quoted_total'])->toBe('330.00')->and($row['quoted_price'])->toBe('22.00')
        ->and($row['variance'])->toBe('36.00')->and($row['actual'])->toBe('150.00')
        ->and($r['tracking']['quoted'])->toBe('330.00')->and($r['tracking']['actual'])->toBe('150.00')
        ->and(Expense::sole()->budget_input_key)->toBe($keys['I2543']);

    $this->get(route('projects.show', [$project, 'tab' => 'budget', 'view' => 'inputs']))->assertOk()->assertSee($quotation->code);
});

test('SEG-COT-INS chave inventada é recusada e técnico (só vê) não gera cotação', function () {
    [$organization, $user, $project, $keys] = projectWithBudget();
    $this->post(route('budgets.inputs.quotation', $project), ['keys' => ['X|Y|Z'], 'description' => 'x'])->assertSessionHasErrors('keys.0');
    $this->post(route('expenses.store', $project), ['cost_type' => 'labor', 'description' => 'x', 'amount' => '1',
        'expense_date' => today()->toDateString(), 'budget_input_key' => 'X|Y|Z'])->assertSessionHasErrors('budget_input_key');

    $tech = memberOf($organization, OrganizationRole::TechnicalLead);
    addToTeam($project, $tech);
    $this->actingAs($tech)->post(route('budgets.inputs.quotation', $project), ['keys' => [$keys['I2543']], 'description' => 'x'])->assertForbidden();
    expect(Quotation::count())->toBe(0);
});
