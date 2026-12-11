<?php

namespace Database\Seeders;

use App\Enums\OrganizationRole;
use App\Enums\PersonType;
use App\Models\Organization;
use App\Models\User;
use App\Services\Organizations\OrganizationRegistrar;
use Illuminate\Database\Seeder;

/**
 * Empresa de demonstração com um usuário para cada papel (Quadro 2 do TCC).
 * A senha vem de DEMO_USER_PASSWORD no .env; o valor abaixo é só o padrão local.
 * As fases seguintes acrescentam obras, atividades, pendências, fornecedores, cotações e orçamentos.
 */
class DemoOrganizationSeeder extends Seeder
{
    public const USERS = [
        ['admin', 'Ana Ribeiro', 'admin@demo.canteiropulse.test'],
        ['manager', 'Bruno Carvalho', 'gerente@demo.canteiropulse.test'],
        ['technical_lead', 'Carla Mendes', 'tecnico@demo.canteiropulse.test'],
        ['estimator', 'Diego Souza', 'orcamento@demo.canteiropulse.test'],
        ['collaborator', 'Eduardo Lima', 'colaborador@demo.canteiropulse.test'],
    ];

    public function run(OrganizationRegistrar $registrar): void
    {
        $password = config('app.demo_user_password');

        $users = collect(self::USERS)->mapWithKeys(fn ($u) => [$u[0] => User::firstOrCreate(
            ['email' => $u[2]],
            ['name' => $u[1], 'password' => $password, 'locale' => null],
        )->forceFill(['email_verified_at' => now()])]);
        $users->each->save();

        $organization = Organization::where('name', 'Construtora Horizonte Ltda')->first()
            ?? $registrar->register($users['admin'], [
                'name' => 'Construtora Horizonte Ltda',
                'person_type' => PersonType::PJ->value,
                'document' => '12.345.678/0001-90',
                'email' => 'contato@horizonte.canteiropulse.test',
                'phone' => '(85) 3333-4444',
                'address' => 'Av. Santos Dumont, 1500 - Fortaleza/CE',
            ]);

        foreach ($users->except('admin') as $role => $user) {
            $registrar->attachUser($organization, $user, OrganizationRole::from($role));
        }
    }
}
