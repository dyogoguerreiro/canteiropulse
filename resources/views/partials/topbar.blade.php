{{-- Cabeçalho: menu, título da área, obra ativa, notificações, empresa e usuário (ERS 10.1) --}}
<header class="oc-topbar d-flex align-items-center gap-3 px-3 px-lg-4 py-2">
    <button type="button" class="oc-icon-btn" data-oc-toggle="sidebar" aria-controls="oc-sidebar" aria-label="{{ __('app.toggle_menu') }}">
        <i class="bi bi-list fs-5" aria-hidden="true"></i>
    </button>

    <div class="me-auto text-truncate">
        <span class="oc-eyebrow d-none d-sm-inline">{{ __('app.workspace') }}</span>
        <span class="fw-bold ms-sm-1">{{ $title ?? __('app.nav.dashboard') }}</span>
    </div>

    {{-- Obra ativa: ao escolher, abre a página da obra --}}
    <form method="POST" action="{{ route('projects.active') }}" class="d-none d-xl-block">
        @csrf
        <label for="oc-active-project" class="oc-eyebrow d-block mb-1">{{ __('app.active_project') }}</label>
        <select id="oc-active-project" name="project_id" class="form-select form-select-sm oc-project-select" data-oc-autosubmit @disabled($activeProjects->isEmpty())>
            @if ($activeProjects->isEmpty())
                <option>{{ __('app.no_projects_yet') }}</option>
            @else
                <option value="" @selected(! $activeProjectId)>{{ __('app.choose_project') }}</option>
                @foreach ($activeProjects as $p)
                    <option value="{{ $p->id }}" @selected($p->id === $activeProjectId)>{{ $p->code }} – {{ $p->name }}</option>
                @endforeach
            @endif
        </select>
    </form>

    {{-- Empresa atual: o seletor só aparece para quem pertence a mais de uma (RF-007) --}}
    @if (($userOrganizations ?? collect())->count() > 1)
        <form method="POST" action="{{ route('organizations.switch') }}" class="d-none d-md-block">
            @csrf
            <label for="oc-org-switch" class="visually-hidden">{{ __('app.current_organization') }}</label>
            <select id="oc-org-switch" name="organization_id" class="form-select form-select-sm" data-oc-autosubmit>
                @foreach ($userOrganizations as $org)
                    <option value="{{ $org->id }}" @selected($org->id === $currentOrganization?->id)>{{ $org->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <a href="{{ route('notifications.index') }}" class="oc-icon-btn" aria-label="{{ trans_choice('app.notifications_count', $unreadNotifications, ['count' => $unreadNotifications]) }}">
        <i class="bi bi-bell" aria-hidden="true"></i>
        @if ($unreadNotifications > 0)
            <span class="oc-badge-dot">{{ $unreadNotifications > 99 ? '99+' : $unreadNotifications }}</span>
        @endif
    </a>

    <div class="dropdown">
        <a href="#" class="oc-user-chip" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('app.user_menu', ['name' => $currentUser->name]) }}">
            <span class="oc-avatar" aria-hidden="true">{{ $currentUser->initials() }}</span>
            <span class="d-none d-md-inline text-start lh-sm">
                <span class="d-block fw-semibold">{{ $currentUser->name }}</span>
                <small class="text-body-secondary">{{ $currentOrganization?->name }}</small>
            </span>
        </a>
        <div class="dropdown-menu dropdown-menu-end p-2">
            <a class="dropdown-item rounded" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2" aria-hidden="true"></i>{{ __('app.my_profile') }}</a>
            <div class="dropdown-divider"></div>
            <form method="POST" action="{{ route('locale.update') }}" class="px-2 py-1">
                @csrf
                <label for="oc-locale" class="oc-eyebrow d-block mb-1"><i class="bi bi-translate me-1" aria-hidden="true"></i>{{ __('app.language') }}</label>
                <select id="oc-locale" name="locale" class="form-select form-select-sm" data-oc-autosubmit>
                    @foreach (config('app.available_locales') as $code => $name)
                        <option value="{{ $code }}" lang="{{ str_replace('_', '-', $code) }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
                    @endforeach
                </select>
            </form>
            <div class="dropdown-divider"></div>
            <form method="POST" action="{{ route('logout') }}" data-oc-logout>
                @csrf
                <button type="submit" class="dropdown-item rounded text-danger-emphasis-oc"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>{{ __('app.logout') }}</button>
            </form>
        </div>
    </div>
</header>
