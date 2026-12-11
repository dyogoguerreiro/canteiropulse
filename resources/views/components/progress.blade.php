@props(['value' => 0, 'late' => false])
{{-- Percentual de execução; a largura é aplicada pelo JS (data-width), por causa do CSP --}}
@php($pct = max(0, min(100, (float) $value)))
<div class="d-flex align-items-center gap-2">
    <div class="progress flex-grow-1 oc-progress" role="progressbar" aria-label="{{ __('app.progress') }}" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
        <div @class(['progress-bar', 'bg-danger' => $late, 'bg-success' => ! $late && $pct >= 100]) data-width="{{ $pct }}"></div>
    </div>
    <span class="small fw-semibold text-nowrap">{{ \App\Support\Format::percent($pct, 0) }}</span>
</div>
