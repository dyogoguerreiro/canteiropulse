<?php

use App\Enums\OrganizationRole;

// As telas da Fase 4 abrem sem erro, com dados, nos três idiomas (RF-145)

test('RF-145 telas de catálogo, fornecedores, cotações e orçamentos abrem em pt_BR, en e es', function (string $locale) {
    [$organization, $user] = organizationWithUser(OrganizationRole::Admin, ['locale' => $locale]);
    [$quotation, $p] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00', '10'], 'Beta' => ['30.00']]);
    $project = $quotation->project()->withoutGlobalScopes()->first();
    $material = materialFor($organization);
    $supplier = $p['Alfa']->supplier()->withoutGlobalScopes()->first();

    $urls = [
        route('catalog.index'), route('catalog.list', 'services'), route('catalog.create', 'materials'),
        route('catalog.show', ['materials', $material]), route('catalog.edit', ['materials', $material]),
        route('suppliers.index'), route('suppliers.create'), route('suppliers.show', $supplier), route('suppliers.edit', $supplier),
        route('quotations.index'), route('quotations.create'), route('quotations.show', $quotation), route('quotations.compare', $quotation),
        route('quotations.proposals.create', $quotation), route('quotations.proposals.edit', [$quotation, $p['Alfa']]),
        route('projects.show', [$project, 'tab' => 'materials']), route('projects.show', [$project, 'tab' => 'quotations']),
        route('projects.show', [$project, 'tab' => 'costs']),
        // Relatórios e PDF nos três idiomas (RF-127 a RF-134)
        route('reports.index', ['type' => 'suppliers']), route('reports.index', ['type' => 'expenses']),
        route('reports.pdf', ['type' => 'quotations']), route('reports.pdf', ['type' => 'expenses']),
    ];

    foreach ($urls as $url) {
        $this->actingAs($user)->get($url)->assertOk();
    }
})->with(['pt_BR', 'en', 'es']);

test('RF-145 a comparação mostra os valores no formato do idioma do usuário', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Admin, ['locale' => 'en']);
    [$quotation] = quotationWithProposals($organization, $user, ['Alfa' => ['35.00']]);

    $this->actingAs($user)->get(route('quotations.compare', $quotation))->assertOk()
        ->assertSee('R$3,500.00')->assertSee('Lowest total');
});
