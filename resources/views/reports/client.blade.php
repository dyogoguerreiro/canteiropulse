@php($fmt = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('client_report.title') }} – {{ $project->code }}</title>
    {{-- Relatório ao cliente (etapa 8). O dompdf só entende CSS simples embutido --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin: 0 0 2px; } h2 { font-size: 12px; margin: 14px 0 4px; color: #1e3a8a; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; } .r { text-align: right; }
        .kpi td { border: 0; background: #f3f4f6; text-align: center; padding: 8px; width: 25%; }
        .kpi strong { font-size: 15px; display: block; }
        .bar { background: #e5e7eb; height: 8px; width: 100%; } .bar div { background: #22c55e; height: 8px; }
        .photo { width: 31%; display: inline-block; margin: 0 1% 6px 0; } .photo img { width: 100%; }
    </style>
</head>
<body>
    <div class="muted">{{ $project->organization->name }} · {{ __('client_report.issued', ['date' => $fmt::date($today)]) }}</div>
    <h1>{{ __('client_report.title') }}</h1>
    <div><strong>{{ $project->code }} – {{ $project->name }}</strong> @if ($project->city)· {{ $project->city }}/{{ $project->state }}@endif</div>
    @if ($project->client_name)<div>{{ __('client_report.client') }}: {{ $project->client_name }}</div>@endif
    @if ($project->technicalManager)<div>{{ __('client_report.manager') }}: {{ $project->technicalManager->name }}</div>@endif

    <table class="kpi" cellspacing="6"><tr>
        <td>{{ __('client_report.progress') }}<strong>{{ $fmt::number($progress, 1) }}%</strong></td>
        <td>{{ __('client_report.planned') }}<strong>{{ $planned_pct !== null ? $fmt::number($planned_pct, 1).'%' : '—' }}</strong></td>
        <td>{{ __('client_report.measured') }}<strong>{{ $fmt::money($measured) }}</strong></td>
        <td>{{ __('client_report.late') }}<strong>{{ $late }}</strong></td>
    </tr></table>

    @if ($stages->isNotEmpty())
        <h2>{{ __('client_report.stages') }}</h2>
        <table>
            <thead><tr><th>{{ __('client_report.stage') }}</th><th>{{ __('client_report.period') }}</th><th class="r">{{ __('client_report.value') }}</th><th width="30%">{{ __('client_report.progress') }}</th></tr></thead>
            <tbody>
                @foreach ($stages as $s)
                    <tr>
                        <td>{{ $s['stage'] }}</td>
                        <td>{{ $s['start'] ? $fmt::date($s['start']) : '—' }} – {{ $s['due'] ? $fmt::date($s['due']) : '—' }}</td>
                        <td class="r">{{ $fmt::money($s['value']) }}</td>
                        <td><div class="bar"><div style="width: {{ min(100, $s['progress']) }}%"></div></div>{{ $fmt::number($s['progress'], 1) }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($financial)
        <h2>{{ __('client_report.curve') }}</h2>
        <table>
            <thead><tr><th>{{ __('schedule.curve.month') }}</th>
                @if ($financial['baseline'])<th class="r">{{ __('schedule.curve.series.baseline') }}</th>@endif
                <th class="r">{{ __('schedule.curve.series.planned') }}</th><th class="r">{{ __('schedule.curve.series.done') }}</th><th class="r">{{ __('schedule.curve.series.measured') }}</th></tr></thead>
            <tbody>
                @foreach ($financial['rows'] as $row)
                    <tr>
                        <td>{{ Str::ucfirst($row['month']->translatedFormat('M/Y')) }}</td>
                        @if ($financial['baseline'])<td class="r">{{ $fmt::number($row['baseline']['pct'], 1) }}%</td>@endif
                        <td class="r">{{ $fmt::number($row['planned']['pct'], 1) }}%</td>
                        <td class="r">{{ $row['future'] ? '—' : $fmt::number($row['done']['pct'], 1).'%' }}</td>
                        <td class="r">{{ $row['future'] ? '—' : $fmt::number($row['measured']['pct'], 1).'%' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="muted">{{ __('client_report.curve_note') }}</div>
    @endif

    @if ($measurements->isNotEmpty())
        <h2>{{ __('client_report.measurements') }}</h2>
        <table>
            <thead><tr><th>{{ __('measurements.fields.number') }}</th><th>{{ __('measurements.fields.period') }}</th><th class="r">{{ __('measurements.fields.total') }}</th></tr></thead>
            <tbody>@foreach ($measurements as $m)<tr><td>{{ $m->number }}</td><td>{{ $fmt::date($m->period_start) }} – {{ $fmt::date($m->period_end) }}</td><td class="r">{{ $fmt::money($m->total) }}</td></tr>@endforeach</tbody>
        </table>
    @endif

    @if ($logs->isNotEmpty())
        <h2>{{ __('client_report.daily_logs') }}</h2>
        <table>
            <thead><tr><th>{{ __('daily_logs.fields.log_date') }}</th><th>{{ __('daily_logs.weather_short') }}</th><th class="r">{{ __('daily_logs.fields.workforce') }}</th><th>{{ __('daily_logs.fields.services_done') }}</th></tr></thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr><td>{{ $fmt::date($log->log_date) }}</td><td>{{ __('daily_logs.weather.'.$log->weather_morning) }} / {{ __('daily_logs.weather.'.$log->weather_afternoon) }}</td>
                        <td class="r">{{ $log->workforceTotal() }}</td><td>{{ Str::limit($log->services_done, 220) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @php($images = $photos->filter(fn ($a) => Storage::disk('local')->exists($a->path)))
    @if ($images->isNotEmpty())
        <h2>{{ __('client_report.photos') }}</h2>
        @foreach ($images as $photo)
            <div class="photo"><img src="data:{{ $photo->mime }};base64,{{ base64_encode(Storage::disk('local')->get($photo->path)) }}" alt=""></div>
        @endforeach
    @endif
</body>
</html>
