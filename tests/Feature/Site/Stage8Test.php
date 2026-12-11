<?php

use App\Enums\OrganizationRole;
use App\Models\DailyLog;
use App\Services\Notifications\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

// Etapa 8: página de apresentação, relatório ao cliente e alertas diários das obras.

beforeEach(fn () => Storage::fake('local'));

test('SITE-01 visitante vê a apresentação; quem entrou vai ao painel', function () {
    $this->get('/')->assertOk()->assertSee(__('site.headline'))->assertSee(route('register'));
    [$organization, $user] = organizationWithUser();
    $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
});

test('REL-CLI-01 relatório ao cliente em PDF; colaborador sem relatórios não baixa', function () {
    [$organization, $user, $project, $a, $b] = projectWithTwoActivities();
    app(App\Services\Activities\ActivityService::class)->registerProgress($a, ['progress' => '100', 'status' => 'completed'], $user);

    actingIn($organization, $user);
    $data = app(App\Services\Reports\ClientReport::class)->forProject($project->fresh(), CarbonImmutable::parse('2027-02-15'));
    // 3.100 de 5.100 executados = 60,8 %
    expect($data['progress'])->toBe(60.8)->and($data['total_value'])->toBe('5100.00')->and($data['stages'])->toHaveCount(1);

    $this->actingAs($user)->get(route('projects.client-report', $project))->assertOk()->assertHeader('content-type', 'application/pdf');

    $collaborator = memberOf($organization, OrganizationRole::Collaborator);
    addToTeam($project, $collaborator);
    $this->actingAs($collaborator)->get(route('projects.client-report', $project))->assertForbidden();
});

test('ALR-01 alertas: atividade que não começou, dia sem diário e atraso sobre a linha de base (segunda-feira)', function () {
    [$organization, $user, $project, $a, $b] = projectWithTwoActivities();
    $tech = memberOf($organization, OrganizationRole::TechnicalLead);
    $project->forceFill(['status' => 'in_progress', 'technical_manager_id' => $tech->id])->save();
    actingIn($organization, $user);
    app(App\Services\Schedule\BaselineService::class)->create($project, 'Contrato', $user);
    $b->forceFill(['due_date' => '2027-02-20'])->save();                 // atrasa sobre a linha de base
    // A obra usa o diário (tem um de 3 dias antes), mas não o de ontem
    $log = new DailyLog(['log_date' => '2027-01-01', 'weather_morning' => 'sunny', 'weather_afternoon' => 'sunny', 'services_done' => 'x']);
    $log->project()->associate($project);
    $log->forceFill(['organization_id' => $organization->id, 'created_by' => $user->id])->save();

    // Segunda, 04/01/2027: A começou em 01/01 (não é ontem); B começa em 22/01. Ontem = domingo, sem cobrança de diário
    expect(app(Notifier::class)->siteAlerts(CarbonImmutable::parse('2027-01-04')))->toBe(1);   // só o atraso da linha de base

    // Terça, 23/01/2027... (sábado) → usa 2027-01-23: ontem 22/01 (sexta) B devia ter começado; sem diário na sexta
    $sent = app(Notifier::class)->siteAlerts(CarbonImmutable::parse('2027-01-23'));
    expect($sent)->toBe(2)
        ->and($tech->notifications()->count())->toBe(3);
});
