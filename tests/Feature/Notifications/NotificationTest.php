<?php

use App\Enums\IssueStatus;
use App\Enums\OrganizationRole;
use App\Models\Activity;
use App\Models\Issue;
use App\Notifications\WorkNotification;
use App\Services\Activities\ActivityService;
use App\Services\Budgets\BudgetService;
use App\Services\Issues\IssueService;

// Área de notificações (ERS 10.1): avisos automáticos por empresa

test('NOT-01 atribuir uma atividade avisa o novo responsável, e não quem atribuiu', function () {
    [$organization, $user] = organizationWithUser();
    $worker = memberOf($organization, OrganizationRole::Collaborator);
    $activity = Activity::factory()->create(['project_id' => projectFor($organization)->id, 'name' => 'Reboco']);

    actingIn($organization, $user);
    app(ActivityService::class)->update($activity, ['responsible_id' => $worker->id], $user);
    app(ActivityService::class)->update($activity->fresh(), ['notes' => 'sem mudar o responsável'], $user);

    $notification = $worker->notifications()->sole();
    expect($notification->organization_id)->toBe($organization->id)
        ->and($notification->data['key'])->toBe('activity_assigned')
        ->and($notification->data['url'])->toBe(route('activities.show', $activity, false))
        ->and($user->notifications()->count())->toBe(0);
});

test('NOT-02 resolver uma pendência avisa quem a registrou', function () {
    [$organization, $admin] = organizationWithUser();
    $reporter = memberOf($organization, OrganizationRole::TechnicalLead);
    $issue = Issue::factory()->create(['project_id' => projectFor($organization)->id, 'title' => 'Trinca', 'created_by' => $reporter->id]);

    actingIn($organization, $admin);
    app(IssueService::class)->changeStatus($issue, IssueStatus::Resolved, $admin, resolution: 'Trinca tratada com tela');

    expect($reporter->notifications()->sole()->data['key'])->toBe('issue_resolved');
});

test('NOT-03 aprovar o orçamento avisa quem o criou', function () {
    [$organization, $estimator] = organizationWithUser(OrganizationRole::Estimator);
    $manager = memberOf($organization, OrganizationRole::Manager);
    $budget = budgetWithItem($organization, $estimator);

    actingIn($organization, $manager);
    app(BudgetService::class)->approve($budget, $manager);

    expect($estimator->notifications()->sole()->data['params']['code'])->toBe($budget->code);
});

test('NOT-04 quem saiu da empresa não recebe aviso', function () {
    [$organization, $admin] = organizationWithUser();
    $former = memberOf($organization, OrganizationRole::TechnicalLead);
    $issue = Issue::factory()->create(['project_id' => projectFor($organization)->id, 'created_by' => $former->id]);
    $organization->users()->updateExistingPivot($former->id, ['is_active' => false]);

    actingIn($organization, $admin);
    app(IssueService::class)->changeStatus($issue, IssueStatus::Resolved, $admin, resolution: 'Feito');

    expect($former->notifications()->count())->toBe(0);
});

test('NOT-05 o sino e a lista mostram só as notificações da empresa atual', function () {
    [$organization, $user] = organizationWithUser();
    [$other] = organizationWithUser();
    $user->notify(new WorkNotification($organization->id, 'issue_assigned', ['actor' => 'Ana', 'title' => 'Vazamento', 'project' => 'OB-1'], '/issues/1'));
    $user->notify(new WorkNotification($other->id, 'issue_assigned', ['actor' => 'Rui', 'title' => 'Outra empresa', 'project' => 'OB-9'], '/issues/2'));

    $this->actingAs($user)->get(route('notifications.index'))->assertOk()
        ->assertSee('Vazamento')->assertDontSee('Outra empresa')
        // o sino conta só a da empresa atual (rótulo acessível do botão)
        ->assertSee(trans_choice('app.notifications_count', 1, ['count' => 1]));
});

