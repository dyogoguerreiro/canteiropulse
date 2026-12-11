<?php

use App\Enums\OrganizationRole;
use App\Models\Activity;
use App\Models\Measurement;
use App\Services\Schedule\PhysicalFinancial;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

// Medições (CanteiroPulse, etapa 6): abrir, editar o % acumulado, aprovar, travar e PDF.

beforeEach(fn () => Storage::fake('local'));

test('MED-01 abre com o avanço atual, recalcula o valor, aprova e leva o avanço para as atividades', function () {
    [$organization, $user, $project, $a, $b] = projectWithTwoActivities();
    $service = app(App\Services\Activities\ActivityService::class);
    $service->registerProgress($a, ['progress' => '100', 'status' => 'completed'], $user);
    $service->registerProgress($b, ['progress' => '50', 'status' => 'in_progress'], $user);

    $this->actingAs($user)->post(route('measurements.store', $project), ['period_start' => '2027-01-01', 'period_end' => '2027-02-10'])->assertRedirect();
    actingIn($organization, $user);
    $m = Measurement::with('items')->sole();
    $items = $m->items->keyBy('activity_id');
    expect($m->number)->toBe(1)->and($m->total)->toBe('4100.00')->and($items[$b->id]->accumulated_percent)->toBe('50.00');

    // B medida em 60 %: 2.000 × 60 % = 1.200
    $this->put(route('measurements.update', $m), ['period_end' => '2027-02-10', 'percents' => [$items[$b->id]->id => '60,00'], 'approve' => 1])
        ->assertSessionHas('success');
    actingIn($organization, $user);
    $m->refresh();
    expect($m->status)->toBe('approved')->and($m->total)->toBe('4300.00')->and($b->fresh()->progress)->toBe('60.00')
        ->and($b->updates()->first()->comment)->toBe(__('measurements.progress_comment', ['number' => 1]));

    // Aprovada não muda; nova medição parte do acumulado anterior e não pode sobrepor o período
    $this->put(route('measurements.update', $m), ['period_end' => '2027-02-10', 'percents' => []])->assertForbidden();
    $this->post(route('measurements.store', $project), ['period_start' => '2027-02-01', 'period_end' => '2027-02-28'])->assertSessionHas('error');
    $this->post(route('measurements.store', $project), ['period_start' => '2027-02-11', 'period_end' => '2027-02-28'])->assertRedirect();
    actingIn($organization, $user);
    $second = Measurement::where('number', 2)->with('items')->sole();
    expect($second->items->firstWhere('activity_id', $b->id)->previous_percent)->toBe('60.00')->and($second->total)->toBe('0.00');

    // % abaixo do anterior é recusado
    $this->put(route('measurements.update', $second), ['period_end' => '2027-02-28', 'percents' => [$second->items->firstWhere('activity_id', $b->id)->id => '10']])
        ->assertSessionHas('error');

    $this->get(route('measurements.pdf', $m))->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->get(route('projects.show', [$project, 'tab' => 'measurements']))->assertOk()->assertSee(__('measurements.number', ['number' => 2]));

    // A curva S passa a mostrar o medido no mês do fim do período
    actingIn($organization, $user);
    $r = app(PhysicalFinancial::class)->forProject($project->fresh(), CarbonImmutable::parse('2027-03-01'));
    expect($r['rows'][1]['measured']['acc'])->toBe('4300.00');
});

test('SEG-MED comprador só vê, colaborador não vê e outra empresa não acha', function () {
    [$organization, $user, $project] = projectWithTwoActivities();
    $this->actingAs($user)->post(route('measurements.store', $project), ['period_start' => '2027-01-01', 'period_end' => '2027-01-31']);
    actingIn($organization, $user);
    $m = Measurement::sole();

    $buyer = memberOf($organization, OrganizationRole::Estimator);
    $this->actingAs($buyer)->get(route('measurements.show', $m))->assertOk();
    $this->actingAs($buyer)->put(route('measurements.update', $m), ['period_end' => '2027-01-31'])->assertForbidden();

    $collaborator = memberOf($organization, OrganizationRole::Collaborator);
    addToTeam($project, $collaborator);
    $this->actingAs($collaborator)->get(route('measurements.show', $m))->assertForbidden();

    [$other, $outsider] = organizationWithUser();
    $this->actingAs($outsider)->get(route('measurements.show', $m))->assertNotFound();
});
