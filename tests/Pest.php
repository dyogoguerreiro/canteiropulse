<?php

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use App\Services\Organizations\OrganizationRegistrar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Testes funcionais (Feature): banco PostgreSQL de testes, zerado a cada teste.
| Testes unitários (Unit): sem banco, mas com o Laravel carregado (tradução, configuração).
*/
pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/**
 * Cria uma empresa com os papéis padrão e um usuário vinculado com o papel indicado.
 *
 * @return array{0: Organization, 1: User}
 */
function organizationWithUser(OrganizationRole $role = OrganizationRole::Admin, array $userAttributes = []): array
{
    $registrar = app(OrganizationRegistrar::class);
    $owner = User::factory()->create($role === OrganizationRole::Admin ? $userAttributes : []);
    $organization = $registrar->register($owner, ['name' => fake()->company(), 'person_type' => 'PJ']);

    if ($role !== OrganizationRole::Admin) {
        $member = User::factory()->create($userAttributes);
        $registrar->attachUser($organization, $member, $role);
    }

    // Recarrega do banco, como o Laravel faz a cada requisição real (todos os campos preenchidos)
    return [$organization->fresh(), ($member ?? $owner)->fresh()];
}

/** Obra de uma empresa específica (sem depender da empresa atual). */
function projectFor(Organization $organization, array $attributes = []): App\Models\Project
{
    return App\Models\Project::factory()->forOrganization($organization)->create($attributes);
}

/** Inclui o usuário na equipe da obra (RF-033). */
function addToTeam(App\Models\Project $project, User $user): void
{
    $project->members()->attach($user->id, ['organization_id' => $project->organization_id]);
}

/** Usuário novo vinculado à empresa com o papel indicado (recarregado do banco). */
function memberOf(Organization $organization, OrganizationRole $role): User
{
    $user = User::factory()->create();
    app(OrganizationRegistrar::class)->attachUser($organization, $user, $role);

    return $user->fresh();
}

/*
| Fase 4: compras e custos
*/

/** Executa como se o usuário estivesse logado na empresa (para usar os Services direto nos testes). */
function actingIn(Organization $organization, User $user): void
{
    app(App\Services\Organizations\CurrentOrganization::class)->set($organization, $user);
}

function unitId(string $symbol = 'un'): int
{
    return App\Models\Unit::withoutGlobalScopes()->whereNull('organization_id')->where('symbol', $symbol)->value('id');
}

/** Material do catálogo de uma empresa específica. */
function materialFor(Organization $organization, array $attributes = []): App\Models\Material
{
    $material = new App\Models\Material(Illuminate\Support\Arr::except($attributes, 'reference_price') + [
        'code' => 'MAT-'.fake()->unique()->numerify('#####'),
        'description' => fake()->words(3, true),
        'unit_id' => unitId('sc'),
    ]);
    $material->forceFill(['organization_id' => $organization->id, 'reference_price' => $attributes['reference_price'] ?? '10.00'])->save();

    return $material->fresh();
}

/** Fornecedor ativo de uma empresa específica. */
function supplierFor(Organization $organization, array $attributes = []): App\Models\Supplier
{
    $supplier = new App\Models\Supplier($attributes + ['name' => fake()->company(), 'person_type' => 'PJ']);
    $supplier->forceFill(['organization_id' => $organization->id])->save();

    return $supplier->fresh();
}

/**
 * Cotação em análise com um item (100 sc) e uma proposta por preço unitário informado.
 *
 * @param  array<string, array{0: string, 1?: string, 2?: string}>  $offers  nome do fornecedor => [preço, frete, desconto]
 * @return array{0: App\Models\Quotation, 1: array<string, App\Models\SupplierProposal>}
 */
function quotationWithProposals(Organization $organization, User $user, array $offers): array
{
    actingIn($organization, $user);
    $service = app(App\Services\Quotations\QuotationService::class);
    $quotation = $service->create(projectFor($organization), ['description' => 'Cimento', 'quotation_date' => now()], $user);
    $item = $service->addItem($quotation, materialFor($organization), '100');
    $service->send($quotation, $user);

    $proposals = [];
    foreach ($offers as $name => $offer) {
        $proposals[$name] = $service->registerProposal($quotation, supplierFor($organization, ['name' => $name]),
            ['freight' => $offer[1] ?? '0', 'discount' => $offer[2] ?? '0'], [$item->id => $offer[0]], $user);
    }

    return [$quotation->fresh(), $proposals];
}

/** Orçamento com uma etapa e um item (CA-036 a CA-040, RF-132). */
function budgetWithItem(App\Models\Organization $organization, App\Models\User $user, string $quantity = '50', string $unitCost = '20.00', string $bdi = '0'): App\Models\Budget
{
    actingIn($organization, $user);
    $service = app(App\Services\Budgets\BudgetService::class);
    $budget = $service->create(projectFor($organization), ['description' => 'Execução', 'bdi_percent' => $bdi], $user);
    $stage = $service->addStage($budget, 'Alvenaria');
    $service->addItem($budget, ['budget_stage_id' => $stage->id, 'cost_type' => 'material', 'description' => 'Bloco', 'unit_id' => unitId(), 'quantity' => $quantity, 'unit_cost' => $unitCost]);

    return $budget->fresh();
}