test('NOT-06 abrir a notificação marca como lida e leva ao registro', function () {
    [$organization, $user] = organizationWithUser();
    $user->notify(new WorkNotification($organization->id, 'issue_assigned', ['actor' => 'Ana', 'title' => 'X', 'project' => 'OB-1'], '/issues/7'));
    $notification = $user->notifications()->sole();

    $this->actingAs($user)->post(route('notifications.read', $notification->id))->assertRedirect('/issues/7');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('NOT-07 endereço externo gravado na notificação não é seguido (redirecionamento aberto)', function () {
    [$organization, $user] = organizationWithUser();
    $user->notify(new WorkNotification($organization->id, 'issue_assigned', ['actor' => 'Ana', 'title' => 'X', 'project' => 'OB-1'], '//site-malicioso.test'));

    $this->actingAs($user)->post(route('notifications.read', $user->notifications()->sole()->id))
        ->assertRedirect(route('notifications.index'));
});

test('NOT-08 ninguém abre a notificação de outro usuário', function () {
    [$organization, $user] = organizationWithUser();
    $colleague = memberOf($organization, OrganizationRole::Manager);
    $colleague->notify(new WorkNotification($organization->id, 'issue_assigned', ['actor' => 'Ana', 'title' => 'X', 'project' => 'OB-1'], '/issues/1'));

    $this->actingAs($user)->post(route('notifications.read', $colleague->notifications()->sole()->id))->assertNotFound();
});

test('NOT-09 marcar todas como lidas', function () {
    [$organization, $user] = organizationWithUser();
    foreach (['A', 'B'] as $t) {
        $user->notify(new WorkNotification($organization->id, 'issue_assigned', ['actor' => 'Ana', 'title' => $t, 'project' => 'OB-1'], '/issues/1'));
    }

    $this->actingAs($user)->post(route('notifications.read_all'))->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0);
});

test('NOT-10 / RF-144 atividade atrasada avisa o responsável no primeiro dia de atraso, em cada empresa', function () {
    $today = Carbon\CarbonImmutable::parse('2026-12-10');
    [$orgA] = organizationWithUser();
    [$orgB] = organizationWithUser();
    $workerA = memberOf($orgA, OrganizationRole::Collaborator);
    $workerB = memberOf($orgB, OrganizationRole::Collaborator);
    $make = fn ($org, $worker, array $attrs) => Activity::factory()->create(['organization_id' => $org->id, 'project_id' => projectFor($org)->id, 'responsible_id' => $worker->id, ...$attrs]);
    $late = $make($orgA, $workerA, ['due_date' => '2026-12-09']);
    $make($orgB, $workerB, ['due_date' => '2026-12-09']);
    $make($orgA, $workerA, ['due_date' => '2026-12-01']);                             // atrasada há dias: já foi avisada
    $make($orgA, $workerA, ['due_date' => '2026-12-09', 'status' => 'completed', 'progress' => 100]);    // concluída não atrasa
    $make($orgA, $workerA, ['due_date' => '2026-12-10']);                             // vence hoje: ainda no prazo

    expect(app(App\Services\Notifications\Notifier::class)->overdueActivities($today))->toBe(2);

    $notification = $workerA->notifications()->sole();
    expect($notification->organization_id)->toBe($orgA->id)
        ->and($notification->data['key'])->toBe('activity_overdue')
        ->and($notification->data['url'])->toBe(route('activities.show', $late, false))
        ->and($workerB->notifications()->sole()->organization_id)->toBe($orgB->id);
});

test('NOT-11 o comando diário de atrasos está agendado', function () {
    $this->artisan('canteiropulse:notify-overdue')->assertSuccessful();
    $events = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events());
    expect($events->contains(fn ($e) => str_contains($e->command, 'canteiropulse:notify-overdue') && $e->expression === '0 7 * * *'))->toBeTrue();
});
