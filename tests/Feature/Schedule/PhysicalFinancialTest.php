<?php

use App\Enums\OrganizationRole;
use App\Models\Activity;
use App\Models\ScheduleBaseline;
use App\Services\Schedule\PhysicalFinancial;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

// Linha de base, físico-financeiro e curva S (CanteiroPulse, etapa 5).

beforeEach(fn () => Storage::fake('local'));

test('FF-01 espalha o valor pelos dias, soma por mês e acumula; executado vem do avanço', function () {
    [$organization, $user, $project, $a, $b] = projectWithTwoActivities();
    $service = app(App\Services\Activities\ActivityService::class);
    $service->registerProgress($a, ['progress' => '100', 'status' => 'completed'], $user);
    $service->registerProgress($b, ['progress' => '50', 'status' => 'in_progress'], $user);

    $r = app(PhysicalFinancial::class)->forProject($project->fresh(), CarbonImmutable::parse('2027-03-01'));
    [$jan, $feb] = $r['rows'];
    expect($r['rows'])->toHaveCount(2)
        ->and($jan['planned']['month'])->toBe('4100.00')->and($feb['planned']['month'])->toBe('1000.00')
        ->and($feb['planned']['acc'])->toBe('5100.00')->and($feb['planned']['pct'])->toBe(100.0)
        ->and($jan['done']['acc'])->toBe('4100.00')->and($jan['done']['pct'])->toBe(80.39)
        ->and($jan['baseline'])->toBeNull();

    $curve = app(PhysicalFinancial::class)->curve($r);
    expect($curve['series']['planned'])->toHaveCount(2);
});

test('BAS-01 linha de base guarda as datas; atraso depois dela aparece no Gantt e vira a referência da curva', function () {
    [$organization, $user, $project, $a, $b] = projectWithTwoActivities();
    $this->actingAs($user)->post(route('schedule.baselines.store', $project), ['name' => 'Contrato'])->assertSessionHas('success');
    actingIn($organization, $user);
    $baseline = ScheduleBaseline::sole();
    expect($baseline->number)->toBe(1)->and($baseline->total_value)->toBe('5100.00')
        ->and($baseline->byActivity()[$b->id]['due'])->toBe('2027-02-10');

    // B atrasa 5 dias
    $b->forceFill(['due_date' => '2027-02-15'])->save();
    $this->get(route('projects.show', [$project, 'tab' => 'schedule']))->assertOk()
        ->assertSee(__('schedule.slip', ['count' => 5]))->assertSee('oc-gantt__base', false);
    $this->get(route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'curve']))->assertOk()
        ->assertSee('oc-curve__line--baseline', false)->assertSee(__('schedule.curve.table_title'));

    actingIn($organization, $user);
    $r = app(PhysicalFinancial::class)->forProject($project->fresh());
    expect($r['reference'])->toBe('5100.00')->and($r['rows'][0]['baseline']['month'])->toBe('4100.00');
});

test('SEG-BAS comprador não grava linha de base', function () {
    [$organization, $user, $project] = projectWithTwoActivities();
    $buyer = memberOf($organization, OrganizationRole::Estimator);
    $this->actingAs($buyer)->post(route('schedule.baselines.store', $project), ['name' => 'x'])->assertForbidden();
    expect(ScheduleBaseline::withoutGlobalScopes()->count())->toBe(0);
});
