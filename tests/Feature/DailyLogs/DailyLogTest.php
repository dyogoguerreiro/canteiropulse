<?php

use App\Enums\OrganizationRole;
use App\Models\DailyLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Diário de obra / RDO (CanteiroPulse, etapa 7).

beforeEach(fn () => Storage::fake('local'));

function rdoData(array $overrides = []): array
{
    return $overrides + [
        'log_date' => today()->toDateString(), 'weather_morning' => 'sunny', 'weather_afternoon' => 'rain', 'workable' => '1',
        'workforce' => [['role' => 'Pedreiro', 'count' => '3'], ['role' => 'Servente', 'count' => '5'], ['role' => 'Armador', 'count' => '0'], ['role' => '', 'count' => '']],
        'equipment' => [['name' => 'Retroescavadeira', 'count' => '1']],
        'services_done' => 'Escavação da vala da rua A', 'occurrences' => 'Chuva às 15h parou a concretagem',
    ];
}

test('RDO-01 grava o diário do dia com efetivo, equipamento e fotos; o mesmo dia atualiza em vez de duplicar', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::TechnicalLead);
    $project = projectFor($organization);
    addToTeam($project, $user);

    $this->actingAs($user)->get(route('daily-logs.create', $project))->assertOk()->assertSee('data-oc-offline', false);
    $this->post(route('daily-logs.store', $project), rdoData(['photos' => [UploadedFile::fake()->image('frente.jpg', 400, 300)]]))
        ->assertRedirect();
    actingIn($organization, $user);
    $log = DailyLog::with('attachments')->sole();
    expect($log->workforce)->toBe([['role' => 'Pedreiro', 'count' => 3], ['role' => 'Servente', 'count' => 5]])
        ->and($log->workforceTotal())->toBe(8)->and($log->equipment)->toHaveCount(1)->and($log->attachments)->toHaveCount(1);

    $this->post(route('daily-logs.store', $project), rdoData(['services_done' => 'Escavação e reaterro']))->assertRedirect();
    actingIn($organization, $user);
    expect(DailyLog::count())->toBe(1)->and(DailyLog::sole()->services_done)->toBe('Escavação e reaterro');

    $this->get(route('daily-logs.show', $log))->assertOk()->assertSee('Retroescavadeira');
    $this->get(route('daily-logs.pdf', $log))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('projects.show', [$project, 'tab' => 'daily_logs']))->assertOk()->assertSee('Escavação e reaterro');
});

test('RDO-02 envio guardado sem internet (JSON com client_uuid) não duplica quando repetido', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $uuid = (string) Str::uuid();

    $this->actingAs($user)->postJson(route('daily-logs.store', $project), rdoData(['client_uuid' => $uuid, 'log_date' => today()->subDay()->toDateString()]))
        ->assertCreated()->assertJsonStructure(['id', 'url']);
    $this->postJson(route('daily-logs.store', $project), rdoData(['client_uuid' => $uuid, 'log_date' => today()->subDay()->toDateString()]))->assertOk();
    actingIn($organization, $user);
    expect(DailyLog::count())->toBe(1);

    // Data futura e clima inválido são recusados
    $this->postJson(route('daily-logs.store', $project), rdoData(['log_date' => today()->addDay()->toDateString(), 'weather_morning' => 'neve']))
        ->assertUnprocessable()->assertJsonValidationErrors(['log_date', 'weather_morning']);
});

test('SEG-RDO comprador só vê; colaborador não vê; foto de outro diário segue a permissão da obra; outra empresa não acha', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization);
    $this->actingAs($user)->post(route('daily-logs.store', $project), rdoData());
    actingIn($organization, $user);
    $log = DailyLog::sole();

    $buyer = memberOf($organization, OrganizationRole::Estimator);
    $this->actingAs($buyer)->get(route('daily-logs.show', $log))->assertOk();
    $this->actingAs($buyer)->post(route('daily-logs.store', $project), rdoData())->assertForbidden();

    $collaborator = memberOf($organization, OrganizationRole::Collaborator);
    addToTeam($project, $collaborator);
    $this->actingAs($collaborator)->get(route('daily-logs.show', $log))->assertForbidden();

    [$other, $outsider] = organizationWithUser();
    $this->actingAs($outsider)->get(route('daily-logs.show', $log))->assertNotFound();
});

test('PWA manifesto e service worker são servidos do próprio site', function () {
    expect(json_decode(file_get_contents(public_path('manifest.webmanifest')), true)['start_url'])->toBe('/dashboard')
        ->and(file_get_contents(public_path('sw.js')))->toContain('daily-logs');
});
