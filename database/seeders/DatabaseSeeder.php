<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Dados de demonstração: só para desenvolvimento e apresentação, nunca em produção (TCC 4.7). */
    public function run(): void
    {
        if (app()->isProduction() && ! config('app.demo')) {
            $this->command?->warn('Produção sem APP_DEMO: dados de demonstração não foram criados.');

            return;
        }

        $this->call([DemoOrganizationSeeder::class, DemoProjectsSeeder::class, DemoPurchasingSeeder::class]);
    }
}
