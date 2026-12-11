<?php

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardMetrics;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Painel de indicadores da empresa atual (RF-118, UC-036). */
class DashboardController extends Controller
{
    public function __invoke(Request $request, CurrentOrganization $current, DashboardMetrics $metrics): View
    {
        $organization = $current->get();
        $user = $request->user();

        return view('dashboard.index', [
            'organization' => $organization,
            'kpis' => $metrics->kpis($organization, $user),
            'lateActivities' => $metrics->lateActivities($user),
            'urgentIssues' => $metrics->urgentIssues($user),
            'onboarding' => $metrics->onboarding($organization),
        ]);
    }
}
