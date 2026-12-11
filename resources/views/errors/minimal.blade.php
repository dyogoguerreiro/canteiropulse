{{-- Páginas de erro próprias, sem detalhes técnicos (OWASP A02/A05). Usada por 403, 404, 419, 429, 500 e 503. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss'])
</head>
<body>
<main class="oc-auth d-flex flex-column align-items-center justify-content-center text-center p-4">
    <div class="oc-brand__name mb-4"><i class="bi bi-bricks oc-brand__mark" aria-hidden="true"></i> CanteiroPulse</div>
    <div class="display-3 fw-bold">@yield('code')</div>
    <h1 class="h4 text-body-secondary mt-2 mb-4">@yield('message')</h1>
    <a href="{{ url('/') }}" class="btn btn-primary"><i class="bi bi-house me-1" aria-hidden="true"></i>{{ __('app.back_home') }}</a>
</main>
</body>
</html>
