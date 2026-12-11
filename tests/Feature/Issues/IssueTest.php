<?php

use App\Enums\IssuePriority;
use App\Enums\IssueStatus;
use App\Enums\OrganizationRole;
use App\Models\Issue;
use App\Models\IssueUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Pendências (RF-048 a RF-058, CA-017 a CA-020)

test('CA-017 / CA-018 pendência válida é gravada na obra com a prioridade escolhida e fotos', function () {
    Storage::fake('local');
    [$organization, $user] = organizationWithUser(OrganizationRole::TechnicalLead);
    $project = projectFor($organization);

    $this->actingAs($user)->post(route('issues.store', $project), [
        'title' => 'Vazamento no banheiro',
        'description' => 'Água escorrendo pela parede.',
        'priority' => IssuePriority::Critical->value,
        'responsible_id' => $user->id,
        'photos' => [UploadedFile::fake()->image('vazamento.png', 300, 200)],
    ])->assertRedirect();

    $issue = Issue::withoutGlobalScopes()->sole();
    expect($issue->project_id)->toBe($project->id)
        ->and($issue->priority)->toBe(IssuePriority::Critical)
        ->and($issue->status)->toBe(IssueStatus::Open)
        ->and($issue->created_by)->toBe($user->id)
        ->and($issue->attachments()->withoutGlobalScopes()->count())->toBe(1)
        ->and(IssueUpdate::withoutGlobalScopes()->where('issue_id', $issue->id)->count())->toBe(1);
});

test('CA-019 resolver exige a descrição da resolução (RN-021)', function () {
    [$organization, $user] = organizationWithUser();
    $issue = Issue::factory()->create(['project_id' => projectFor($organization)->id, 'created_by' => $user->id]);

    $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'resolved'])
        ->assertSessionHasErrors('resolution', null, 'status');
    expect($issue->fresh()->status)->toBe(IssueStatus::Open);

    $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'resolved', 'resolution' => 'Tubo trocado.'])
        ->assertSessionHasNoErrors();

    $issue->refresh();
    expect($issue->status)->toBe(IssueStatus::Resolved)
        ->and($issue->resolution)->toBe('Tubo trocado.')
        ->and($issue->resolved_by)->toBe($user->id)
        ->and($issue->resolved_at)->not->toBeNull();
});

test('CA-020 o histórico mostra quem mudou a situação e quando (RN-022)', function () {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);
    $this->actingAs($user)->post(route('issues.store', $project), ['title' => 'Piso solto', 'description' => 'Peças soltas na sala.', 'priority' => 'low']);
    $issue = Issue::withoutGlobalScopes()->sole();

    $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'in_progress', 'comment' => 'Equipe a caminho.']);
    $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'resolved', 'resolution' => 'Peças assentadas de novo.']);

    $history = IssueUpdate::withoutGlobalScopes()->where('issue_id', $issue->id)->orderBy('id')->get();
    expect($history)->toHaveCount(3)
        ->and($history->pluck('status_after')->map->value->all())->toBe(['open', 'in_progress', 'resolved'])
        ->and($history->pluck('user_id')->unique()->all())->toBe([$user->id]);

    $this->actingAs($user)->get(route('issues.show', $issue))
        ->assertSeeInOrder(['Peças assentadas de novo.', 'Equipe a caminho.', __('issues.history_opened')]);
});

test('RF-048 colaborador registra pendência só nas obras da equipe e não escolhe responsável', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Collaborator);
    $mine = projectFor($organization);
    $other = projectFor($organization);
    addToTeam($mine, $user);
    $data = ['title' => 'Andaime solto', 'description' => 'Risco de queda.', 'priority' => 'high', 'responsible_id' => $user->id];

    $this->actingAs($user)->post(route('issues.store', $other), $data)->assertForbidden();
    $this->actingAs($user)->post(route('issues.store', $mine), $data)->assertRedirect();

    $issue = Issue::withoutGlobalScopes()->sole();
    expect($issue->responsible_id)->toBeNull();

    // Vê a que registrou, mas não muda a situação (não é o responsável)
    $this->actingAs($user)->get(route('issues.show', $issue))->assertOk();
    $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'cancelled'])->assertForbidden();
});

test('RF-055 o responsável pela pendência pode atualizar a situação', function () {
    [$organization, $user] = organizationWithUser(OrganizationRole::Collaborator);
    $issue = Issue::factory()->create(['project_id' => projectFor($organization)->id, 'responsible_id' => $user->id]);

    $this->actingAs($user)->post(route('issues.status', $issue), ['status' => 'in_progress'])->assertSessionHasNoErrors();
    expect($issue->fresh()->status)->toBe(IssueStatus::InProgress);
});

test('RF-057 filtros por prioridade e situação', function () {
    [$organization, $user] = organizationWithUser();
    $project = projectFor($organization);
    Issue::factory()->create(['project_id' => $project->id, 'title' => 'Crítica aberta', 'priority' => 'critical', 'created_by' => $user->id]);
    Issue::factory()->create(['project_id' => $project->id, 'title' => 'Baixa aberta', 'priority' => 'low', 'created_by' => $user->id]);

    $this->actingAs($user)->get(route('issues.index', ['priority' => 'critical']))
        ->assertSee('Crítica aberta')->assertDontSee('Baixa aberta');
});
