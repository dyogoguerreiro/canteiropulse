<?php

namespace App\Policies;

use App\Models\Measurement;
use App\Models\Project;
use App\Models\User;

/** Medições (etapa 6): vê quem tem measurements.view e vê a obra; edita e aprova quem tem measurements.manage. */
class MeasurementPolicy
{
    public function viewAny(User $user, Project $project): bool
    {
        return $user->can('measurements.view') && $user->can('view', $project);
    }

    public function view(User $user, Measurement $measurement): bool
    {
        return $this->viewAny($user, $measurement->project);
    }

    public function create(User $user, Project $project): bool
    {
        return $user->can('measurements.manage') && $user->can('view', $project) && ! $project->isArchived();
    }

    public function update(User $user, Measurement $measurement): bool
    {
        return $measurement->isDraft() && $this->create($user, $measurement->project);
    }
}
