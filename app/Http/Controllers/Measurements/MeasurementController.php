<?php

namespace App\Http\Controllers\Measurements;

use App\Http\Controllers\Controller;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Models\Measurement;
use App\Models\Project;
use App\Services\Measurements\MeasurementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Boletins de medição da obra (etapa 6): abrir, preencher o % acumulado, aprovar e imprimir. */
class MeasurementController extends Controller
{
    public function __construct(private readonly MeasurementService $measurements) {}

    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorize('create', [Measurement::class, $project]);
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ]);
        $measurement = $this->measurements->create($project, $data, $request->user());

        return redirect()->route('measurements.show', $measurement)->with('success', __('measurements.created', ['number' => $measurement->number]));
    }

    public function show(Measurement $measurement): View
    {
        $this->authorize('view', $measurement);
        $measurement->load(['project', 'items.activity:id,wbs,name,stage', 'creator:id,name', 'approver:id,name']);

        return view('measurements.show', ['measurement' => $measurement, 'project' => $measurement->project]);
    }

    public function update(Request $request, Measurement $measurement): RedirectResponse
    {
        $this->authorize('update', $measurement);
        $percents = collect($request->input('percents', []))->map(fn ($v) => NormalizesDecimals::decimal($v))->all();
        $request->merge(['percents' => $percents]);
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:5000'],
            'period_end' => ['required', 'date', 'after_or_equal:'.$measurement->period_start->toDateString()],
            'percents' => ['array'],
            'percents.*' => ['required', 'decimal:0,2', 'between:0,100'],
        ]);
        $this->measurements->update($measurement, ['notes' => $data['notes'] ?? null, 'period_end' => $data['period_end']], $data['percents'] ?? []);

        if ($request->boolean('approve')) {
            $this->measurements->approve($measurement->fresh(), $request->user());

            return redirect()->route('measurements.show', $measurement)->with('success', __('measurements.approved'));
        }

        return redirect()->route('measurements.show', $measurement)->with('success', __('measurements.saved'));
    }

    public function destroy(Request $request, Measurement $measurement): RedirectResponse
    {
        $this->authorize('update', $measurement);
        $project = $measurement->project;
        $this->measurements->delete($measurement, $request->user());

        return redirect()->route('projects.show', [$project, 'tab' => 'measurements'])->with('success', __('measurements.deleted'));
    }

    public function pdf(Measurement $measurement): Response
    {
        $this->authorize('view', $measurement);
        $measurement->load(['project.organization', 'items.activity:id,wbs,name,stage', 'approver:id,name']);

        return Pdf::loadView('measurements.pdf', ['measurement' => $measurement, 'project' => $measurement->project])
            ->setPaper('a4', 'landscape')->download(__('measurements.file_name', ['number' => $measurement->number]).'.pdf');
    }
}
