<?php

namespace App\Services\Activities;

use App\Enums\ActivityStatus;
use App\Models\Activity;
use App\Models\ActivityUpdate;
use App\Models\Project;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use Illuminate\Support\Facades\DB;

/** Regras de negócio das atividades (RF-037 a RF-047, RN-012 a RN-017). */
class ActivityService
{
    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly AuditLogger $audit,
        private readonly Notifier $notifier,
    ) {}

    public function create(Project $project, array $data, User $user): Activity
    {
        return DB::transaction(function () use ($project, $data, $user) {
            [$data, $predecessors] = self::splitSchedule($data);
            $activity = new Activity(self::normalize($data));
            $activity->project()->associate($project);
            $activity->position ??= (int) $project->activities()->max('position') + 1;
            $activity->save();
            if ($predecessors !== null) {
                app(\App\Services\Schedule\Scheduler::class)->setPredecessors($activity, $predecessors);
            }

            $this->audit->log('activity.created', $activity, new: $activity->only(['name', 'status', 'progress']));
            $this->notifier->activityAssigned($activity, null, $user);

            return $activity;
        });
    }

    /** Edição do cadastro. Mudança de avanço ou de situação também entra no histórico (RN-017). */
    public function update(Activity $activity, array $data, User $user): Activity
    {
        return DB::transaction(function () use ($activity, $data, $user) {
            $before = ['progress' => $activity->progress, 'status' => $activity->status];
            $previousResponsible = $activity->responsible_id;
            [$data, $predecessors] = self::splitSchedule($data);
            if ($predecessors !== null) {
                app(\App\Services\Schedule\Scheduler::class)->setPredecessors($activity, $predecessors);
            }

            $activity->fill(self::normalize($data, $activity));
            $changes = $activity->getDirty();
            $old = array_intersect_key($activity->getRawOriginal(), $changes);
            $activity->save();

            if ($activity->wasChanged(['progress', 'status'])) {
                $this->recordHistory($activity, $user, $before, null);
            }
            if ($changes) {
                $this->audit->log('activity.updated', $activity, $old, $changes);
            }
            $this->notifier->activityAssigned($activity, $previousResponsible, $user);

            return $activity;
        });
    }

    /**
     * Atualização de avanço feita no canteiro: percentual, situação, comentário e fotos (RF-041, RF-043, RF-047).
     *
     * @param  array{progress: string|int|float, status: string, comment?: ?string}  $data
     */
    public function registerProgress(Activity $activity, array $data, User $user, ?array $photos = null): ActivityUpdate
    {
        return DB::transaction(function () use ($activity, $data, $user, $photos) {
            $before = ['progress' => $activity->progress, 'status' => $activity->status];

            $activity->fill(self::normalize(['progress' => $data['progress'], 'status' => $data['status']], $activity))->save();

            $update = $this->recordHistory($activity, $user, $before, $data['comment'] ?? null);
            $this->attachments->storeMany($update, $photos, $user->id);

            return $update;
        });
    }

    /**
     * Ajusta percentual e situação para que fiquem coerentes:
     * - RN-014: concluída => 100%;
     * - quem informa avanço maior que zero numa atividade "não iniciada" já a colocou em andamento.
     */
    public static function normalize(array $data, ?Activity $current = null): array
    {
        $status = ActivityStatus::tryFrom((string) ($data['status'] ?? $current?->status->value ?? 'not_started')) ?? ActivityStatus::NotStarted;
        $progress = (string) ($data['progress'] ?? $current?->progress ?? '0');

        if ($status === ActivityStatus::Completed) {
            $progress = '100';
        } elseif ($status === ActivityStatus::NotStarted && bccomp($progress, '0', 2) > 0) {
            $status = ActivityStatus::InProgress;
        }

        return [...$data, 'status' => $status->value, 'progress' => $progress];
    }

    /**
     * Etapa 4: separa as predecessoras (id => folga) do resto dos dados e completa o término pela duração.
     *
     * @return array{0: array, 1: ?array<int, int>}
     */
    private static function splitSchedule(array $data): array
    {
        $predecessors = null;
        if (array_key_exists('predecessors', $data)) {
            $lag = (int) ($data['lag_days'] ?? 0);
            $predecessors = collect($data['predecessors'] ?? [])->mapWithKeys(fn ($id) => [(int) $id => $lag])->all();
        }
        unset($data['predecessors'], $data['lag_days']);
        if (! empty($data['start_date']) && empty($data['due_date']) && ! empty($data['duration_days'])) {
            $data['due_date'] = \Carbon\CarbonImmutable::parse($data['start_date'])->addDays((int) $data['duration_days'] - 1)->toDateString();
        }

        return [$data, $predecessors];
    }

    private function recordHistory(Activity $activity, User $user, array $before, ?string $comment): ActivityUpdate
    {
        return $activity->updates()->create([
            'user_id' => $user->id,
            'progress_before' => $before['progress'],
            'progress_after' => $activity->progress,
            'status_before' => $before['status'],
            'status_after' => $activity->status,
            'comment' => $comment,
        ]);
    }
}
