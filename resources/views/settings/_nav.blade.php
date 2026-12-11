{{-- Abas das configurações --}}
<nav aria-label="{{ __('app.nav.settings') }}" class="mb-4">
    <ul class="nav nav-pills oc-tabs">
        @foreach (['settings.index' => ['bi-building', 'company'], 'settings.roles' => ['bi-shield-check', 'roles'], 'settings.audit' => ['bi-journal-text', 'audit']] as $route => [$icon, $key])
            <li class="nav-item">
                <a @class(['nav-link', 'active' => request()->routeIs($route)]) href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif>
                    <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ __('settings.tabs.'.$key) }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
