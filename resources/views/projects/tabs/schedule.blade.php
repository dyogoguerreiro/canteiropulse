@php use App\Support\Format; @endphp
{{-- Etapa 4: cronograma (Gantt em SVG). Etapa 5: linha de base e físico-financeiro --}}
@can('create', [App\Models\Activity::class, $project])
    @if ($hasBudget && ! $scheduleBuilt)
        <div class="card"><div class="card-body p-4">
            <h2 class="h6 mb-1">{{ __('schedule.build_title') }}</h2>
            <p class="small text-body-secondary">{{ __('schedule.build_help') }}</p>
            <form method="POST" action="{{ route('schedule.build', $project) }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-sm-4"><x-form.input name="start_date" type="date" :label="__('schedule.start_date')" :value="($project->start_date ?? today())->toDateString()" required /></div>
                <div class="col-sm-3"><x-form.input name="crew_size" type="number" min="1" max="200" :label="__('schedule.crew_size')" value="4" required /></div>
                <div class="col-sm-2"><x-form.input name="hours_per_day" type="number" min="1" max="24" :label="__('schedule.hours_per_day')" value="8" required /></div>
                <div class="col-sm-3 mb-3"><button class="btn btn-primary w-100"><i class="bi bi-magic me-1" aria-hidden="true"></i>{{ __('schedule.build') }}</button></div>
            </form>
        </div></div>
    @endif
@endcan

@if (isset($scheduleTabs))
    @include('projects.tabs.schedule-nav')
@endif

