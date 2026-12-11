<?php

namespace App\Services\DailyLogs;

use App\Models\DailyLog;
use App\Models\Project;
use App\Models\User;
use App\Services\Attachments\AttachmentService;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Diário de obra (etapa 7). Um por obra e dia: enviar de novo o mesmo dia atualiza o diário.
 * O envio feito sem internet traz client_uuid; repetir o mesmo envio não duplica nada.
 */
class DailyLogService
{
    public function __construct(
        private readonly AttachmentService $attachments,
        private readonly AuditLogger $audit,
    ) {}

    /** @return array{0: DailyLog, 1: bool} diário e se foi criado agora */
    public function save(Project $project, array $data, User $user, ?array $photos = null): array
    {
        if (! empty($data['client_uuid']) && ($done = DailyLog::where('client_uuid', $data['client_uuid'])->where('project_id', $project->id)->first())) {
            return [$done, false];
        }
        $data['workforce'] = $this->rows($data['workforce'] ?? [], 'role');
        $data['equipment'] = $this->rows($data['equipment'] ?? [], 'name');

        return DB::transaction(function () use ($project, $data, $user, $photos) {
            $log = $project->dailyLogs()->whereDate('log_date', $data['log_date'])->lockForUpdate()->first();
            $created = $log === null;
            $log ??= new DailyLog;
            $log->fill(collect($data)->only($log->getFillable())->all());
            if ($created) {
                $log->project()->associate($project);
                $log->forceFill(['organization_id' => $project->organization_id, 'created_by' => $user->id, 'client_uuid' => $data['client_uuid'] ?? null]);
            }
            $log->save();
            $this->attachments->storeMany($log, $photos, $user->id);
            $this->audit->log($created ? 'daily_log.created' : 'daily_log.updated', $log, new: ['date' => $log->log_date->toDateString()], userId: $user->id);

            return [$log, $created];
        });
    }

    /** Linhas de efetivo/equipamento: sem nome ou com quantidade zero ficam de fora. */
    private function rows(array $rows, string $label): array
    {
        return collect($rows)
            ->map(fn ($r) => [$label => trim((string) ($r[$label] ?? '')), 'count' => (int) ($r['count'] ?? 0)])
            ->filter(fn ($r) => $r[$label] !== '' && $r['count'] > 0)
            ->values()->all();
    }
}
