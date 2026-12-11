<?php

use App\Enums\OrganizationRole;
use App\Models\Activity;
use Illuminate\Support\Facades\Storage;

// Cronograma (CanteiroPulse, etapa 4): montar pelo orçamento, predecessoras, recálculo e Gantt.

beforeEach(fn () => Storage::fake('local'));

test('CRO-01 monta o cronograma pelo orçamento: valor do serviço, duração pelas horas de mão de obra e sequência', function () {
    [$organization, $user, $project] = projectWithBudget();

    $this->post(route('schedule.build', $project), ['start_date' => '2027-01-04', 'crew_size' => 1, 'hours_per_day' => 8])
        ->assertRedirect(route('projects.show', [$project, 'tab' => 'schedule']));

    $a = Activity::with('predecessors')->orderBy('position')->get()->keyBy('wbs');
    expect($a)->toHaveCount(3)
        // 1.1: 2 m² × 2,5 h = 5 h ÷ (1 × 8) = 1 dia; valor = total do serviço com BDI
        ->and($a['1.1']->duration_days)->toBe(1)->and($a['1.1']->labor_hours)->toBe('5.00')->and($a['1.1']->planned_value)->toBe('250.00')
        ->and($a['1.1']->start_date->toDateString())->toBe('2027-01-04')->and($a['1.1']->due_date->toDateString())->toBe('2027-01-04')
        // 2.1: 100 m² × 0,1 h = 10 h → 2 dias, começa depois da primeira da etapa anterior
        ->and($a['2.1']->duration_days)->toBe(2)->and($a['2.1']->predecessors->pluck('wbs')->all())->toBe(['1.1'])
        ->and($a['2.1']->start_date->toDateString())->toBe('2027-01-05')
        // 2.2: transporte sem horas → duração padrão, depois da 2.1
        ->and($a['2.2']->duration_days)->toBe(5)->and($a['2.2']->start_date->toDateString())->toBe('2027-01-07')
        ->and($a['2.2']->due_date->toDateString())->toBe('2027-01-11')
        ->and($a['1.1']->stage)->not->toBeNull();

    // Não monta duas vezes
    $this->post(route('schedule.build', $project), ['start_date' => '2027-01-04', 'crew_size' => 1, 'hours_per_day' => 8])->assertSessionHas('error');
    expect(Activity::count())->toBe(3);

    $this->get(route('projects.show', [$project, 'tab' => 'schedule']))->assertOk()
        ->assertSee('oc-gantt__bar', false)->assertSee(__('schedule.after'));
});

test('CRO-02 predecessora na edição empurra as datas no recálculo e ciclo é recusado', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Manager);
    $project = projectFor($organization, ['start_date' => '2027-02-01', 'expected_end_date' => '2027-12-31']);
    actingIn($organization, $user);
    $this->actingAs($user);
    $base = ['status' => 'not_started', 'progress' => '0'];
    $this->post(route('activities.store', $project), $base + ['name' => 'Escavação', 'start_date' => '2027-02-01', 'duration_days' => 3])->assertSessionHasNoErrors()->assertSessionMissing('error')->assertRedirect();
    actingIn($organization, $user);
    $first = Activity::sole();
    expect($first->due_date->toDateString())->toBe('2027-02-03');

    $this->post(route('activities.store', $project), $base + ['name' => 'Base', 'start_date' => '2027-02-01', 'duration_days' => 2,
        'predecessors' => [$first->id], 'lag_days' => 1])->assertSessionHasNoErrors();
    actingIn($organization, $user);
    $second = Activity::where('name', 'Base')->sole();

    $this->post(route('schedule.recalculate', $project))->assertSessionHas('success');
    actingIn($organization, $user);
    // 03/02 + 1 dia + folga 1 = 05/02, 2 dias → 06/02
    expect($second->fresh()->start_date->toDateString())->toBe('2027-02-05')->and($second->fresh()->due_date->toDateString())->toBe('2027-02-06');

    // Escavação depois de Base criaria um ciclo
    $this->put(route('activities.update', $first), $base + ['name' => 'Escavação', 'start_date' => '2027-02-01', 'due_date' => '2027-02-03',
        'predecessors' => [$second->id]])->assertSessionHas('error');
    actingIn($organization, $user);
    expect($first->predecessors()->count())->toBe(0);
});

test('SEG-CRO técnico vê o cronograma; comprador e outra empresa não montam', function () {
    [$organization, $user, $project] = projectWithBudget();
    $buyer = memberOf($organization, OrganizationRole::Estimator);
    addToTeam($project, $buyer);
    $this->actingAs($buyer)->post(route('schedule.build', $project), ['start_date' => '2027-01-04', 'crew_size' => 1, 'hours_per_day' => 8])->assertForbidden();

    [$other, $outsider] = organizationWithUser();
    $this->actingAs($outsider)->post(route('schedule.recalculate', $project))->assertNotFound();
    expect(Activity::withoutGlobalScopes()->count())->toBe(0);
});
