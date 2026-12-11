<?php

namespace App\Services\Notifications;

use App\Models\Activity;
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

    /**
     * Etapa 8: alertas diários das obras em andamento (todas as empresas).
     * - atividade que devia ter começado ontem e está em 0% → responsável (ou responsável técnico da obra);
     * - obra que usa o diário e ficou sem RDO ontem (exceto domingo) → responsável técnico;
     * - segunda-feira: atividades com término depois da linha de base → responsável técnico.
     */
    public function siteAlerts(?CarbonImmutable $today = null): int
    {
        $today ??= CarbonImmutable::today();
        $yesterday = $today->subDay();
        $sent = 0;
        \App\Models\Project::withoutGlobalScope('organization')->whereNull('archived_at')
            ->where('status', \App\Enums\ProjectStatus::InProgress->value)->whereNotNull('technical_manager_id')
            ->each(function (\App\Models\Project $project) use ($today, $yesterday, &$sent) {
                $url = fn (string $tab) => route('projects.show', [$project, 'tab' => $tab], false);
                Activity::withoutGlobalScope('organization')->where('project_id', $project->id)
                    ->whereDate('start_date', $yesterday->toDateString())->where('status', 'not_started')->where('progress', 0)
                    ->each(function (Activity $a) use ($project, &$sent) {
                        $sent += (int) $this->send($project->organization_id, $a->responsible_id ?? $project->technical_manager_id, null,
                            'activity_not_started', ['name' => $a->name, 'project' => $project->code], route('activities.show', $a, false));
                    });

                $usesDiary = \App\Models\DailyLog::withoutGlobalScope('organization')->where('project_id', $project->id)->exists();
                $hasYesterday = \App\Models\DailyLog::withoutGlobalScope('organization')->where('project_id', $project->id)
                    ->whereDate('log_date', $yesterday->toDateString())->exists();
                if ($usesDiary && ! $hasYesterday && ! $yesterday->isSunday()) {
                    $sent += (int) $this->send($project->organization_id, $project->technical_manager_id, null, 'daily_log_missing',
                        ['date' => $yesterday->format('d/m/Y'), 'project' => $project->code], $url('daily_logs'));
                }

                if ($today->isMonday() && ($baseline = \App\Models\ScheduleBaseline::withoutGlobalScope('organization')
                    ->where('project_id', $project->id)->orderByDesc('number')->first())) {
                    $dues = collect($baseline->activities)->pluck('due', 'id');
                    $late = Activity::withoutGlobalScope('organization')->whereIn('id', $dues->keys())->whereNotIn('status', ['completed', 'cancelled'])
                        ->get(['id', 'due_date'])->filter(fn ($a) => $a->due_date && $a->due_date->toDateString() > $dues[$a->id])->count();
                    if ($late > 0) {
                        $sent += (int) $this->send($project->organization_id, $project->technical_manager_id, null, 'baseline_slip',
                            ['count' => $late, 'project' => $project->code], $url('schedule'));
                    }
                }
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
