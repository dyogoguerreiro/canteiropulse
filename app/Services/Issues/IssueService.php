<?php

namespace App\Services\Issues;

use App\Enums\IssueStatus;
use App\Models\Issue;
use App\Models\Project;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/** Regras de negócio das pendências (RF-048 a RF-058, RN-018 a RN-022). */
class IssueService
{
    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    public function create(Project $project, array $data, User $user, ?array $photos = null): Issue
    {
        return DB::transaction(function () use ($project, $data, $user, $photos) {
            $issue = new Issue($data);
            $issue->project()->associate($project);
            $issue->created_by = $user->id;
            $issue->save();

            // Primeira linha do histórico: quem abriu e quando (RN-022)
            $issue->updates()->create(['user_id' => $user->id, 'status_before' => null, 'status_after' => IssueStatus::Open]);
            $this->attachments->storeMany($issue, $photos, $user->id);
            $this->audit->log('issue.created', $issue, new: $issue->only(['title', 'priority']));
            $this->notifier->issueAssigned($issue, null, $user);

            return $issue;
        });
    }

    public function update(Issue $issue, array $data): Issue
    {
        $previousResponsible = $issue->responsible_id;
        $issue->fill($data);
        $changes = $issue->getDirty();
        $old = array_intersect_key($issue->getRawOriginal(), $changes);
        $issue->save();

        if ($changes) {
            $this->audit->log('issue.updated', $issue, $old, $changes);
        }
        $this->notifier->issueAssigned($issue, $previousResponsible, auth()->user());

        return $issue;
    }

    /**
     * Muda a situação e registra no histórico quem mudou e quando (RF-055, RF-056, RN-022).
     * RN-021 / CA-019: para marcar como resolvida é obrigatório descrever a resolução.
     */
    public function changeStatus(Issue $issue, IssueStatus $status, User $user, ?string $comment = null, ?string $resolution = null): Issue
    {
        if ($status === IssueStatus::Resolved && blank($resolution)) {
            throw new BusinessRuleException(__('issues.resolution_required'));
        }

        return DB::transaction(function () use ($issue, $status, $user, $comment, $resolution) {
            $before = $issue->status;

            $issue->status = $status;
            if ($status === IssueStatus::Resolved) {
                $issue->forceFill(['resolution' => $resolution, 'resolved_at' => now(), 'resolved_by' => $user->id]);
            } elseif ($before === IssueStatus::Resolved) {
                // Reaberta: a resolução anterior fica no histórico, não na pendência
                $comment = trim(($comment ?? '')."\n".__('issues.previous_resolution', ['text' => $issue->resolution]));
                $issue->forceFill(['resolution' => null, 'resolved_at' => null, 'resolved_by' => null]);
            }
            $issue->save();

            $issue->updates()->create([
                'user_id' => $user->id,
                'status_before' => $before,
                'status_after' => $status,
                'comment' => $status === IssueStatus::Resolved ? $resolution : $comment,
            ]);
            if ($status === IssueStatus::Resolved) {
                $this->notifier->issueResolved($issue, $user);
            }

            return $issue;
        });
    }
}
