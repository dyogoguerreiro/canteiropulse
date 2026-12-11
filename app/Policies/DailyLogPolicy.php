<?php

namespace App\Policies;

use App\Models\DailyLog;
use App\Models\Project;
use App\Models\User;

/** Diário de obra (etapa 7): vê quem tem daily_logs.view e vê a obra; preenche quem tem daily_logs.manage. */
class DailyLogPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $user->can('daily_logs.view') && $user->can('view', $project);
    }

    public function view(User $user, DailyLog $log): bool
    {
        return $this->viewAny($user, $log->project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->can('daily_logs.manage') && $user->can('view', $project) && ! $project->isArchived();
    }

    public function update(User $user, DailyLog $log): bool
    {
        return $this->create($user, $log->project);
    }
}
