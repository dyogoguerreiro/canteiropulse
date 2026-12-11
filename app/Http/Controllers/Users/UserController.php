<?php

namespace App\Http\Controllers\Users;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserRequest;
use App\Models\User;
use App\Services\Organizations\CurrentOrganization;
use App\Services\Users\OrganizationUserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Usuários e equipe da empresa atual (RF-011 a RF-018, UC-003, UC-004). */
class UserController extends Controller
{
    public function __construct(
        private readonly OrganizationUserService $service,
        private readonly CurrentOrganization $current,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);
        $term = $request->query('q');

        // Os papéis são lidos só da empresa atual (spatie em modo teams)
        $users = $this->current->get()->users()
            ->with('roles')
            ->when($term, fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('users.name', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereLike('users.email', '%'.addcslashes($term, '%_\\').'%')))
            ->orderByDesc('organization_users.is_active')
            ->orderBy('users.name')
            ->paginate(20)
            ->withQueryString();

        return view('users.index', ['users' => $users]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.form', ['member' => new User, 'role' => OrganizationRole::Collaborator]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);
        $this->service->invite($this->current->get(), $request->validated(), OrganizationRole::from($request->validated('role')));

        return redirect()->route('users.index')->with('success', __('users.invited'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.form', ['member' => $user, 'role' => $this->service->roleOf($user)]);
    }

    /** RF-014: só o papel muda aqui; nome e e-mail são do próprio usuário (perfil). */
    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);
        $this->service->changeRole($this->current->get(), $user, OrganizationRole::from($request->validated('role')));

        return redirect()->route('users.index')->with('success', __('users.updated'));
    }

    /** RF-016: ativa ou desativa o vínculo com a empresa (o histórico é mantido). */
    public function toggle(User $user): RedirectResponse
    {
        $this->authorize('toggleActive', $user);
        $organization = $this->current->get();
        $active = ! $this->service->isActiveIn($organization, $user);
        $this->service->setActive($organization, $user, $active);

        return redirect()->route('users.index')->with('success', __($active ? 'users.activated' : 'users.deactivated'));
    }
}
