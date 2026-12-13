@props(['title' => null])
{{-- Layout interno: menu lateral + cabeçalho + conteúdo (ERS 10.1) --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('app.meta_description') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b1220">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
@if (config('app.demo'))
    <div class="oc-demo-banner" role="note">{{ __('app.demo_banner') }}</div>
@endif
<a class="visually-hidden-focusable position-absolute m-2 btn btn-primary" href="#oc-content">{{ __('app.skip_to_content') }}</a>

<div class="oc-shell">
    @include('partials.sidebar')

    <div class="oc-main">
        @include('partials.topbar', ['title' => $title])

        <main id="oc-content" class="oc-content" tabindex="-1">
            {{ $slot }}
        </main>
    </div>
</div>

@include('partials.toasts')
</body>
</html>
