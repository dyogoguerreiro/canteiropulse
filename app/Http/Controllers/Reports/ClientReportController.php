<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\Reports\ClientReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

/** Etapa 8: relatório da obra para enviar ao cliente (PDF). */
class ClientReportController extends Controller
{
    public function __invoke(Project $project, ClientReport $report): Response
    {
        $this->authorize('view', $project);
        $this->authorize('reports.view');
        $project->load(['organization', 'technicalManager:id,name']);

        return Pdf::loadView('reports.client', ['project' => $project, ...$report->forProject($project)])
            ->setPaper('a4')->download(__('client_report.file_name', ['code' => $project->code]).'.pdf');
    }
}
