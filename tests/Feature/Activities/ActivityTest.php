<?php

use App\Enums\ActivityStatus;
use App\Enums\OrganizationRole;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Atividades e serviços (RF-037 a RF-047, CA-013 a CA-016)

function validActivity(array $overrides = []): array
{
    return [
        'name' => 'Alvenaria do térreo',
        'stage' => 'Vedação',
        'start_date' => '2026-03-01',
        'due_date' => '2026-03-30',
        'progress' => '0',
        'status' => ActivityStatus::NotStarted->value,
        ...$overrides,
    ];
}

test('CA-013 atividade válida fica vinculada à obra (RN-012)', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::TechnicalLead);
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('activities.store', $project), validActivity(['responsible_id' => $user->id]))
        ->assertRedirect();

    $activity = Activity::withoutGlobalScopes()->sole();
    expect($activity->project_id)->toBe($project->id)
        ->and($activity->organization_id)->toBe($organization->id)
        ->and($activity->responsible_id)->toBe($user->id);
});

test('CA-014 percentual abaixo de 0 ou acima de 100 é rejeitado (RN-013)', function (string $value) {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('activities.store', $project), validActivity(['progress' => $value]))
        ->assertSessionHasErrors('progress');

    expect(Activity::withoutGlobalScopes()->count())->toBe(0);
})->with(['-1', '100.01', '150', 'abc']);

test('CA-015 atividade marcada como concluída fica com 100% (RN-014)', function () {
    [$organization, $user] = organizationWithUser();
    $activity = Activity::factory()->create(['project_id' => projectFor($organization)->id, 'progress' => '40', 'status' => 'in_progress']);

    $this->actingAs($user)->post(route('activities.progress', $activity), ['progress' => '60', 'status' => 'completed'])
        ->assertSessionHasNoErrors();

    $activity->refresh();
    expect($activity->status)->toBe(ActivityStatus::Completed)
        ->and($activity->progress)->toBe('100.00');
});

test('CA-016 atividade com prazo vencido e não concluída aparece como atrasada na listagem', function () {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);
    Activity::factory()->late()->create(['project_id' => $project->id, 'name' => 'Serviço atrasado']);
    Activity::factory()->create(['project_id' => $project->id, 'name' => 'Serviço em dia']);
    Activity::factory()->create(['project_id' => $project->id, 'name' => 'Serviço vencido mas concluído', 'due_date' => now()->subDays(3), 'status' => 'completed', 'progress' => '100']);

    $this->actingAs($user)->get(route('activities.index', ['late' => 1]))
        ->assertOk()
        ->assertSee('Serviço atrasado')
        ->assertSee(__('activities.late'))
        ->assertDontSee('Serviço em dia')
        ->assertDontSee('Serviço vencido mas concluído');
});

test('RN-017 cada atualização de avanço fica no histórico com fotos (RF-041, RF-043)', function () {
    Storage::fake('local');
    [$organization, $user] = organizationWithUser();
    $activity = Activity::factory()->create(['project_id' => projectFor($organization)->id]);

    $this->actingAs($user)->post(route('activities.progress', $activity), [
        'progress' => '35,5',
        'status' => 'not_started', // informou avanço: passa a "em andamento"
        'comment' => 'Primeira parede levantada.',
        'photos' => [UploadedFile::fake()->image('parede.jpg', 400, 300)],
    ])->assertSessionHasNoErrors();

    $update = ActivityUpdate::withoutGlobalScopes()->sole();
    expect($update->progress_before)->toBe('0.00')
        ->and($update->progress_after)->toBe('35.50')
        ->and($update->status_after)->toBe(ActivityStatus::InProgress)
        ->and($update->user_id)->toBe($user->id)
        ->and($update->attachments()->withoutGlobalScopes()->count())->toBe(1);

    $this->actingAs($user)->get(route('activities.show', $activity))->assertSee('Primeira parede levantada.');
});

test('RF-041 colaborador atualiza o avanço só das atividades atribuídas a ele', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Collaborator);
    $project = projectFor($organization);
    addToTeam($project, $user);
    $mine = Activity::factory()->create(['project_id' => $project->id, 'responsible_id' => $user->id]);
    $other = Activity::factory()->create(['project_id' => $project->id]);

    $this->actingAs($user)->post(route('activities.progress', $mine), ['progress' => '20', 'status' => 'in_progress'])->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('activities.progress', $other), ['progress' => '20', 'status' => 'in_progress'])->assertForbidden();
    $this->actingAs($user)->get(route('activities.edit', $mine))->assertForbidden();
    $this->actingAs($user)->get(route('activities.index'))->assertSee($mine->name);
});

test('RN-015 responsável sem vínculo ativo com a empresa é recusado', function () {
    [$organization, $user] = organizationWithUser();
    [, $stranger] = organizationWithUser();

    $this->actingAs($user)->post(route('activities.store', projectFor($organization)), validActivity(['responsible_id' => $stranger->id]))
        ->assertSessionHasErrors('responsible_id');
});
