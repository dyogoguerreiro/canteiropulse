<?php

use App\Support\RowLevelSecurity;
use Illuminate\Support\Facades\DB;

// P1 — preparação para publicar (Render + Supabase)

test('PUB-01 rota do agendador some sem token configurado', function () {
    config(['services.cron.token' => '']);

    $this->post('/cron/daily', [], ['X-Cron-Token' => ''])->assertNotFound();
});

test('PUB-02 rota do agendador recusa token errado e roda os alertas com o certo', function () {
    config(['services.cron.token' => 'segredo-de-teste']);

    $this->post('/cron/daily', [], ['X-Cron-Token' => 'errado'])->assertNotFound();
    $this->post('/cron/daily', [], ['X-Cron-Token' => 'segredo-de-teste'])
        ->assertOk()
        ->assertJsonStructure(['ran' => ['canteiropulse:notify-overdue', 'canteiropulse:site-alerts']]);
});

test('PUB-03 toda tabela do schema public tem RLS ligada (API REST do Supabase não lê nada)', function () {
    RowLevelSecurity::enableAll();

    $semRls = DB::table('pg_tables')->where('schemaname', 'public')->where('rowsecurity', false)->pluck('tablename');

    expect($semRls)->toBeEmpty();
});

test('PUB-04 faixa DEMONSTRAÇÃO só aparece com APP_DEMO ligado', function () {
    config(['app.demo' => false]);
    $this->get('/login')->assertDontSee(__('app.demo_banner'));

    config(['app.demo' => true]);
    $this->get('/login')->assertSee(__('app.demo_banner'));
});
