<?php

namespace Database\Seeders;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\Material;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\Service;
use App\Models\Unit;
use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Budgets\ExpenseService;
use App\Services\Catalog\CatalogService;
use App\Services\Organizations\CurrentOrganization;
use App\Services\Quotations\QuotationService;
use App\Services\Suppliers\SupplierService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Dados de demonstração da Fase 4: catálogo, fornecedores, cotações com propostas e um orçamento
 * com versões e despesas. Tudo passa pelos Services, então os cálculos são os mesmos do sistema.
 */
class DemoPurchasingSeeder extends Seeder
{
    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly CatalogService $catalog,
        private readonly SupplierService $suppliers,
        private readonly QuotationService $quotations,
        private readonly BudgetService $budgets,
        private readonly ExpenseService $expenses,
    ) {}

    public function run(): void
    {
        $org = Organization::where('name', 'Construtora Horizonte Ltda')->firstOrFail();
        if (Quotation::withoutGlobalScopes()->where('organization_id', $org->id)->exists()) {
            return; // já semeado
        }
        $buyer = User::where('email', 'orcamento@demo.canteiropulse.test')->firstOrFail();
        $manager = User::where('email', 'gerente@demo.canteiropulse.test')->firstOrFail();

        $this->within($org, $buyer, function () use ($buyer, $manager) {
            $unit = fn (string $symbol) => Unit::where('symbol', $symbol)->value('id');
            $cat = fn (string $name, CategoryType $type) => Category::create(['name' => $name, 'type' => $type->value])->id;

            // Catálogo (RF-059 a RF-073)
            $basic = $cat('Materiais básicos', CategoryType::Material);
            $hydraulic = $cat('Hidráulica', CategoryType::Material);
            $labor = $cat('Mão de obra terceirizada', CategoryType::Service);
            $supplyBasic = $cat('Material de construção', CategoryType::Supplier);
            $supplyHydraulic = $cat('Hidráulica e elétrica', CategoryType::Supplier);

            $m = [];
            foreach ([
                ['MAT-001', 'Cimento CP II-E 32, saco 50 kg', 'sc', '38.90', $basic],
                ['MAT-002', 'Areia média lavada', 'm³', '115.00', $basic],
                ['MAT-003', 'Brita 1', 'm³', '128.00', $basic],
                ['MAT-004', 'Bloco cerâmico 9x19x29 cm', 'un', '1.35', $basic],
                ['MAT-005', 'Vergalhão CA-50 10 mm, barra 12 m', 'pç', '52.40', $basic],
                ['MAT-006', 'Tubo PVC soldável 25 mm, barra 6 m', 'pç', '24.90', $hydraulic],
            ] as [$code, $desc, $u, $price, $category]) {
                $m[$code] = $this->catalog->create(Material::class, ['code' => $code, 'description' => $desc, 'unit_id' => $unit($u), 'category_id' => $category, 'reference_price' => $price], $buyer);
            }
            $masonry = $this->catalog->create(Service::class, ['code' => 'SRV-001', 'description' => 'Assentamento de alvenaria de vedação', 'unit_id' => $unit('m²'), 'category_id' => $labor, 'reference_price' => '32.00'], $buyer);
            // Reajuste do cimento: gera histórico de preço (RN-025)
            $this->catalog->update($m['MAT-001'], ['reference_price' => '41.50'], $buyer);

            // Fornecedores (RF-074 a RF-083)
            $s1 = $this->suppliers->create(['name' => 'Depósito Bom Preço Materiais Ltda', 'trade_name' => 'Bom Preço', 'person_type' => 'PJ', 'document' => self::cnpj('112223330001'), 'phone' => '(85) 3222-1000', 'email' => 'vendas@bompreco.test', 'city' => 'Fortaleza', 'state' => 'CE'], [$supplyBasic], $buyer);
            $s2 = $this->suppliers->create(['name' => 'Casa do Construtor Nordeste S.A.', 'trade_name' => 'Casa do Construtor', 'person_type' => 'PJ', 'document' => self::cnpj('445556660001'), 'phone' => '(85) 3333-2000', 'city' => 'Fortaleza', 'state' => 'CE'], [$supplyBasic, $supplyHydraulic], $buyer);
            $s3 = $this->suppliers->create(['name' => 'Ferragens Maracanaú Ltda', 'person_type' => 'PJ', 'document' => self::cnpj('778889990001'), 'city' => 'Maracanaú', 'state' => 'CE'], [$supplyBasic], $buyer);
            $s1->contacts()->create(['name' => 'Rogério Pinto', 'role' => 'Vendedor', 'phone' => '(85) 98888-1000']);

            $aurora = Project::where('code', 'OB-2026-001')->firstOrFail();
            $clinic = Project::where('code', 'OB-2026-002')->firstOrFail();

            // Cotação 1: três propostas, a mais barata não é a escolhida (justificativa, RN-037)
            $q1 = $this->quotations->create($aurora, ['description' => 'Materiais para a alvenaria do 3º pavimento', 'quotation_date' => now()->subDays(20), 'deadline' => now()->subDays(12)], $buyer);
            $items = [];
            foreach ([['MAT-001', '120'], ['MAT-002', '18'], ['MAT-004', '9500'], ['MAT-005', '60']] as [$code, $qty]) {
                $items[$code] = $this->quotations->addItem($q1, $m[$code], $qty)->id;
            }
            $this->quotations->send($q1, $buyer);
            $prices = fn (array $p) => array_combine(array_values($items), $p);
            $p1 = $this->quotations->registerProposal($q1, $s1, ['freight' => '350.00', 'discount' => '0', 'delivery_days' => 3, 'payment_terms' => '30 dias', 'valid_until' => now()->addDays(10)], $prices(['40.20', '118.00', '1.29', '51.90']), $buyer);
            $p2 = $this->quotations->registerProposal($q1, $s2, ['freight' => '0', 'discount' => '250.00', 'delivery_days' => 7, 'payment_terms' => '28/56 dias', 'valid_until' => now()->addDays(15)], $prices(['39.50', '121.00', '1.33', '50.80']), $buyer);
            $this->quotations->registerProposal($q1, $s3, ['freight' => '600.00', 'delivery_days' => 10, 'payment_terms' => 'À vista', 'valid_until' => now()->addDays(5)], $prices(['42.00', '125.00', '1.40', '53.00']), $buyer);
            $lowest = $this->quotations->comparison($q1)['lowest'];
            $chosen = in_array($p1->id, $lowest, true) ? $p2 : $p1;
            $this->quotations->select($q1, $chosen, in_array($chosen->id, $lowest, true) ? null : 'Entrega em 3 dias evita parar a equipe de alvenaria; diferença pequena no total.', $manager);

            // Cotação 2: em análise, aguardando a decisão
            $q2 = $this->quotations->create($clinic, ['description' => 'Tubulação hidráulica dos consultórios', 'quotation_date' => now()->subDays(4)], $buyer);
            $pipe = $this->quotations->addItem($q2, $m['MAT-006'], '80');
            $this->quotations->send($q2, $buyer);
            $this->quotations->registerProposal($q2, $s2, ['freight' => '80.00', 'delivery_days' => 5, 'valid_until' => now()->addDays(20)], [$pipe->id => '23.70'], $buyer);

            // Cotação 3: em elaboração
            $q3 = $this->quotations->create($aurora, ['description' => 'Concreto e brita para as vigas de cobertura', 'quotation_date' => now()], $buyer);
            $this->quotations->addItem($q3, $m['MAT-003'], '12');

            // Orçamento da obra Aurora: v1 aprovada e revisada para v2, que também é aprovada (RN-047)
            $budget = $this->budgets->create($aurora, ['description' => 'Orçamento de execução – estrutura e alvenaria', 'bdi_percent' => '22.50'], $buyer);
            $structure = $this->budgets->addStage($budget, 'Estrutura');
            $walls = $this->budgets->addStage($budget, 'Alvenaria');
            $this->budgets->addItem($budget, ['budget_stage_id' => $structure->id, 'cost_type' => 'material', 'itemable_type' => 'material', 'itemable_id' => $m['MAT-005']->id, 'description' => 'Vergalhão CA-50 10 mm', 'unit_id' => $unit('pç'), 'quantity' => '60', 'unit_cost' => '50.00']);
            $this->budgets->addItem($budget, ['budget_stage_id' => $structure->id, 'cost_type' => 'equipment', 'description' => 'Locação de betoneira', 'unit_id' => $unit('mês'), 'quantity' => '4', 'unit_cost' => '450.00']);
            $this->budgets->addItem($budget, ['budget_stage_id' => $walls->id, 'cost_type' => 'material', 'itemable_type' => 'material', 'itemable_id' => $m['MAT-004']->id, 'description' => 'Bloco cerâmico 9x19x29 cm', 'unit_id' => $unit('un'), 'quantity' => '9500', 'unit_cost' => '1.30']);
            $this->budgets->addItem($budget, ['budget_stage_id' => $walls->id, 'cost_type' => 'material', 'itemable_type' => 'material', 'itemable_id' => $m['MAT-001']->id, 'description' => 'Cimento CP II-E 32', 'unit_id' => $unit('sc'), 'quantity' => '120', 'unit_cost' => '38.90']);
            $this->budgets->addItem($budget, ['budget_stage_id' => $walls->id, 'cost_type' => 'labor', 'itemable_type' => 'service', 'itemable_id' => $masonry->id, 'description' => 'Assentamento de alvenaria', 'unit_id' => $unit('m²'), 'quantity' => '760', 'unit_cost' => '32.00']);
            $this->budgets->approve($budget, $manager);
            $v2 = $this->budgets->revise($budget, $buyer);
            $this->budgets->update($v2, ['description' => $v2->description, 'bdi_percent' => '24.00'], $buyer);
            $this->budgets->approve($v2, $manager);

            // Despesas realizadas (RN-046)
            $bricks = $v2->items()->where('description', 'like', 'Bloco%')->first();
            $this->expenses->create($aurora, ['cost_type' => 'material', 'description' => 'Blocos cerâmicos – 1ª entrega', 'amount' => '6450.00', 'expense_date' => now()->subDays(6), 'document_number' => 'NF 18.204', 'supplier_id' => $chosen->supplier_id, 'budget_item_id' => $bricks?->id], $buyer);
            $this->expenses->create($aurora, ['cost_type' => 'equipment', 'description' => 'Locação de betoneira – mês 1', 'amount' => '480.00', 'expense_date' => now()->subDays(25)], $buyer);
            $this->expenses->create($aurora, ['cost_type' => 'labor', 'description' => 'Medição 1 – alvenaria (210 m²)', 'amount' => '6930.00', 'expense_date' => now()->subDays(2)], $buyer);
        });

        $this->command?->info('Catálogo, fornecedores, cotações e orçamento de demonstração criados.');
    }

    /** CNPJ válido a partir dos 12 primeiros dígitos (só para os dados de demonstração). */
    private static function cnpj(string $base): string
    {
        foreach ([[5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2], [6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2]] as $weights) {
            $sum = 0;
            foreach ($weights as $i => $w) {
                $sum += (int) $base[$i] * $w;
            }
            $rest = $sum % 11;
            $base .= $rest < 2 ? '0' : (string) (11 - $rest);
        }

        return $base;
    }

    private function within(Organization $organization, User $user, callable $callback): void
    {
        $this->current->set($organization, $user);
        Auth::setUser($user);
        try {
            $callback();
        } finally {
            Auth::forgetUser();
            $this->current->clear();
        }
    }
}
