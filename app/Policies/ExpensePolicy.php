<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\Project;
use App\Models\User;

/** Despesas realizadas: mesmas permissões do orçamento (budgets.*). O comprovante herda daqui. */
class ExpensePolicy
{
    public function view(User $user, Expense $expense): bool
    {
        return $user->can('budgets.view') && $user->can('view', $expense->project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->can('budgets.manage') && $user->can('view', $project) && ! $project->isArchived();
    }

    public function update(User $user, Expense $expense): bool
    {
        return $this->create($user, $expense->project);
    }
}
