<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Seletor "obra ativa" do cabeçalho: leva direto à página da obra escolhida. */
class ActiveProjectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $project = Project::visibleTo($request->user())->findOrFail($request->integer('project_id'));
        $request->session()->put('active_project_id', $project->id);

        return redirect()->route('projects.show', $project);
    }
}
