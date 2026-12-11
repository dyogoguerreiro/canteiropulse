<?php

namespace App\Http\Controllers\DailyLogs;

use App\Http\Controllers\Controller;
use App\Http\Requests\DailyLogs\DailyLogRequest;
use App\Models\DailyLog;
use App\Models\Project;
use App\Services\DailyLogs\DailyLogService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Diário de obra (etapa 7). O formulário funciona sem internet: guarda no celular e envia depois (JSON). */
class DailyLogController extends Controller
{
    public function __construct(private readonly DailyLogService $logs) {}

    public function create(Request $request, Project $project): View
    {
        $this->authorize('create', [DailyLog::class, $project]);
        $date = $request->date('date')?->isAfter(today()) === false ? $request->date('date') : today();
        $log = $project->dailyLogs()->whereDate('log_date', $date)->first() ?? new DailyLog([
            'log_date' => $date, 'weather_morning' => 'sunny', 'weather_afternoon' => 'sunny', 'workable' => true,
            // Efetivo do último diário como ponto de partida
            'workforce' => $project->dailyLogs()->first()?->workforce ?? [],
        ]);

        return view('daily-logs.form', ['project' => $project, 'log' => $log,
            'activities' => $project->activities()->whereIn('status', ['not_started', 'in_progress'])->orderBy('position')->orderBy('id')->limit(80)->get(['id', 'wbs', 'name'])]);
    }

    public function store(DailyLogRequest $request, Project $project): RedirectResponse|JsonResponse
    {
        $this->authorize('create', [DailyLog::class, $project]);
        [$log, $created] = $this->logs->save($project, $request->safe()->except('photos'), $request->user(), $request->file('photos'));

        if ($request->expectsJson()) {
            return response()->json(['id' => $log->id, 'url' => route('daily-logs.show', $log)], $created ? 201 : 200);
        }

        return redirect()->route('daily-logs.show', $log)->with('success', __('daily_logs.saved'));
    }

    public function show(DailyLog $dailyLog): View
    {
        $this->authorize('view', $dailyLog);
        $dailyLog->load(['project', 'creator:id,name', 'attachments']);

        return view('daily-logs.show', ['log' => $dailyLog, 'project' => $dailyLog->project]);
    }

    public function pdf(DailyLog $dailyLog): Response
    {
        $this->authorize('view', $dailyLog);
        $dailyLog->load(['project.organization', 'creator:id,name', 'attachments']);

        return Pdf::loadView('daily-logs.pdf', ['log' => $dailyLog, 'project' => $dailyLog->project])
            ->download(__('daily_logs.file_name', ['date' => $dailyLog->log_date->format('Y-m-d')]).'.pdf');
    }
}
