<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('site.meta') }}">
    <meta name="theme-color" content="#0b1220">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>CanteiroPulse · {{ __('site.headline_short') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="oc-site">
{{-- Etapa 8: página de apresentação do produto (só roda localmente até a conta do programa existir) --}}
<header class="oc-site__nav">
    <div class="container d-flex justify-content-between align-items-center py-3">
        <a href="{{ url('/') }}" class="oc-brand text-decoration-none"><span class="oc-brand__name fs-4"><i class="bi bi-bricks oc-brand__mark" aria-hidden="true"></i> CanteiroPulse</span></a>
        <nav class="d-flex gap-2" aria-label="{{ __('site.nav') }}">
            <a href="{{ route('login') }}" class="btn btn-outline-secondary btn-sm">{{ __('site.login') }}</a>
            <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('site.start') }}</a>
        </nav>
    </div>
</header>
<main id="oc-content">
    <section class="container py-5 oc-site__hero">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <div class="oc-eyebrow mb-2">{{ __('site.eyebrow') }}</div>
                <h1 class="display-5 fw-bold mb-3">{{ __('site.headline') }}</h1>
                <p class="lead text-body-secondary mb-4">{{ __('site.lead') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('register') }}" class="btn btn-primary btn-lg">{{ __('site.cta') }}</a>
                    <a href="#fluxo" class="btn btn-outline-secondary btn-lg">{{ __('site.how') }}</a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card"><div class="card-body p-4">
                    <div class="oc-eyebrow mb-3">{{ __('site.sample_title') }}</div>
                    @foreach (__('site.sample') as [$label, $value])
                        <div class="d-flex justify-content-between border-bottom py-2"><span class="text-body-secondary">{{ $label }}</span><strong>{{ $value }}</strong></div>
                    @endforeach
                </div></div>
            </div>
        </div>
    </section>

    <section id="fluxo" class="container py-5">
        <h2 class="h3 fw-bold mb-4">{{ __('site.flow_title') }}</h2>
        <ol class="row g-3 list-unstyled oc-site__steps">
            @foreach (__('site.flow') as $i => [$icon, $title, $text])
                <li class="col-md-6 col-xl-4"><div class="card h-100"><div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-2"><span class="oc-site__step">{{ $i + 1 }}</span><i class="bi {{ $icon }} fs-4 text-primary" aria-hidden="true"></i></div>
                    <h3 class="h6 fw-bold">{{ $title }}</h3>
                    <p class="small text-body-secondary mb-0">{{ $text }}</p>
                </div></div></li>
            @endforeach
        </ol>
    </section>

    <section class="container py-5">
        <h2 class="h3 fw-bold mb-4">{{ __('site.features_title') }}</h2>
        <div class="row g-3">
            @foreach (__('site.features') as [$icon, $title, $text])
                <div class="col-sm-6 col-lg-3"><div class="h-100 p-3 rounded-3 oc-site__feature">
                    <i class="bi {{ $icon }} fs-3 text-primary" aria-hidden="true"></i>
                    <h3 class="h6 fw-bold mt-2">{{ $title }}</h3>
                    <p class="small text-body-secondary mb-0">{{ $text }}</p>
                </div></div>
            @endforeach
        </div>
    </section>

    <section class="container py-5 text-center">
        <h2 class="h3 fw-bold">{{ __('site.final_title') }}</h2>
        <p class="text-body-secondary">{{ __('site.final_text') }}</p>
        <a href="{{ route('register') }}" class="btn btn-primary btn-lg">{{ __('site.cta') }}</a>
    </section>
</main>
<footer class="container py-4 small text-body-secondary border-top">© {{ date('Y') }} CanteiroPulse · {{ __('site.footer') }}</footer>
</body>
</html>
