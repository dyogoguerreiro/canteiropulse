@php($fmt = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('daily_logs.title_of', ['date' => $fmt::date($log->log_date)]) }}</title>
    {{-- RDO em PDF (etapa 7). O dompdf só entende CSS simples embutido --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; } h2 { font-size: 12px; margin: 12px 0 4px; }
        .muted { color: #6b7280; } p { white-space: pre-wrap; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; } .r { text-align: right; }
        .photo { width: 31%; display: inline-block; margin: 0 1% 6px 0; }
        .photo img { width: 100%; }
    </style>
</head>
<body>
    <div class="muted">{{ $project->organization->name }}</div>
    <h1>{{ __('daily_logs.pdf_title') }} – {{ $fmt::date($log->log_date) }}</h1>
    <div>{{ $project->code }} – {{ $project->name }}</div>
    <table><tr>
        <th>{{ __('daily_logs.fields.weather_morning') }}</th><td>{{ __('daily_logs.weather.'.$log->weather_morning) }}</td>
        <th>{{ __('daily_logs.fields.weather_afternoon') }}</th><td>{{ __('daily_logs.weather.'.$log->weather_afternoon) }}</td>
        <th>{{ __('daily_logs.fields.workable') }}</th><td>{{ $log->workable ? __('app.yes') : __('app.no') }}</td>
    </tr></table>
    <table><tr>
        <td width="50%"><strong>{{ __('daily_logs.fields.workforce') }} ({{ $log->workforceTotal() }})</strong><br>@foreach ($log->workforce as $w){{ $w['role'] }}: {{ $w['count'] }}<br>@endforeach</td>
        <td><strong>{{ __('daily_logs.fields.equipment') }}</strong><br>@foreach ($log->equipment as $e){{ $e['name'] }}: {{ $e['count'] }}<br>@endforeach</td>
    </tr></table>
    <h2>{{ __('daily_logs.fields.services_done') }}</h2><p>{{ $log->services_done }}</p>
    @if ($log->occurrences)<h2>{{ __('daily_logs.fields.occurrences') }}</h2><p>{{ $log->occurrences }}</p>@endif
    @php($images = $log->attachments->filter(fn ($a) => str_starts_with($a->mime, 'image/') && Storage::disk('local')->exists($a->path)))
    @if ($images->isNotEmpty())
        <h2>{{ __('daily_logs.fields.photos') }}</h2>
        @foreach ($images as $photo)
            <div class="photo"><img src="data:{{ $photo->mime }};base64,{{ base64_encode(Storage::disk('local')->get($photo->path)) }}" alt=""></div>
        @endforeach
    @endif
    <p class="muted">{{ __('daily_logs.by', ['name' => $log->creator->name, 'date' => $fmt::dateTime($log->updated_at)]) }}</p>
</body>
</html>
