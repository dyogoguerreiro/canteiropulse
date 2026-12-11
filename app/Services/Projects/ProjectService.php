<?php

namespace App\Services\Projects;

use App\Models\Project;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;

/** Regras de negócio das obras e equipes (RF-019 a RF-036, RN-006 a RN-011). */
class ProjectService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data): Project
    {
        return DB::transaction(function () use ($data) {
            $project = Project::create($data);

            // O responsável técnico entra automaticamente na equipe da obra
            if ($project->technical_manager_id) {
                $this->addMember($project, $project->technical_manager_id, null);
            }
            $this->audit->log('project.created', $project, new: $project->only(['code', 'name', 'status']));

            return $project;
        });
    }

    public function update(Project $project, array $data): Project
    {
        $project->fill($data);
        $changes = $project->getDirty();
        $old = array_intersect_key($project->getRawOriginal(), $changes);
        $project->save();

        if ($project->wasChanged('technical_manager_id') && $project->technical_manager_id) {
            $this->addMember($project, $project->technical_manager_id, null);
        }
        if ($changes) {
            $this->audit->log('project.updated', $project, $old, $changes);
        }

        return $project;
    }

    /** RN-010: só obras concluídas ou canceladas são arquivadas; o histórico continua disponível. */
    public function archive(Project $project): void
    {
        if (! $project->status->canBeArchived()) {
            throw new BusinessRuleException(__('projects.archive_rule'));
        }
        $project->forceFill(['archived_at' => now()])->save();
        $this->audit->log('project.archived', $project);
    }

    public function unarchive(Project $project): void
    {
        $project->forceFill(['archived_at' => null])->save();
        $this->audit->log('project.unarchived', $project);
    }

    /**
     * RF-033: só entra na equipe quem tem vínculo ATIVO com a empresa da obra.
     * O banco também garante o vínculo, pela chave composta com organization_users.
     */
    public function addMember(Project $project, int $userId, ?string $role): void
    {
        $isLinked = User::query()->whereKey($userId)
            ->whereHas('organizations', fn ($q) => $q->whereKey($project->organization_id)->where('organization_users.is_active', true))
            ->exists();

        if (! $isLinked) {
            throw new BusinessRuleException(__('projects.member_not_linked'));
        }

        $project->members()->syncWithoutDetaching([
            $userId => ['organization_id' => $project->organization_id, 'role_in_project' => $role],
        ]);
    }

    /** RF-034. O responsável técnico não sai da equipe enquanto for o responsável. */
    public function removeMember(Project $project, int $userId): void
    {
        if ($project->technical_manager_id === $userId) {
            throw new BusinessRuleException(__('projects.cannot_remove_manager'));
        }
        $project->members()->detach($userId);
        $this->audit->log('project.member_removed', $project, old: ['user_id' => $userId]);
    }
}
