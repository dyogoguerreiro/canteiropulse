<?php

namespace App\Policies;

use App\Models\Activity;
use App\Models\Project;
use App\Models\User;

/** Permissões sobre atividades (Quadro 3: E admin, gerente e técnico; C orçamentista; P colaborador). */
class ActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['activities.view', 'activities.view_assigned']);
    }

    public function view(User $user, Activity $activity): bool
    {
        return $user->can('activities.view') || $this->isAssigned($user, $activity, 'activities.view_assigned');
    }

    public function create(User $user, ?Project $project = null): bool
    {
        return $user->can('activities.manage') && ! $project?->isArchived();
    }

    public function update(User $user, Activity $activity): bool
    {
        return $user->can('activities.manage') && ! $activity->project->isArchived();
    }

    /** Registrar avanço: quem gerencia atividades ou o colaborador responsável por ela (RF-041, RF-043). */
    public function updateProgress(User $user, Activity $activity): bool
    {
        if ($activity->project->isArchived()) {
            return false;
        }

        return $user->can('activities.manage') || $this->isAssigned($user, $activity, 'activities.update_assigned');
    }

    private function isAssigned(User $user, Activity $activity, string $permission): bool
    {
        return $user->can($permission) && $activity->responsible_id === $user->id;
    }
}
