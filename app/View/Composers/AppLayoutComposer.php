<?php

namespace App\View\Composers;

use App\Models\Activity;
use App\Models\Issue;
use App\Models\Project;
use App\Services\Organizations\CurrentOrganization;
use App\Support\Navigation;
use Illuminate\View\View;

/** Dados que todo o layout interno precisa: empresa atual, menu, notificações e tema. */
class AppLayoutComposer
{
    public function __construct(private readonly CurrentOrganization $current) {}

    public function compose(View $view): void
    {
        $user = auth()->user();
        $organization = $this->current->get();

        $view->with([
            'currentUser' => $user,
            'currentOrganization' => $organization,
            'navigation' => $user ? Navigation::for($user) : [],
            // Sino: só as notificações não lidas da empresa atual
            'unreadNotifications' => $user && $organization ? $user->unreadNotifications()->where('organization_id', $organization->id)->count() : 0,
            'theme' => $organization?->setting('theme') ?? 'dark',
            // Seletor "obra ativa" do cabeçalho: só obras não arquivadas que o usuário pode ver
            'activeProjects' => $user && $organization && $user->can('viewAny', Project::class)
                ? Project::visibleTo($user)->whereNull('archived_at')->orderBy('name')->get(['id', 'code', 'name'])
                : collect(),
            'activeProjectId' => $this->activeProjectId(),
        ]);
    }

    /** Na página de uma obra (ou de uma atividade/pendência dela), ela é a ativa; fora, vale a última escolhida. */
    private function activeProjectId(): ?int
    {
        $route = request()->route();
        $project = $route?->parameter('project');
        $child = $route?->parameter('activity') ?? $route?->parameter('issue');

        return match (true) {
            $project instanceof Project => $project->id,
            $child instanceof Activity, $child instanceof Issue => $child->project_id,
            default => session('active_project_id'),
        };
    }
}
