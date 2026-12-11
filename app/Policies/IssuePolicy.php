<?php

namespace App\Policies;

use App\Models\Issue;
use App\Models\Project;
use App\Models\User;

/** Permissões sobre pendências (Quadro 3: E admin, gerente e técnico; C orçamentista; P colaborador). */
class IssuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['issues.view', 'issues.view_assigned']);
    }

    public function view(User $user, Issue $issue): bool
    {
        return $user->can('issues.view') || ($user->can('issues.view_assigned') && $this->isInvolved($user, $issue));
    }

    /** O colaborador registra pendências nas obras de que participa (ERS 4.6). */
    public function create(User $user, ?Project $project = null): bool
    {
        if ($project?->isArchived()) {
            return false;
        }
        if ($user->can('issues.manage')) {
            return true;
        }

        return $user->can('issues.create') && ($project === null || $project->hasMember($user));
    }

    public function update(User $user, Issue $issue): bool
    {
        return $user->can('issues.manage') && ! $issue->project->isArchived();
    }

    /** Mudar a situação ou registrar a resolução: quem gerencia ou o responsável pela pendência. */
    public function changeStatus(User $user, Issue $issue): bool
    {
        if ($issue->project->isArchived()) {
            return false;
        }

        return $user->can('issues.manage') || ($user->can('issues.view_assigned') && $issue->responsible_id === $user->id);
    }

    /** Fotos: quem pode ver e participa da pendência (RF-054). */
    public function attach(User $user, Issue $issue): bool
    {
        return $this->changeStatus($user, $issue)
            || (! $issue->project->isArchived() && $this->isInvolved($user, $issue));
    }

    /**
     * Quem só vê o que foi atribuído: o responsável sempre (a atribuição dá o acesso, como nas atividades);
     * quem registrou, só enquanto continuar com acesso à obra.
     */
    private function isInvolved(User $user, Issue $issue): bool
    {
        return $issue->responsible_id === $user->id
            || ($issue->created_by === $user->id && $user->can('view', $issue->project));
    }
}
