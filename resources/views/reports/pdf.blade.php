@php($fmt = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('reports.types.'.$type) }}</title>
    {{-- CA-044: relatório em PDF legível. O dompdf só entende CSS simples embutido --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .logo { max-height: 40px; max-width: 160px; margin-bottom: 6px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .r { text-align: right; white-space: nowrap; }
        .summary td { border: none; padding: 2px 16px 2px 0; }
    </style>
</head>
<body>
    @if ($logo = $organization?->logoDataUri())
        <img class="logo" src="{{ $logo }}" alt="">
    @endif
    <div class="muted">{{ $organization?->name }}</div>
    <h1>{{ __('reports.pdf_title', ['name' => __('reports.types.'.$type)]) }}</h1>
    <div>
        {{ Str::ucfirst(__('reports.fields.project_id')) }}: {{ $project ? $project->code.' – '.$project->name : __('app.all') }}
        · {{ __('reports.period') }}: {{ $filters['from'] ? $fmt::date(\Carbon\CarbonImmutable::parse($filters['from'])) : '…' }} {{ __('reports.until') }} {{ $filters['to'] ? $fmt::date(\Carbon\CarbonImmutable::parse($filters['to'])) : '…' }}
        <span class="muted">({{ __('reports.period_by.'.$type) }})</span>
    </div>

    <table class="summary">
        <tr>@foreach ($report['summary'] as [$label, $value])<td>{{ $label }}: <strong>{{ $value }}</strong></td>@endforeach</tr>
    </table>

    @if ($report['rows'] === [])
        <p>{{ __('reports.empty_title') }}</p>
    @else
        <table>
            <thead>
                <tr>@foreach ($report['columns'] as $col)<th @class(['r' => $col['numeric']])>{{ $col['label'] }}</th>@endforeach</tr>
            </thead>
            <tbody>
                @foreach ($report['rows'] as $row)
                    <tr>@foreach ($report['columns'] as $col)<td @class(['r' => $col['numeric']])>{{ $row[$col['key']] }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table>
        @if ($report['truncated'])<p class="muted">{{ __('reports.truncated', ['limit' => App\Services\Reports\ReportService::LIMIT]) }}</p>@endif
    @endif

    <p class="muted">{{ __('reports.pdf_generated', ['date' => $fmt::dateTime(now())]) }}</p>
</body>
</html>
