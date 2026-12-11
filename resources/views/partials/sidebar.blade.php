{{-- Menu lateral: fixo no computador, offcanvas no celular (RNF-019 a RNF-021) --}}
<aside id="oc-sidebar" class="offcanvas-lg offcanvas-start oc-sidebar" tabindex="-1" aria-label="{{ __('app.main_menu') }}">
    <div class="d-flex align-items-start justify-content-between">
        <a href="{{ route('dashboard') }}" class="oc-brand d-block text-decoration-none">
            <div class="oc-brand__name"><i class="bi bi-bricks oc-brand__mark" aria-hidden="true"></i> <span class="oc-brand__text">CanteiroPulse</span></div>
            <div class="oc-brand__tagline oc-brand__text">{{ __('app.tagline') }}</div>
        </a>
        <button type="button" class="btn-close d-lg-none m-3" data-bs-dismiss="offcanvas" data-bs-target="#oc-sidebar" aria-label="{{ __('app.close') }}"></button>
    </div>

    <nav class="nav flex-column oc-nav">
        @foreach ($navigation as $item)
            @if ($item['url'])
                <a href="{{ $item['url'] }}" class="nav-link @if ($item['active']) active @endif"
                   @if ($item['active']) aria-current="page" @endif title="{{ __('app.nav.'.$item['key']) }}">
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    <span class="oc-nav__label">{{ __('app.nav.'.$item['key']) }}</span>
                </a>
            @else
                {{-- Módulo ainda não construído nesta fase --}}
                <span class="nav-link disabled" aria-disabled="true" title="{{ __('app.coming_soon') }}">
                    <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    <span class="oc-nav__label">{{ __('app.nav.'.$item['key']) }}</span>
                </span>
            @endif
        @endforeach
    </nav>
</aside>
