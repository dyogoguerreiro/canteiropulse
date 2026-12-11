@php use App\Support\Format; @endphp
{{-- Etapa 5: cronograma físico-financeiro e curva S (SVG desenhado no servidor) --}}
@if ($financial === null)
    <div class="card"><div class="card-body p-4 text-body-secondary">{{ __('schedule.curve.empty') }}</div></div>
@else
    <div class="card"><div class="card-body p-4">
        <h2 class="h5 fw-bold mb-1">{{ __('schedule.curve.title') }}</h2>
        <p class="small text-body-secondary">{{ __('schedule.curve.help', ['reference' => Format::money($financial['reference'])]) }}</p>
        <div class="row g-2 mb-3">
            <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('schedule.curve.reference') }}</div><div class="fw-bold">{{ Format::money($financial['reference']) }}</div></div></div>
            <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('schedule.curve.series.planned') }}</div><div class="fw-bold">{{ Format::money($financial['totals']['planned']) }}</div></div></div>
            <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('schedule.curve.series.done') }}</div><div class="fw-bold">{{ Format::money($financial['totals']['done']) }}</div></div></div>
            <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('schedule.curve.series.measured') }}</div><div class="fw-bold">{{ Format::money($financial['totals']['measured']) }}</div></div></div>
        </div>
        <svg class="oc-curve" viewBox="0 0 {{ $curve['width'] }} {{ $curve['height'] }}" role="img" aria-labelledby="curve-title">
            <title id="curve-title">{{ __('schedule.curve.chart_label') }}</title>
            @foreach ($curve['ticks'] as $t)
                <line class="oc-curve__axis" x1="{{ $curve['left'] }}" x2="{{ $curve['right'] }}" y1="{{ $t['y'] }}" y2="{{ $t['y'] }}"/>
                <text class="oc-curve__label" x="{{ $curve['left'] - 6 }}" y="{{ $t['y'] + 4 }}" text-anchor="end">{{ $t['label'] }}</text>
            @endforeach
            @foreach ($curve['labels'] as $l)
                <text class="oc-curve__label" x="{{ $l['x'] }}" y="{{ $curve['bottom'] + 18 }}" text-anchor="middle">{{ $l['label'] }}</text>
            @endforeach
            @foreach (['baseline', 'planned', 'done', 'measured'] as $key)
                @if (count($curve['series'][$key]) > 1)
                    <polyline class="oc-curve__line oc-curve__line--{{ $key }}" points="{{ collect($curve['series'][$key])->map(fn ($p) => $p['x'].','.$p['y'])->join(' ') }}"/>
                @endif
                @if (in_array($key, ['done', 'measured'], true) && $curve['series'][$key] !== [])
                    @php $lastPoint = last($curve['series'][$key]); @endphp
                    <circle class="oc-curve__dot--{{ $key }}" cx="{{ $lastPoint['x'] }}" cy="{{ $lastPoint['y'] }}" r="4"/>
                @endif
            @endforeach
        </svg>
        <div class="oc-gantt-legend small mt-2">
            @foreach (['baseline', 'planned', 'done', 'measured'] as $key)
                @continue($key === 'baseline' && ! $financial['baseline'])
                <span><svg width="22" height="10" aria-hidden="true"><line class="oc-curve__line oc-curve__line--{{ $key }}" x1="0" x2="22" y1="5" y2="5"/></svg> {{ __('schedule.curve.series.'.$key) }}</span>
            @endforeach
        </div>
    </div></div>

    <div class="card"><div class="card-body p-4">
        <h2 class="h6 mb-3">{{ __('schedule.curve.table_title') }}</h2>
        <div class="table-responsive">
            <table class="table oc-table">
                <thead><tr>
                    <th scope="col">{{ __('schedule.curve.month') }}</th>
                    @foreach (['baseline', 'planned', 'done', 'measured'] as $key)
                        @continue($key === 'baseline' && ! $financial['baseline'])
                        <th scope="col" class="text-end">{{ __('schedule.curve.series.'.$key) }}</th>
                        <th scope="col" class="text-end">{{ __('schedule.curve.accumulated') }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach ($financial['rows'] as $row)
                        <tr>
                            <th scope="row" class="text-nowrap">{{ Str::ucfirst($row['month']->translatedFormat('F/Y')) }}</th>
                            @foreach (['baseline', 'planned', 'done', 'measured'] as $key)
                                @continue($key === 'baseline' && ! $financial['baseline'])
                                @if ($row[$key] === null || (in_array($key, ['done', 'measured'], true) && $row['future']))
                                    <td class="text-end">—</td><td class="text-end">—</td>
                                @else
                                    <td class="text-end text-nowrap">{{ Format::money($row[$key]['month']) }}</td>
                                    <td class="text-end text-nowrap small">{{ Format::money($row[$key]['acc']) }}<br><span class="text-body-secondary">{{ Format::number($row[$key]['pct'], 1) }}%</span></td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div></div>
@endif
