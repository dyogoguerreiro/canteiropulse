{{-- Etapa 5: Gantt × físico-financeiro e a linha de base atual --}}
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav nav-pills oc-tabs">
        <li class="nav-item"><a @class(['nav-link', 'active' => $scheduleView === 'gantt']) href="{{ route('projects.show', [$project, 'tab' => 'schedule']) }}" @if ($scheduleView === 'gantt') aria-current="page" @endif><i class="bi bi-bar-chart-steps me-1" aria-hidden="true"></i>{{ __('schedule.views.gantt') }}</a></li>
        <li class="nav-item"><a @class(['nav-link', 'active' => $scheduleView === 'curve']) href="{{ route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'curve']) }}" @if ($scheduleView === 'curve') aria-current="page" @endif><i class="bi bi-graph-up me-1" aria-hidden="true"></i>{{ __('schedule.views.curve') }}</a></li>
        <li class="nav-item"><a @class(['nav-link', 'active' => $scheduleView === 'engineer']) href="{{ route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']) }}" @if ($scheduleView === 'engineer') aria-current="page" @endif><i class="bi bi-table me-1" aria-hidden="true"></i>{{ __('schedule.views.engineer') }}</a></li>
    </ul>
    <div class="d-flex flex-wrap align-items-center gap-2 small">
        @if ($baselineInfo)
            <span class="text-body-secondary">{{ __('schedule.baseline.current', ['number' => $baselineInfo->number, 'name' => $baselineInfo->name, 'date' => App\Support\Format::date($baselineInfo->created_at)]) }}</span>
        @else
            <span class="text-body-secondary">{{ __('schedule.baseline.none') }}</span>
        @endif
        @can('create', [App\Models\Activity::class, $project])
            <form method="POST" action="{{ route('schedule.baselines.store', $project) }}" class="d-flex gap-1" data-oc-confirm="{{ __('schedule.baseline.confirm') }}">
                @csrf
                <label for="baseline_name" class="visually-hidden">{{ __('schedule.baseline.name') }}</label>
                <input type="text" id="baseline_name" name="name" class="form-control form-control-sm" maxlength="100" required value="{{ __('schedule.baseline.default_name', ['number' => ($baselineInfo->number ?? 0) + 1]) }}">
                <button class="btn btn-outline-secondary btn-sm text-nowrap"><i class="bi bi-bookmark-check me-1" aria-hidden="true"></i>{{ __('schedule.baseline.save') }}</button>
            </form>
        @endcan
    </div>
</div>
@error('name')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
