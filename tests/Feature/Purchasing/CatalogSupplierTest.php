<?php

use App\Enums\OrganizationRole;
use App\Models\Material;
use App\Models\PriceHistory;
use App\Models\Supplier;

// Catálogo e fornecedores (RF-059 a RF-083, CA-021 a CA-024, CA-033)

test('CA-021 / CA-022 material com campos obrigatórios e unidade válida entra no catálogo', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);

    $this->actingAs($user)->post(route('catalog.store', 'materials'), [
        'code' => 'MAT-100', 'description' => 'Cimento CP II', 'unit_id' => unitId('sc'), 'reference_price' => '38,90',
    ])->assertRedirect();

    $material = Material::withoutGlobalScopes()->sole();
    expect($material->organization_id)->toBe($organization->id)
        ->and((string) $material->reference_price)->toBe('38.90')
        ->and($material->unit_id)->toBe(unitId('sc'));
});

test('CA-022 material sem unidade ou com unidade inexistente é recusado (RN-023)', function () {
    [, $user] = organizationWithUser(OrganizationRole::Estimator);

    $this->actingAs($user)->post(route('catalog.store', 'materials'), ['code' => 'X', 'description' => 'Sem unidade'])
        ->assertSessionHasErrors('unit_id');
    $this->actingAs($user)->post(route('catalog.store', 'materials'), ['code' => 'X', 'description' => 'Unidade falsa', 'unit_id' => 999999])
        ->assertSessionHasErrors('unit_id');
    expect(Material::withoutGlobalScopes()->count())->toBe(0);
});

test('CA-033 mudar o preço de referência guarda o histórico e não altera a proposta já registrada (RN-025)', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);
    [$quotation, $proposals] = quotationWithProposals($organization, $user, ['Fornecedor A' => ['35.00']]);
    $material = Material::withoutGlobalScopes()->sole();

    $this->actingAs($user)->put(route('catalog.update', ['materials', $material]), [
        'code' => $material->code, 'description' => $material->description, 'unit_id' => $material->unit_id, 'reference_price' => '99.00',
    ])->assertRedirect();

    expect((string) $material->fresh()->reference_price)->toBe('99.00')
        ->and(PriceHistory::withoutGlobalScopes()->where('priceable_id', $material->id)->value('price'))->toBe('10.00')
        ->and((string) $proposals['Fornecedor A']->items()->withoutGlobalScopes()->sole()->unit_price)->toBe('35.00')
        ->and((string) $proposals['Fornecedor A']->fresh()->total)->toBe('3500.00');
});

test('CA-023 fornecedor com dados obrigatórios fica disponível; CNPJ é validado e gravado só com dígitos', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Estimator);

    $this->actingAs($user)->post(route('suppliers.store'), ['name' => 'Depósito X', 'person_type' => 'PJ', 'document' => '11.222.333/0001-80'])
        ->assertSessionHasErrors('document');
    $this->actingAs($user)->post(route('suppliers.store'), ['name' => 'Depósito X', 'person_type' => 'PJ', 'document' => '11.222.333/0001-81'])
        ->assertRedirect();

    $supplier = Supplier::withoutGlobalScopes()->sole();
    expect($supplier->document)->toBe('11222333000181')->and($supplier->organization_id)->toBe($organization->id);

    // Documento repetido na mesma empresa é recusado
    $this->actingAs($user)->post(route('suppliers.store'), ['name' => 'Outro', 'person_type' => 'PJ', 'document' => '11222333000181'])
        ->assertSessionHasErrors('document');
});

test('CA-024 a empresa A não vê nem abre fornecedores e materiais da empresa B', function () {
    [$orgA, $userA] = organizationWithUser();
    [$orgB] = organizationWithUser();
    supplierFor($orgA, ['name' => 'Fornecedor da A']);
    $foreign = supplierFor($orgB, ['name' => 'Fornecedor da B']);
    $foreignMaterial = materialFor($orgB);

    $this->actingAs($userA)->get(route('suppliers.index'))->assertOk()
        ->assertSee('Fornecedor da A')->assertDontSee('Fornecedor da B');
    $this->actingAs($userA)->get(route('suppliers.show', $foreign))->assertNotFound();
    $this->actingAs($userA)->get(route('catalog.show', ['materials', $foreignMaterial]))->assertNotFound();
});

test('SEG-03 colaborador não acessa o catálogo; técnico vê mas não cadastra', function () {
    [$organization, $tech] = organizationWithUser(OrganizationRole::TechnicalLead);
    $worker = memberOf($organization, OrganizationRole::Collaborator);

    $this->actingAs($worker)->get(route('catalog.list', 'materials'))->assertForbidden();
    $this->actingAs($tech)->get(route('catalog.list', 'materials'))->assertOk();
    $this->actingAs($tech)->post(route('catalog.store', 'materials'), ['code' => 'A', 'description' => 'B', 'unit_id' => unitId()])->assertForbidden();
});
