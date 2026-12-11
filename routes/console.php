<?php

use Illuminate\Foundation\Inspiring;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// RF-144: avisa os responsáveis pelas atividades que entraram em atraso (agendado todo dia às 7h).
// Em produção, o cron do servidor chama "php artisan schedule:run" a cada minuto.
Artisan::command('canteiropulse:notify-overdue', function (Notifier $notifier) {
    $this->info(__('notifications.overdue_sent', ['count' => $notifier->overdueActivities()]));
})->purpose('Notifica atividades que entraram em atraso');

Schedule::command('canteiropulse:notify-overdue')->dailyAt('07:00');

// Etapa 8: alertas das obras (atividade que não começou, dia sem diário de obra, atraso sobre a linha de base)
Artisan::command('canteiropulse:site-alerts', function (Notifier $notifier) {
    $this->info(__('notifications.site_alerts_sent', ['count' => $notifier->siteAlerts()]));
})->purpose('Alertas diários das obras em andamento');

Schedule::command('canteiropulse:site-alerts')->dailyAt('07:05');

// Etapa 2b: importa a base SEINFRA/SINAPI gerada por scripts/exportar_base_referencia.py
Artisan::command('canteiropulse:reference-import {dir=storage/app/reference}', function (App\Services\Reference\ReferenceImporter $importer) {
    $dir = $this->argument('dir');
    $result = $importer->import(is_dir($dir) ? $dir : base_path($dir));
    $this->info("Base de referência: {$result['compositions']} composições e {$result['items']} itens.");
})->purpose('Importa a base de referência SEINFRA/SINAPI (CSV)');
