<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Requests\Reports\ReportRequest;
use App\Models\Project;
use App\Services\Organizations\CurrentOrganization;
use App\Services\Reports\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Relatórios com filtros por obra e período e exportação em PDF (RF-127 a RF-134; CA-043, CA-044). */
class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports, private readonly CurrentOrganization $current) {}

    public function index(ReportRequest $request): View
    {
        [$type, $filters] = $this->resolve($request);

        return view('reports.index', [
            'types' => $this->reports->available($request->user()),
            'type' => $type,
            'filters' => $filters,
            'projects' => Project::visibleTo($request->user())->orderBy('code')->get(['id', 'code', 'name']),
            'report' => $this->reports->build($type, $filters, $request->user()),
        ]);
    }

    public function pdf(ReportRequest $request): Response
    {
        [$type, $filters] = $this->resolve($request);
        $project = $filters['project_id'] ? Project::visibleTo($request->user())->find($filters['project_id']) : null;

        return Pdf::loadView('reports.pdf', [
            'type' => $type,
            'filters' => $filters,
            'project' => $project,
            'organization' => $this->current->get(),
            'report' => $this->reports->build($type, $filters, $request->user()),
        ])->setPaper('a4', 'landscape')->download('relatorio-'.$type.'-'.now()->format('Y-m-d').'.pdf');
    }

    /** Tipo pedido (ou o primeiro disponível) e filtros; tipo sem permissão responde 403 (RN-003). */
    private function resolve(ReportRequest $request): array
    {
        $available = $this->reports->available($request->user());
        abort_if($available === [], 403);
        $type = $request->validated('type') ?? $available[0];
        abort_unless(in_array($type, $available, true), 403);

        return [$type, $request->filters()];
    }
}
