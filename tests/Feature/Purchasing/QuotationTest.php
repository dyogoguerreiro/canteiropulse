<?php

use App\Enums\OrganizationRole;
use App\Enums\ProposalStatus;
use App\Enums\QuotationStatus;
use App\Models\AuditLog;
use App\Models\Quotation;
use App\Models\SupplierProposal;

// Cotações, propostas, comparação e escolha (RF-084 a RF-101, CA-025 a CA-034)

test('CA-025 / CA-026 cotação criada em elaboração e item associado com quantidade válida', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $project = projectFor($organization);
    $material = materialFor($organization);

    $this->actingAs($user)->post(route('quotations.store'), ['project_id' => $project->id, 'description' => 'Cimento', 'quotation_date' => now()->toDateString()])
        ->assertRedirect();
    $quotation = Quotation::withoutGlobalScopes()->sole();
    expect($quotation->status)->toBe(QuotationStatus::Draft)
        ->and($quotation->code)->toBe('COT-'.now()->year.'-0001');

    $this->actingAs($user)->post(route('quotations.items.store', $quotation), ['kind' => 'material', 'catalog_id' => $material->id, 'quantity' => '0'])
        ->assertSessionHasErrors('quantity'); // RN-029
    $this->actingAs($user)->post(route('quotations.items.store', $quotation), ['kind' => 'material', 'catalog_id' => $material->id, 'quantity' => '100,5'])
        ->assertSessionHasNoErrors();

    $item = $quotation->items()->withoutGlobalScopes()->sole();
    expect((string) $item->quantity)->toBe('100.5000')->and($item->description)->toBe($material->description);
});

test('RN-028 cotação sem itens não pode ser enviada aos fornecedores', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    $this->actingAs($user)->post(route('quotations.store'), ['project_id' => projectFor($organization)->id, 'description' => 'Vazia', 'quotation_date' => now()->toDateString()]);
    $quotation = Quotation::withoutGlobalScopes()->sole();

    $this->actingAs($user)->post(route('quotations.transition', [$quotation, 'send']))->assertSessionHas('error');
    expect($quotation->fresh()->status)->toBe(QuotationStatus::Draft);
});

test('CA-027 proposta válida guarda preços e condições; subtotal e total são calculados no servidor', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$quotation] = quotationWithProposals($organization, $user, []);
    $item = $quotation->items()->withoutGlobalScopes()->sole();
    $supplier = supplierFor($organization);

    $this->actingAs($user)->post(route('quotations.proposals.store', $quotation), [
        'supplier_id' => $supplier->id, 'prices' => [$item->id => '35,00'], 'freight' => '100', 'discount' => '50',
        'delivery_days' => 5, 'payment_terms' => '30 dias', 'valid_until' => now()->addWeek()->toDateString(),
        'total' => '1', // campo forjado: ignorado
    ])->assertSessionHasNoErrors();

    $proposal = SupplierProposal::withoutGlobalScopes()->sole();
    expect((string) $proposal->items_total)->toBe('3500.00')   // CA-028
        ->and((string) $proposal->total)->toBe('3550.00')        // CA-029
        ->and($proposal->payment_terms)->toBe('30 dias')
        ->and($quotation->fresh()->status)->toBe(QuotationStatus::UnderAnalysis);
});

test('RN-026 proposta de fornecedor de outra empresa é recusada', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$other] = organizationWithUser();
    [$quotation] = quotationWithProposals($organization, $user, []);
    $item = $quotation->items()->withoutGlobalScopes()->sole();

    $this->actingAs($user)->post(route('quotations.proposals.store', $quotation), ['supplier_id' => supplierFor($other)->id, 'prices' => [$item->id => '1']])
        ->assertSessionHasErrors('supplier_id');
});

test('RN-033 desconto maior que o valor da proposta é recusado', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$quotation] = quotationWithProposals($organization, $user, []);
    $item = $quotation->items()->withoutGlobalScopes()->sole();

    $this->actingAs($user)->post(route('quotations.proposals.store', $quotation), ['supplier_id' => supplierFor($organization)->id, 'prices' => [$item->id => '1.00'], 'discount' => '500'])
        ->assertSessionHas('error');
    expect(SupplierProposal::withoutGlobalScopes()->count())->toBe(0);
});

test('CA-030 a comparação mostra os totais e destaca a menor proposta, sem escolhê-la (RN-035)', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00', '100'], 'Beta' => ['34.00', '250'], 'Gama' => ['33.00', '0', '0']]);

    $response = $this->actingAs($user)->get(route('quotations.compare', $quotation))->assertOk()
        ->assertSee('Alfa')->assertSee('Beta')->assertSee('Gama');
    expect($response->viewData('lowest'))->toBe([$p['Gama']->id])
        ->and($quotation->fresh()->selected_proposal_id)->toBeNull();
});

