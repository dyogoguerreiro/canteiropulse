<?php

namespace App\Http\Controllers\Projects;

use App\Http\Controllers\Controller;
use App\Http\Requests\Projects\ProjectMemberRequest;
use App\Models\Project;
use App\Models\User;
use App\Services\Projects\ProjectService;
use Illuminate\Http\RedirectResponse;

/** Equipe da obra (RF-033 a RF-036). */
class ProjectMemberController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    public function store(ProjectMemberRequest $request, Project $project): RedirectResponse
    {
        $this->authorize('manageTeam', $project);
        $this->projects->addMember($project, (int) $request->validated('user_id'), $request->validated('role_in_project'));

        return redirect()->route('projects.show', [$project, 'tab' => 'team'])->with('success', __('projects.member_added'));
    }

    public function destroy(Project $project, User $member): RedirectResponse
    {
        $this->authorize('manageTeam', $project);
        $this->projects->removeMember($project, $member->id);

        return redirect()->route('projects.show', [$project, 'tab' => 'team'])->with('success', __('projects.member_removed'));
    }
}
