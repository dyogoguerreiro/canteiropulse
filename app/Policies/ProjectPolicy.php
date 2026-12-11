<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

/**
 * Permissões sobre obras (Quadro 3: E para admin e gerente, C para técnico e orçamentista, P para colaborador).
 * A empresa já foi conferida pelo filtro global; aqui se confere o papel (RN-003).
 */
class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['projects.view', 'projects.view_assigned']);
    }

    public function view(User $user, Project $project): bool
    {
        return $user->can('projects.view')
            || ($user->can('projects.view_assigned') && $project->hasMember($user));
    }

    public function create(User $user): bool
    {
        return $user->can('projects.manage');
    }

    public function update(User $user, Project $project): bool
    {
        // Obra arquivada fica só para consulta (RN-010)
        return $user->can('projects.manage') && ! $project->isArchived();
    }

    public function archive(User $user, Project $project): bool
    {
        return $user->can('projects.manage');
    }

    /** Equipe da obra (RF-033, RF-034). */
    public function manageTeam(User $user, Project $project): bool
    {
        return $user->can('teams.manage') && ! $project->isArchived();
    }

    /** Fotos e documentos da obra (RF-029). */
    public function attach(User $user, Project $project): bool
    {
        return $this->update($user, $project);
    }
}
