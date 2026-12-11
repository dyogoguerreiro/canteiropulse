<x-layouts.app :title="__('app.nav.dashboard')">
    {{-- Cabeçalho da página no estilo da referência visual --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('dashboard.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ $organization->name }}</h1>
            <div class="oc-page-header__meta">
                {{ $organization->person_type->label() }}
                · {{ __('dashboard.today', ['date' => \App\Support\Format::date(now())]) }}
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="oc-status oc-status--success"><i class="bi bi-circle-fill small" aria-hidden="true"></i> {{ __('dashboard.status_active') }}</span>
            @can('create', App\Models\Project::class)
                <a href="{{ route('projects.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('dashboard.new_project') }}
                </a>
            @endcan
        </div>
    </div>

    {{-- Indicadores (RF-118 a RF-126) --}}
    <h2 class="visually-hidden">{{ __('dashboard.indicators') }}</h2>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
        @foreach ($kpis as $kpi)
            <div class="col">
                <x-kpi-card
                    :label="__('dashboard.kpi.'.$kpi['key'])"
                    :value="\App\Support\Format::number($kpi['value'], 0)"
                    :icon="$kpi['icon']"
                    :tone="$kpi['tone']"
                    :series="$kpi['series']"
                    :hint="$kpi['value'] === 0 ? __('dashboard.kpi_empty') : null" />
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            @if ($kpis[0]['value'] === 0)
                <div class="card h-100">
                    <div class="card-body p-4 d-flex flex-column align-items-center justify-content-center text-center py-5">
                        <span class="oc-kpi__icon mb-3 fs-3"><i class="bi bi-buildings" aria-hidden="true"></i></span>
                        <h2 class="h5 fw-bold">{{ __('dashboard.empty_title') }}</h2>
                        <p class="text-body-secondary mb-0 mx-auto">{{ __('dashboard.empty_text') }}</p>
                    </div>
                </div>
            @else
                <div class="d-flex flex-column gap-3 h-100">
                    {{-- RN-016: atrasadas mais antigas primeiro --}}
                    <div class="card">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h2 class="h5 fw-bold mb-0">{{ __('dashboard.late_activities') }}</h2>
                                <a href="{{ route('activities.index', ['late' => 1]) }}" class="small">{{ __('dashboard.see_all') }}</a>
                            </div>
                            @forelse ($lateActivities as $activity)
                                <div class="d-flex justify-content-between gap-3 py-2 border-top">
                                    <div class="min-w-0">
                                        <a href="{{ route('activities.show', $activity) }}" class="fw-semibold d-block text-truncate">{{ $activity->name }}</a>
                                        <span class="small text-body-secondary">{{ $activity->project->code }} · {{ $activity->responsible?->name ?? __('app.unassigned') }}</span>
                                    </div>
                                    <span class="oc-late small text-nowrap">{{ \App\Support\Format::date($activity->due_date) }}</span>
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0"><i class="bi bi-check-circle me-1 text-success-emphasis-oc" aria-hidden="true"></i>{{ __('dashboard.no_late') }}</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="card flex-grow-1">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h2 class="h5 fw-bold mb-0">{{ __('dashboard.urgent_issues') }}</h2>
                                <a href="{{ route('issues.index') }}" class="small">{{ __('dashboard.see_all') }}</a>
                            </div>
                            @forelse ($urgentIssues as $issue)
                                <div class="d-flex justify-content-between align-items-center gap-3 py-2 border-top">
                                    <div class="min-w-0">
                                        <a href="{{ route('issues.show', $issue) }}" class="fw-semibold d-block text-truncate">{{ $issue->title }}</a>
                                        <span class="small text-body-secondary">{{ $issue->project->code }} · {{ $issue->status->label() }}</span>
                                    </div>
                                    <x-status :value="$issue->priority" class="oc-status--sm flex-shrink-0" />
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">{{ __('dashboard.no_issues') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endif
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1">{{ __('dashboard.onboarding_title') }}</h2>
                    <p class="text-body-secondary small">{{ __('dashboard.onboarding_text') }}</p>
                    <ul class="list-unstyled oc-steps mb-0">
                        @foreach ($onboarding as $step)
                            <li class="d-flex gap-3 align-items-start py-2 border-top">
                                <i class="bi {{ $step['done'] ? 'bi-check-circle-fill oc-step-done' : 'bi-circle text-body-secondary' }} fs-5" aria-hidden="true"></i>
                                <div>
                                    <div class="fw-semibold">{{ __('dashboard.steps.'.$step['key'].'.title') }}</div>
                                    <div class="small text-body-secondary">{{ __('dashboard.steps.'.$step['key'].'.text') }}</div>
                                    <span class="visually-hidden">{{ $step['done'] ? __('dashboard.done') : __('dashboard.pending') }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
