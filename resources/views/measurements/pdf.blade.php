@php($fmt = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('measurements.number', ['number' => $measurement->number]) }}</title>
    {{-- Boletim de medição (etapa 6). O dompdf só entende CSS simples embutido --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .r { text-align: right; }
        .total td { font-weight: bold; }
        .sign { margin-top: 40px; width: 100%; }
        .sign td { border: 0; border-top: 1px solid #6b7280; width: 45%; text-align: center; padding-top: 4px; }
        .sign td.gap { border: 0; width: 10%; }
    </style>
</head>
<body>
    <div class="muted">{{ $project->organization->name }}</div>
    <h1>{{ __('measurements.pdf_title') }} {{ __('measurements.number', ['number' => $measurement->number]) }}</h1>
    <div>{{ $project->code }} – {{ $project->name }} @if ($project->city)({{ $project->city }}/{{ $project->state }})@endif</div>
    <div>{{ __('measurements.fields.period') }}: {{ $fmt::date($measurement->period_start) }} – {{ $fmt::date($measurement->period_end) }}
        · {{ __('measurements.fields.status') }}: {{ __('measurements.status.'.$measurement->status) }}</div>
    @if ($measurement->notes)<div class="muted">{{ $measurement->notes }}</div>@endif
    <table>
        <thead><tr>
            <th>{{ __('schedule.columns.wbs') }}</th><th>{{ __('schedule.columns.activity') }}</th>
            <th class="r">{{ __('measurements.fields.planned_value') }}</th><th class="r">{{ __('measurements.fields.previous') }}</th>
            <th class="r">{{ __('measurements.fields.accumulated_percent') }}</th><th class="r">{{ __('measurements.fields.amount') }}</th>
        </tr></thead>
        <tbody>
            @foreach ($measurement->items as $item)
                <tr>
                    <td>{{ $item->activity->wbs }}</td><td>{{ $item->activity->name }}</td>
                    <td class="r">{{ $fmt::money($item->planned_value) }}</td><td class="r">{{ $fmt::number($item->previous_percent, 2) }}%</td>
                    <td class="r">{{ $fmt::number($item->accumulated_percent, 2) }}%</td><td class="r">{{ $fmt::money($item->amount) }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="5" class="r">{{ __('measurements.fields.total') }}</td><td class="r">{{ $fmt::money($measurement->total) }}</td></tr>
        </tbody>
    </table>
    <table class="sign"><tr><td>{{ __('measurements.sign_contractor') }}</td><td class="gap"></td><td>{{ __('measurements.sign_client') }}</td></tr></table>
</body>
</html>
