<?php

namespace App\Http\Controllers\Schedule;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Project;
use App\Services\Schedule\EngineerSchedulePlanner;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Cronograma do engenheiro editável: etapa × mês, com sugestão (dica) que o engenheiro ajusta. */
class EngineerScheduleController extends Controller
{
    public function edit(Request $request, Project $project, EngineerSchedulePlanner $planner): View
    {
        $this->authorize('import', [Budget::class, $project]);
        $budget = $project->activeBudget()->firstOrFail();
        $data = $request->validate(['months' => ['nullable', 'integer', 'between:1,'.EngineerSchedulePlanner::MAX_MONTHS], 'suggest' => ['nullable', 'boolean']]);

        $stages = $planner->stages($budget);
        $months = $planner->months($project, $budget, isset($data['months']) ? (int) $data['months'] : null);
        $suggested = (bool) ($data['suggest'] ?? false);
        $percents = $suggested ? $planner->suggest($stages, $months) : $planner->saved($budget, $stages);
        $start = $project->start_date ? CarbonImmutable::parse($project->start_date) : null;
        $periods = [];
        for ($p = 1; $p <= $months; $p++) {
            $periods[$p] = $start?->addMonthsNoOverflow($p - 1);
        }

        return view('projects.schedule-engineer-edit', compact('project', 'budget', 'stages', 'months', 'percents', 'periods', 'suggested'));
    }

    public function update(Request $request, Project $project, EngineerSchedulePlanner $planner): RedirectResponse
    {
        $this->authorize('import', [Budget::class, $project]);
        $budget = $project->activeBudget()->firstOrFail();
        $data = $request->validate([
            'months' => ['required', 'integer', 'between:1,'.EngineerSchedulePlanner::MAX_MONTHS],
            'percent' => ['nullable', 'array'],
            'percent.*' => ['array'],
            'percent.*.*' => ['nullable', 'string', 'max:12'],
        ]);

        // Aceita "12,5" e "12.5"; vazio = 0. Valores fora de 0–100 voltam com erro.
        $percents = [];
        foreach ($data['percent'] ?? [] as $stageId => $cells) {
            foreach ($cells as $period => $raw) {
                $raw = trim((string) $raw);
                if ($raw === '') {
                    continue;
                }
                $value = str_replace(',', '.', $raw);
                if (! is_numeric($value) || $value < 0 || $value > 100) {
                    return back()->withInput()->withErrors(['percent' => __('schedule.engineer.invalid_percent', ['value' => $raw])]);
                }
                $percents[(int) $stageId][(int) $period] = bcadd($value, '0', 4);
            }
        }

        $planner->save($project, $budget, $percents, (int) $data['months'], $request->user());

        return redirect()->route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer'])
            ->with('success', __('schedule.engineer.saved'));
    }
}
