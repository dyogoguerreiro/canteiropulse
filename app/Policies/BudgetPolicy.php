<?php

namespace App\Policies;

use App\Models\Budget;
use App\Models\Project;
use App\Models\User;

/** Orçamentos (Quadro 3: E admin, gerente e orçamentista; C técnico). Vê o orçamento quem vê a obra. */
class BudgetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('budgets.view');
    }

    public function view(User $user, Budget $budget): bool
    {
        return $user->can('budgets.view') && $user->can('view', $budget->project);
    }

    public function create(User $user, ?Project $project = null): bool
    {
        return $user->can('budgets.manage') && ! $project?->isArchived();
    }

    /** Etapas, itens, BDI, aprovação e revisão. */
    public function update(User $user, Budget $budget): bool
    {
        return $user->can('budgets.manage') && $user->can('view', $budget->project) && ! $budget->project->isArchived();
    }
}
