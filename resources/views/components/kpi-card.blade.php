@props(['label', 'value', 'icon', 'tone' => 'primary', 'hint' => null, 'series' => []])
{{-- Cartão de indicador: rótulo em maiúsculas, número grande e situação colorida (TCC 4.4).
     O mini gráfico (sparkline) só aparece quando há série de dados reais. --}}
<div {{ $attributes->class(['card oc-kpi']) }}>
    <div class="d-flex justify-content-between align-items-start gap-3">
        <div>
            <div class="oc-eyebrow mb-2">{{ $label }}</div>
            <div class="oc-kpi__value">{{ $value }}</div>
        </div>
        <span class="oc-kpi__icon oc-kpi__icon--{{ $tone }}" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
    </div>
    @if ($hint)
        <div class="oc-kpi__hint mt-2 text-body-secondary">{{ $hint }}</div>
    @endif
    @if (count($series) > 1)
        <canvas class="oc-kpi__spark mt-2" data-oc-spark="{{ json_encode($series) }}" data-tone="{{ $tone }}" aria-hidden="true"></canvas>
    @endif
</div>