test('RN-034 proposta incompleta ou vencida não disputa a menor proposta', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Cara' => ['50.00'], 'Vencida' => ['10.00']]);
    $p['Vencida']->forceFill(['valid_until' => now()->subDay()])->save();

    actingIn($organization, $user);
    $comparison = app(App\Services\Quotations\QuotationService::class)->comparison($quotation);
    expect($comparison['comparable'][$p['Vencida']->id])->toBeFalse()
        ->and($comparison['lowest'])->toBe([$p['Cara']->id]);
});

test('CA-031 escolha da menor proposta é registrada com autor e data, sem justificativa', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00'], 'Beta' => ['30.00']]);

    $this->actingAs($user)->post(route('quotations.select', $quotation), ['proposal_id' => $p['Beta']->id])->assertSessionHasNoErrors()->assertSessionMissing('error');

    $quotation->refresh();
    expect($quotation->status)->toBe(QuotationStatus::Approved)
        ->and($quotation->selected_proposal_id)->toBe($p['Beta']->id)
        ->and($quotation->selected_by)->toBe($user->id)
        ->and($quotation->selected_at)->not->toBeNull()
        ->and($p['Beta']->fresh()->status)->toBe(ProposalStatus::Selected)
        ->and(AuditLog::withoutGlobalScopes()->where('action', 'quotation.proposal_selected')->exists())->toBeTrue();
});

test('CA-032 escolher proposta que não é a menor exige justificativa (RN-037)', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00'], 'Beta' => ['30.00']]);

    $this->actingAs($user)->post(route('quotations.select', $quotation), ['proposal_id' => $p['Alfa']->id])->assertSessionHas('error');
    expect($quotation->fresh()->status)->toBe(QuotationStatus::UnderAnalysis);

    $this->actingAs($user)->post(route('quotations.select', $quotation), ['proposal_id' => $p['Alfa']->id, 'justification' => 'Prazo de entrega menor.'])
        ->assertSessionMissing('error');
    expect($quotation->fresh()->selection_justification)->toBe('Prazo de entrega menor.');
});

test('RN-036 técnico (só consulta) não pode escolher a proposta', function () {
    [$organization, $estimator] = organizationWithUser(OrganizationRole::Estimator);
    $tech = memberOf($organization, OrganizationRole::TechnicalLead);
    [$quotation, $p] = quotationWithProposals($organization, $estimator, ['Alfa' => ['35.00']]);

    $this->actingAs($tech)->get(route('quotations.compare', $quotation))->assertOk();
    $this->actingAs($tech)->post(route('quotations.select', $quotation), ['proposal_id' => $p['Alfa']->id])->assertForbidden();
});

test('RN-038 / RN-039 revisão depois da escolha preserva a proposta escolhida e cria nova versão', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00']]);
    $item = $quotation->items()->withoutGlobalScopes()->sole();
    $this->actingAs($user)->post(route('quotations.select', $quotation), ['proposal_id' => $p['Alfa']->id]);

    $this->actingAs($user)->put(route('quotations.proposals.update', [$quotation, $p['Alfa']]), ['prices' => [$item->id => '40.00']])
        ->assertSessionHasNoErrors();

    $revisions = SupplierProposal::withoutGlobalScopes()->orderBy('revision')->get();
    expect($revisions)->toHaveCount(2)
        ->and($revisions[0]->status)->toBe(ProposalStatus::Selected)
        ->and((string) $revisions[0]->total)->toBe('3500.00')
        ->and($revisions[1]->revision)->toBe(2)
        ->and((string) $revisions[1]->total)->toBe('4000.00')
        ->and($quotation->fresh()->selected_proposal_id)->toBe($p['Alfa']->id);
});

test('CA-034 relatório da cotação em PDF', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$quotation] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00'], 'Beta' => ['30.00']]);

    $response = $this->actingAs($user)->get(route('quotations.pdf', $quotation))->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

test('CA-007 usuário lista e abre só cotações da própria empresa (troca de ID dá 404)', function () {
    [$orgA, $userA] = organizationWithUser();
    [$orgB, $userB] = organizationWithUser();
    [$mine] = quotationWithProposals($orgA, $userA, ['Alfa' => ['1.00']]);
    [$foreign, $foreignP] = quotationWithProposals($orgB, $userB, ['Beta' => ['1.00']]);

    $response = $this->actingAs($userA)->get(route('quotations.index'))->assertOk();
    expect($response->viewData('quotations')->pluck('id')->all())->toBe([$mine->id]);
    $this->actingAs($userA)->get(route('quotations.show', $foreign))->assertNotFound();
    $this->actingAs($userA)->get(route('quotations.compare', $foreign))->assertNotFound();
    $this->actingAs($userA)->post(route('quotations.select', $mine), ['proposal_id' => $foreignP['Beta']->id])->assertNotFound();
});
