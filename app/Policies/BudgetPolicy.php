<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\Project;
use App\Models\User;

/** Orçamento importado: vê quem tem budgets.view e vê a obra; importa quem tem budgets.manage (obra não arquivada). */
class BudgetPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $user->can('budgets.view') && $user->can('view', $project);
    }

    public function view(User $user, Budget $budget): bool
    {
        return $this->viewAny($user, $budget->project);
    }

    public function import(User $user, Project $project): bool
    {
        return $user->can('budgets.manage') && $user->can('view', $project) && ! $project->isArchived();
    }
}
