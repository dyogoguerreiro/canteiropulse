<?php

namespace App\Http\Controllers\Schedule;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Project;
use App\Services\Schedule\BaselineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Etapa 5: grava a linha de base do cronograma da obra. */
class BaselineController extends Controller
{
    public function __invoke(Request $request, Project $project, BaselineService $baselines): RedirectResponse
    {
        $this->authorize('create', [Activity::class, $project]);
        $this->authorize('view', $project);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $baseline = $baselines->create($project, $data['name'], $request->user());

        return redirect()->route('projects.show', [$project, 'tab' => 'schedule'])->with('success', __('schedule.baseline.saved', ['number' => $baseline->number]));
    }
}
