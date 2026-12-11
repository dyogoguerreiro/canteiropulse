@php use App\Support\Format; @endphp
<x-layouts.app :title="__('daily_logs.title_of', ['date' => Format::date($log->log_date)])">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'daily_logs']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ __('daily_logs.title_of', ['date' => Format::date($log->log_date)]) }}</h1>
        <div class="oc-page-header__meta">{{ __('daily_logs.by', ['name' => $log->creator->name, 'date' => Format::dateTime($log->updated_at)]) }}</div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        @can('update', $log)
            <a href="{{ route('daily-logs.create', [$project, 'date' => $log->log_date->toDateString()]) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('daily_logs.edit') }}</a>
        @endcan
        <a href="{{ route('daily-logs.pdf', $log) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i>{{ __('daily_logs.pdf') }}</a>
    </div>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card"><div class="card-body p-4">
                <dl class="row mb-0">
                    <dt class="col-sm-4">{{ Str::ucfirst(__('daily_logs.fields.weather_morning')) }}</dt><dd class="col-sm-8">{{ __('daily_logs.weather.'.$log->weather_morning) }}</dd>
                    <dt class="col-sm-4">{{ Str::ucfirst(__('daily_logs.fields.weather_afternoon')) }}</dt><dd class="col-sm-8">{{ __('daily_logs.weather.'.$log->weather_afternoon) }}</dd>
                    <dt class="col-sm-4">{{ Str::ucfirst(__('daily_logs.fields.workable')) }}</dt><dd class="col-sm-8">{{ $log->workable ? __('app.yes') : __('app.no') }}</dd>
                </dl>
                <h2 class="h6 mt-3">{{ Str::ucfirst(__('daily_logs.fields.services_done')) }}</h2>
                <p class="oc-prewrap">{{ $log->services_done }}</p>
                @if ($log->occurrences)
                    <h2 class="h6">{{ Str::ucfirst(__('daily_logs.fields.occurrences')) }}</h2>
                    <p class="oc-prewrap">{{ $log->occurrences }}</p>
                @endif
                @if ($log->attachments->isNotEmpty())
                    <h2 class="h6">{{ Str::ucfirst(__('daily_logs.fields.photos')) }}</h2>
                    <div class="row g-2">
                        @foreach ($log->attachments as $photo)
                            <div class="col-6 col-md-4"><a href="{{ route('attachments.show', $photo) }}" target="_blank" rel="noopener"><img src="{{ route('attachments.show', $photo) }}" alt="{{ $photo->original_name }}" class="img-fluid rounded" loading="lazy"></a></div>
                        @endforeach
                    </div>
                @endif
            </div></div>
        </div>
        <div class="col-xl-4">
            <div class="card"><div class="card-body p-4">
                <h2 class="h6">{{ Str::ucfirst(__('daily_logs.fields.workforce')) }} ({{ $log->workforceTotal() }})</h2>
                <ul class="list-unstyled small mb-3">@forelse ($log->workforce as $w)<li class="d-flex justify-content-between"><span>{{ $w['role'] }}</span><strong>{{ $w['count'] }}</strong></li>@empty<li class="text-body-secondary">—</li>@endforelse</ul>
                <h2 class="h6">{{ Str::ucfirst(__('daily_logs.fields.equipment')) }}</h2>
                <ul class="list-unstyled small mb-0">@forelse ($log->equipment as $e)<li class="d-flex justify-content-between"><span>{{ $e['name'] }}</span><strong>{{ $e['count'] }}</strong></li>@empty<li class="text-body-secondary">—</li>@endforelse</ul>
            </div></div>
        </div>
    </div>
</x-layouts.app>
