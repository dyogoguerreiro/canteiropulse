@php use App\Support\Format; @endphp
{{-- Etapa 7: diários de obra (RDO) --}}
<div class="card"><div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">{{ __('daily_logs.title') }}</h2>
        @can('create', [App\Models\DailyLog::class, $project])
            <a href="{{ route('daily-logs.create', $project) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('daily_logs.new_today') }}</a>
        @endcan
    </div>
    @if ($dailyLogs->isEmpty())
        <p class="text-body-secondary mb-0">{{ __('daily_logs.empty') }}</p>
    @else
        <div class="table-responsive">
            <table class="table oc-table">
                <thead><tr>
                    <th scope="col">{{ __('daily_logs.fields.log_date') }}</th>
                    <th scope="col">{{ __('daily_logs.weather_short') }}</th>
                    <th scope="col" class="text-end">{{ __('daily_logs.fields.workforce') }}</th>
                    <th scope="col">{{ __('daily_logs.fields.services_done') }}</th>
                    <th scope="col" class="text-end"><span class="visually-hidden">{{ __('daily_logs.fields.photos') }}</span><i class="bi bi-camera" aria-hidden="true"></i></th>
                </tr></thead>
                <tbody>
                    @foreach ($dailyLogs as $log)
                        <tr>
                            <td class="text-nowrap"><a href="{{ route('daily-logs.show', $log) }}">{{ Format::date($log->log_date) }}</a>
                                @unless ($log->workable)<span class="badge text-bg-warning ms-1">{{ __('daily_logs.not_workable') }}</span>@endunless</td>
                            <td class="text-nowrap small">{{ __('daily_logs.weather.'.$log->weather_morning) }} / {{ __('daily_logs.weather.'.$log->weather_afternoon) }}</td>
                            <td class="text-end">{{ $log->workforceTotal() }}</td>
                            <td class="min-w-0 small">{{ Str::limit($log->services_done, 140) }}</td>
                            <td class="text-end">{{ $log->attachments_count ?: '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $dailyLogs->links() }}
    @endif
</div></div>