@if ($scheduleView === 'gantt')
<div class="card"><div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">{{ __('schedule.title') }}</h2>
        <div class="d-flex flex-wrap gap-2">
            @can('create', [App\Models\Activity::class, $project])
                @if ($scheduleActivities->isNotEmpty())
                    <form method="POST" action="{{ route('schedule.recalculate', $project) }}">@csrf
                        <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>{{ __('schedule.recalculate') }}</button>
                    </form>
                @endif
                <a href="{{ route('activities.create', $project) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('activities.new') }}</a>
            @endcan
        </div>
    </div>
    @if ($gantt === null)
        <p class="text-body-secondary mb-0">{{ __('schedule.empty') }}</p>
    @else
        <p class="small text-body-secondary">{{ __('schedule.help') }}</p>
        <div class="oc-gantt-legend small mb-2">
            <span><svg width="14" height="10" aria-hidden="true"><rect class="oc-gantt__bar" width="14" height="10" rx="2"/></svg> {{ __('schedule.legend.planned') }}</span>
            <span><svg width="14" height="10" aria-hidden="true"><rect class="oc-gantt__done" width="14" height="10" rx="2"/></svg> {{ __('schedule.legend.done') }}</span>
            <span><svg width="14" height="10" aria-hidden="true"><rect class="oc-gantt__late" width="14" height="10" rx="2"/></svg> {{ __('schedule.legend.late') }}</span>
            @if (! empty($baselineInfo))<span><svg width="14" height="10" aria-hidden="true"><rect class="oc-gantt__base" y="6" width="14" height="4" rx="1"/></svg> {{ __('schedule.legend.baseline') }}</span>@endif
            <span><svg width="14" height="10" aria-hidden="true"><line class="oc-gantt__today" x1="7" x2="7" y1="0" y2="10"/></svg> {{ __('schedule.legend.today') }}</span>
        </div>
        <div class="table-responsive">
            <table class="table oc-table oc-gantt align-middle">
                <thead><tr>
                    <th scope="col">{{ __('schedule.columns.wbs') }}</th>
                    <th scope="col">{{ __('schedule.columns.activity') }}</th>
                    <th scope="col" class="text-end">{{ __('schedule.columns.duration') }}</th>
                    <th scope="col">{{ __('schedule.columns.start') }}</th>
                    <th scope="col">{{ __('schedule.columns.due') }}</th>
                    <th scope="col" class="text-end">%</th>
                    <th scope="col" class="oc-gantt__cell">
                        <svg width="{{ $gantt['width'] }}" height="18" role="img" aria-label="{{ __('schedule.timeline', ['start' => Format::date($gantt['start']), 'end' => Format::date($gantt['end'])]) }}">
                            @foreach ($gantt['months'] as $m)
                                <line class="oc-gantt__grid" x1="{{ $m['x'] }}" x2="{{ $m['x'] }}" y1="0" y2="18"/>
                                <text class="oc-gantt__label" x="{{ $m['x'] + 3 }}" y="13">{{ $m['label'] }}</text>
                            @endforeach
                        </svg>
                    </th>
                </tr></thead>
                <tbody>
                    @php $stage = false; @endphp
                    @foreach ($gantt['rows'] as $row)
                        @php $a = $row['activity']; @endphp
                        @if ($a->stage !== $stage)
                            @php $stage = $a->stage; @endphp
                            <tr class="oc-budget-group oc-budget-group--1"><th scope="rowgroup" colspan="7">{{ $stage ?: __('schedule.no_stage') }}</th></tr>
                        @endif
                        <tr>
                            <td class="small text-nowrap">{{ $a->wbs }}</td>
                            <td class="oc-gantt__name">
                                <a href="{{ route('activities.show', $a) }}">{{ $a->name }}</a>
                                @if ($a->predecessors->isNotEmpty())
                                    <div class="small text-body-secondary">{{ __('schedule.after') }}: {{ $a->predecessors->map(fn ($p) => $p->wbs ?: Str::limit($p->name, 30))->join(', ') }}</div>
                                @endif
                                @if ($a->planned_value !== null)<div class="small text-body-secondary">{{ Format::money($a->planned_value) }}@if ($a->labor_hours) · {{ __('schedule.labor_hours', ['hours' => Format::number($a->labor_hours, 0)]) }}@endif</div>@endif
                            </td>
                            <td class="text-end text-nowrap">{{ $a->duration() ? trans_choice('schedule.days', $a->duration(), ['count' => $a->duration()]) : '—' }}</td>
                            <td class="text-nowrap">{{ $a->start_date ? Format::date($a->start_date) : '—' }}</td>
                            <td class="text-nowrap @if ($row['late']) text-danger @endif">{{ $a->due_date ? Format::date($a->due_date) : '—' }}
                                @if (($row['baseline']['slip'] ?? 0) > 0)<div class="small text-danger">{{ __('schedule.slip', ['count' => $row['baseline']['slip']]) }}</div>@endif
                            </td>
                            <td class="text-end">{{ Format::number($a->progress, 0) }}</td>
                            <td class="oc-gantt__cell">
                                <svg width="{{ $gantt['width'] }}" height="{{ $gantt['height'] }}" aria-hidden="true">
                                    @foreach ($gantt['months'] as $m)<line class="oc-gantt__grid" x1="{{ $m['x'] }}" x2="{{ $m['x'] }}" y1="0" y2="{{ $gantt['height'] }}"/>@endforeach
                                    @if ($row['baseline'])<rect class="oc-gantt__base" x="{{ $row['baseline']['x'] }}" y="16" width="{{ $row['baseline']['w'] }}" height="4" rx="1"/>@endif
                                    @if ($row['bar'])
                                        <rect class="{{ $row['late'] ? 'oc-gantt__late' : 'oc-gantt__bar' }}" x="{{ $row['bar']['x'] }}" y="3" width="{{ $row['bar']['w'] }}" height="11" rx="2"/>
                                        @if ($row['bar']['done'] > 0)<rect class="oc-gantt__done" x="{{ $row['bar']['x'] }}" y="3" width="{{ $row['bar']['done'] }}" height="11" rx="2"/>@endif
                                    @endif
                                    @if ($gantt['today'] !== null)<line class="oc-gantt__today" x1="{{ $gantt['today'] }}" x2="{{ $gantt['today'] }}" y1="0" y2="{{ $gantt['height'] }}"/>@endif
                                </svg>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div></div>
@endif

@if ($scheduleView === 'curve')
    @include('projects.tabs.schedule-curve')
@endif

@if ($scheduleView === 'engineer')
    @include('projects.tabs.schedule-engineer')
@endif
