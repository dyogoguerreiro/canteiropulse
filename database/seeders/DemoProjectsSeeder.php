<?php

namespace Database\Seeders;

use App\Enums\ActivityStatus;
use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Enums\PersonType;
use App\Enums\ProjectStatus;
use App\Models\Organization;
use App\Models\Project;
use App\Models\User;
use App\Services\Activities\ActivityService;
use App\Services\Issues\IssueService;
use App\Services\Organizations\CurrentOrganization;
use App\Services\Organizations\OrganizationRegistrar;
use App\Services\Projects\ProjectService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;

/**
 * Obras, atividades e pendências de demonstração (Fase 3), criadas pelos mesmos serviços das telas,
 * para que o histórico e a auditoria fiquem coerentes. Cria também uma segunda empresa, usada para
 * mostrar o isolamento entre organizações (CA-005, CA-006).
 */
class DemoProjectsSeeder extends Seeder
{
    public function __construct(
        private readonly CurrentOrganization $current,
        private readonly ProjectService $projects,
        private readonly ActivityService $activities,
        private readonly IssueService $issues,
    ) {}

    public function run(OrganizationRegistrar $registrar): void
    {
        $horizonte = Organization::where('name', 'Construtora Horizonte Ltda')->firstOrFail();
        if (Project::withoutGlobalScopes()->where('organization_id', $horizonte->id)->exists()) {
            return; // já semeado
        }

        $people = User::whereIn('email', array_column(DemoOrganizationSeeder::USERS, 2))->get()->keyBy('email');
        $manager = $people['gerente@demo.canteiropulse.test'];
        $tech = $people['tecnico@demo.canteiropulse.test'];
        $worker = $people['colaborador@demo.canteiropulse.test'];

        $this->within($horizonte, $manager, function () use ($manager, $tech, $worker) {
            $today = now()->startOfDay();

            // 1) Obra em andamento, com atrasos e pendências
            $aurora = $this->projects->create([
                'code' => 'OB-2026-001', 'name' => 'Residencial Aurora', 'client_name' => 'Marina Albuquerque',
                'address' => 'Rua das Acácias, 250', 'city' => 'Fortaleza', 'state' => 'CE',
                'technical_manager_id' => $tech->id, 'start_date' => $today->copy()->subMonths(4),
                'expected_end_date' => $today->copy()->addMonths(8), 'estimated_value' => '1850000.00',
                'status' => ProjectStatus::InProgress->value,
                'description' => "Edifício residencial com 4 pavimentos e 16 apartamentos.\nEstrutura em concreto armado.",
            ]);
            $this->projects->addMember($aurora, $worker->id, 'Mestre de obras');

            $steps = [
                ['Fundação', 'Estrutura', -110, -70, '100', ActivityStatus::Completed],
                ['Estrutura do 1º pavimento', 'Estrutura', -70, -30, '100', ActivityStatus::Completed],
                ['Alvenaria do térreo', 'Vedação', -35, -5, '70', ActivityStatus::InProgress],     // atrasada
                ['Instalações hidráulicas', 'Instalações', -20, -2, '35', ActivityStatus::InProgress], // atrasada
                ['Estrutura do 2º pavimento', 'Estrutura', -10, 25, '20', ActivityStatus::InProgress],
                ['Cobertura', 'Cobertura', 30, 60, '0', ActivityStatus::NotStarted],
            ];
            foreach ($steps as $i => [$name, $stage, $start, $due, $progress, $status]) {
                $activity = $this->activities->create($aurora, [
                    'name' => $name, 'stage' => $stage, 'responsible_id' => $i === 2 ? $worker->id : $tech->id,
                    'start_date' => $today->copy()->addDays($start), 'due_date' => $today->copy()->addDays($due),
                    'progress' => '0', 'status' => ActivityStatus::NotStarted->value,
                ], $manager);
                if ($progress !== '0') {
                    $this->activities->registerProgress($activity, ['progress' => $progress, 'status' => $status->value, 'comment' => 'Medição semanal da equipe.'], $tech);
                }
            }

            $leak = $this->issues->create($aurora, [
                'title' => 'Infiltração na laje do 1º pavimento', 'description' => 'Manchas de umidade após a chuva de ontem, perto do poço do elevador.',
                'location' => '1º pavimento, hall', 'category' => 'Impermeabilização', 'priority' => IssuePriority::High->value,
                'responsible_id' => $tech->id, 'due_date' => $today->copy()->addDays(3),
            ], $worker);
            $this->issues->changeStatus($leak, IssueStatus::InProgress, $tech, 'Equipe de impermeabilização acionada.');

            $this->issues->create($aurora, [
                'title' => 'Falta de bloco cerâmico', 'description' => 'Estoque para apenas dois dias de alvenaria.',
                'location' => 'Almoxarifado', 'category' => 'Suprimentos', 'priority' => IssuePriority::Critical->value,
                'responsible_id' => $manager->id, 'due_date' => $today->copy()->subDay(),
            ], $worker);

            $crack = $this->issues->create($aurora, [
                'title' => 'Trinca no muro de divisa', 'description' => 'Trinca vertical de 1,2 m no muro leste.',
                'location' => 'Muro leste', 'category' => 'Estrutura', 'priority' => IssuePriority::Low->value, 'responsible_id' => $tech->id,
            ], $tech);
            $this->issues->changeStatus($crack, IssueStatus::Resolved, $tech, null, 'Trinca tratada com tela e argamassa polimérica.');

            // 2) Obra em planejamento
            $vale = $this->projects->create([
                'code' => 'OB-2026-002', 'name' => 'Clínica Vale Verde', 'client_name' => 'Vale Verde Saúde Ltda',
                'address' => 'Av. Washington Soares, 3100', 'city' => 'Fortaleza', 'state' => 'CE',
                'technical_manager_id' => $tech->id, 'start_date' => $today->copy()->addMonth(),
                'expected_end_date' => $today->copy()->addMonths(10), 'estimated_value' => '920000.00',
                'status' => ProjectStatus::Planning->value,
            ]);
            $this->activities->create($vale, [
                'name' => 'Terraplenagem', 'stage' => 'Serviços preliminares', 'responsible_id' => $tech->id,
                'start_date' => $today->copy()->addMonth(), 'due_date' => $today->copy()->addMonth()->addDays(15),
                'progress' => '0', 'status' => ActivityStatus::NotStarted->value,
            ], $manager);

            // 3) Reforma concluída (pode ser arquivada)
            $reforma = $this->projects->create([
                'code' => 'OB-2025-014', 'name' => 'Reforma Loja Centro', 'client_name' => 'Comercial Sol Nascente',
                'address' => 'Rua Major Facundo, 480', 'city' => 'Fortaleza', 'state' => 'CE',
                'technical_manager_id' => $tech->id, 'start_date' => $today->copy()->subMonths(7),
                'expected_end_date' => $today->copy()->subMonths(2), 'estimated_value' => '185000.00',
                'status' => ProjectStatus::Completed->value,
            ]);
            $pintura = $this->activities->create($reforma, [
                'name' => 'Pintura geral', 'stage' => 'Acabamento', 'responsible_id' => $tech->id,
                'start_date' => $today->copy()->subMonths(3), 'due_date' => $today->copy()->subMonths(2),
                'progress' => '0', 'status' => ActivityStatus::NotStarted->value,
            ], $manager);
            $this->activities->registerProgress($pintura, ['progress' => '100', 'status' => ActivityStatus::Completed->value, 'comment' => 'Serviço entregue ao cliente.'], $tech);

            // 4) Obra paralisada
            $this->projects->create([
                'code' => 'OB-2026-003', 'name' => 'Galpão Logístico Maracanaú', 'client_name' => 'TransNordeste',
                'address' => 'Rod. CE-060, km 12', 'city' => 'Maracanaú', 'state' => 'CE',
                'start_date' => $today->copy()->subMonths(2), 'expected_end_date' => $today->copy()->addMonths(6),
                'estimated_value' => '2400000.00', 'status' => ProjectStatus::Paused->value,
            ]);
        });

        // Segunda empresa: os dados dela nunca aparecem para a Horizonte (e vice-versa)
        $otherAdmin = User::firstOrCreate(
            ['email' => 'admin@outra.canteiropulse.test'],
            ['name' => 'Fernanda Rocha', 'password' => config('app.demo_user_password')],
        )->forceFill(['email_verified_at' => now()]);
        $otherAdmin->save();

        $other = Organization::where('name', 'Engenharia Litoral ME')->first()
            ?? $registrar->register($otherAdmin, ['name' => 'Engenharia Litoral ME', 'person_type' => PersonType::PJ->value]);

        $this->within($other, $otherAdmin, function () {
            $this->projects->create([
                'code' => 'OB-2026-001', 'name' => 'Pousada Beira-Mar', 'address' => 'Av. Beira-Mar, 900',
                'city' => 'Aquiraz', 'state' => 'CE', 'start_date' => now()->subMonth(),
                'expected_end_date' => now()->addMonths(5), 'estimated_value' => '640000.00',
                'status' => ProjectStatus::InProgress->value,
            ]);
        });

        $this->command?->info('Obras de demonstração criadas. Segunda empresa: admin@outra.canteiropulse.test');
    }

    /** Executa como se o usuário estivesse logado na empresa (a auditoria registra quem fez). */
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
