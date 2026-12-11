<?php

namespace App\Services\Schedule;

use App\Exceptions\BusinessRuleException;
use App\Models\Activity;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Datas do cronograma (etapa 4): predecessoras "término → início" com folga, em dias corridos.
 * Recalcular empurra cada atividade para depois das predecessoras, mantendo a duração dela.
 */
class Scheduler
{
    /**
     * Troca as predecessoras da atividade. Recusa ciclo (A depende de B que depende de A).
     *
     * @param  array<int, int>  $predecessors  id da predecessora => folga em dias
     */
    public function setPredecessors(Activity $activity, array $predecessors): void
    {
        $ids = array_map('intval', array_keys($predecessors));
        $valid = Activity::where('project_id', $activity->project_id)->whereIn('id', $ids)->pluck('id')->all();
        if (count($valid) !== count($ids) || in_array($activity->id, $ids, true)) {
            throw new BusinessRuleException(__('schedule.invalid_predecessor'));
        }
        foreach ($ids as $id) {
            if ($this->dependsOn($id, $activity->id)) {
                throw new BusinessRuleException(__('schedule.cycle'));
            }
        }
        $activity->predecessors()->sync(collect($predecessors)->mapWithKeys(fn ($lag, $id) => [
            (int) $id => ['lag_days' => (int) $lag, 'organization_id' => $activity->organization_id],
        ])->all());
    }

    /** A atividade $from depende (direta ou indiretamente) de $target? */
    public function dependsOn(int $from, int $target): bool
    {
        $seen = [];
        $stack = [$from];
        while ($stack) {
            $id = array_pop($stack);
            if ($id === $target) {
                return true;
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            array_push($stack, ...DB::table('activity_dependencies')->where('activity_id', $id)->pluck('predecessor_id')->all());
        }

        return false;
    }

    /**
     * Passo para a frente: início = maior (término da predecessora + 1 + folga); término = início + duração − 1.
     * Atividade sem predecessora mantém o início (ou recebe o início da obra). Devolve quantas datas mudaram.
     */
    public function recalculate(Project $project): int
    {
        $activities = $project->activities()->with('predecessors:id')->orderBy('position')->orderBy('id')->get()->keyBy('id');
        $projectStart = CarbonImmutable::parse($project->start_date ?? today());
        $done = [];
        $changed = 0;

        $visit = function (Activity $a, array $path = []) use (&$visit, &$done, &$changed, $activities, $projectStart) {
            if (isset($done[$a->id]) || isset($path[$a->id])) {
                return;
            }
            $path[$a->id] = true;
            $start = null;
            foreach ($a->predecessors as $p) {
                $pred = $activities[$p->id];
                $visit($pred, $path);
                if ($pred->due_date) {
                    $candidate = $pred->due_date->addDays(1 + (int) $p->pivot->lag_days);
                    $start = $start === null || $candidate->gt($start) ? $candidate : $start;
                }
            }
            $duration = max(1, $a->duration() ?? 1);
            $start ??= $a->start_date ?? $projectStart;
            $due = $start->addDays($duration - 1);
            if (! $a->start_date?->equalTo($start) || ! $a->due_date?->equalTo($due) || $a->duration_days !== $duration) {
                $a->forceFill(['start_date' => $start, 'due_date' => $due, 'duration_days' => $duration])->save();
                $changed++;
            }
            $done[$a->id] = true;
        };

        DB::transaction(fn () => $activities->each(fn ($a) => $visit($a)));

        return $changed;
    }
}
