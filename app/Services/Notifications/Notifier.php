<?php

namespace App\Services\Notifications;

use App\Models\Activity;
use App\Models\Budget;
use App\Models\Issue;
use App\Models\User;
use App\Notifications\WorkNotification;
use Carbon\CarbonImmutable;

/**
 * Avisos automáticos dos eventos da obra (área de notificações, ERS 10.1).
 * Ninguém é avisado da própria ação, e só recebe aviso quem continua ativo na empresa (RN-005).
 */
class Notifier
{
    /** Atividade atribuída a um novo responsável (RF-039). */
    public function activityAssigned(Activity $activity, ?int $previousResponsibleId, ?User $actor): void
    {
        if ($activity->responsible_id === null || $activity->responsible_id === $previousResponsibleId) {
            return;
        }
        $this->send($activity->organization_id, $activity->responsible_id, $actor, 'activity_assigned', [
            'name' => $activity->name, 'project' => $activity->project->code,
        ], route('activities.show', $activity, false));
    }

    /** Pendência atribuída a um novo responsável (RF-051). */
    public function issueAssigned(Issue $issue, ?int $previousResponsibleId, ?User $actor): void
    {
        if ($issue->responsible_id === null || $issue->responsible_id === $previousResponsibleId) {
            return;
        }
        $this->send($issue->organization_id, $issue->responsible_id, $actor, 'issue_assigned', [
            'title' => $issue->title, 'project' => $issue->project->code,
        ], route('issues.show', $issue, false));
    }

    /** Pendência resolvida: avisa quem a registrou (RN-021). */
    public function issueResolved(Issue $issue, ?User $actor): void
    {
        $this->send($issue->organization_id, $issue->created_by, $actor, 'issue_resolved', [
            'title' => $issue->title, 'project' => $issue->project->code,
        ], route('issues.show', $issue, false));
    }

    /** Versão de orçamento aprovada: avisa quem criou o orçamento (RN-047). */
    public function budgetApproved(Budget $budget, ?User $actor): void
    {
        $this->send($budget->organization_id, $budget->created_by, $actor, 'budget_approved', [
            'code' => $budget->code, 'version' => $budget->version, 'project' => $budget->project->code,
        ], route('budgets.show', $budget, false));
    }

    /**
     * RF-144: atividade atrasada. Roda uma vez por dia (routes/console.php) e avisa o responsável
     * no primeiro dia de atraso, para não repetir o aviso todos os dias. Percorre todas as empresas,
     * por isso tira o filtro da empresa atual; cada aviso leva o organization_id da própria atividade.
     */
    public function overdueActivities(?CarbonImmutable $today = null): int
    {
        $today ??= CarbonImmutable::today();
        $sent = 0;
        Activity::withoutGlobalScope('organization')
            ->with(['project' => fn ($q) => $q->withoutGlobalScope('organization')->select('id', 'code')])
            ->late($today)
            ->whereDate('due_date', $today->subDay()->toDateString())
            ->whereNotNull('responsible_id')
            ->each(function (Activity $activity) use (&$sent) {
                $sent += (int) $this->send($activity->organization_id, $activity->responsible_id, null, 'activity_overdue', [
                    'name' => $activity->name, 'project' => $activity->project->code,
                ], route('activities.show', $activity, false));
            });

        return $sent;
    }

    private function send(int $organizationId, ?int $recipientId, ?User $actor, string $key, array $params, string $url): bool
    {
        if ($recipientId === null || $recipientId === $actor?->id) {
            return false;
        }
        $recipient = User::query()->whereKey($recipientId)
            ->whereHas('organizations', fn ($q) => $q->whereKey($organizationId)->where('organization_users.is_active', true))
            ->first();
        $recipient?->notify(new WorkNotification($organizationId, $key, ['actor' => $actor?->name ?? '—', ...$params], $url));

        return $recipient !== null;
    }
}
