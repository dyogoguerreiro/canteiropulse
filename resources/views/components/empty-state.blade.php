@props(['icon' => 'bi-inbox', 'title', 'text' => null])
{{-- Estado vazio: explica o que falta e oferece a próxima ação (ERS 10.3) --}}
<div class="text-center py-5 px-3">
    <span class="oc-kpi__icon mb-3 fs-4"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>
    <h2 class="h6 fw-bold">{{ $title }}</h2>
    @if ($text)<p class="text-body-secondary small mb-3">{{ $text }}</p>@endif
    {{ $slot }}
</div>
