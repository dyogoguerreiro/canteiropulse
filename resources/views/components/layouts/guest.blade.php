@props(['title' => null])
{{-- Layout das telas de visitante: login, cadastro e recuperação de senha --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('app.meta_description') }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
@if (config('app.demo'))
    <div class="oc-demo-banner" role="note">{{ __('app.demo_banner') }}</div>
@endif
<main class="oc-auth d-flex flex-column align-items-center justify-content-center p-3 py-5">
    <a href="{{ route('login') }}" class="oc-brand text-center text-decoration-none mb-2">
        <div class="oc-brand__name fs-2"><i class="bi bi-bricks oc-brand__mark" aria-hidden="true"></i> CanteiroPulse</div>
        <div class="oc-brand__tagline">{{ __('app.tagline') }}</div>
    </a>

    <div class="card oc-auth__card">
        <div class="card-body p-4 p-sm-5">
            @if ($title)
                <h1 class="h4 fw-bold mb-4">{{ $title }}</h1>
            @endif

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif

            {{ $slot }}
        </div>
    </div>

    {{-- Idioma também antes do login (RF-145) --}}
    <form method="POST" action="{{ route('locale.update') }}" class="mt-4 d-flex align-items-center gap-2">
        @csrf
        <label for="oc-guest-locale" class="text-body-secondary small"><i class="bi bi-translate" aria-hidden="true"></i> {{ __('app.language') }}</label>
        <select id="oc-guest-locale" name="locale" class="form-select form-select-sm w-auto" data-oc-autosubmit>
            @foreach (config('app.available_locales') as $code => $name)
                <option value="{{ $code }}" lang="{{ str_replace('_', '-', $code) }}" @selected(app()->getLocale() === $code)>{{ $name }}</option>
            @endforeach
        </select>
    </form>
</main>
</body>
</html>
