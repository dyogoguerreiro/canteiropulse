<x-layouts.app :title="$project->name">
    {{-- Cabeçalho da obra no estilo da referência visual --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow">{{ __('projects.eyebrow_show', ['code' => $project->code]) }}</div>
            <h1 class="oc-page-header__title text-break">{{ $project->name }}</h1>
            <div class="oc-page-header__meta">
                <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $project->city }}/{{ $project->state }}
                · {{ \App\Support\Format::date($project->start_date) }} – {{ \App\Support\Format::date($project->expected_end_date) }}
                @if ($project->technicalManager) · {{ $project->technicalManager->name }} @endif
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-status :value="$project->status" />
            @if ($project->isArchived())
                <span class="oc-status oc-status--secondary"><i class="bi bi-archive" aria-hidden="true"></i>{{ __('projects.archived_badge') }}</span>
            @endif
            @can('update', $project)
                <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.edit') }}</a>
            @endcan
            @can('archive', $project)
                @if ($project->isArchived())
                    <form method="POST" action="{{ route('projects.unarchive', $project) }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up me-1" aria-hidden="true"></i>{{ __('projects.unarchive') }}</button>
                    </form>
                @elseif ($project->status->canBeArchived())
                    <form method="POST" action="{{ route('projects.archive', $project) }}" data-oc-confirm="{{ __('projects.confirm_archive') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-archive me-1" aria-hidden="true"></i>{{ __('projects.archive') }}</button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    {{-- Abas em pílula (TCC 4.4). Cada aba só aparece para quem tem a permissão --}}
    @php
        $tabs = ['overview' => ['bi-grid', null], 'activities' => ['bi-list-check', null], 'schedule' => ['bi-bar-chart-steps', null], 'measurements' => ['bi-rulers', 'measurements.view'], 'daily_logs' => ['bi-journal-text', 'daily_logs.view'], 'issues' => ['bi-exclamation-triangle', null],
            'materials' => ['bi-box-seam', 'quotations.view'], 'quotations' => ['bi-cart3', 'quotations.view'], 'budget' => ['bi-file-earmark-spreadsheet', 'budgets.view'], 'costs' => ['bi-cash-coin', 'expenses.view'],
            'team' => ['bi-people', null], 'files' => ['bi-paperclip', null]];
    @endphp
    <nav aria-label="{{ __('projects.tabs_label') }}" class="mb-4">
        <ul class="nav nav-pills oc-tabs">
            @foreach ($tabs as $key => [$icon, $permission])
                @continue($permission && ! auth()->user()->can($permission))
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => $tab === $key]) href="{{ route('projects.show', [$project, 'tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif>
                        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ __('projects.tabs.'.$key) }}
                    </a>
                </li>
            @endforeach
            @can('reports.view')
                {{-- RF-127 a RF-134: relatórios já filtrados por esta obra --}}
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('reports.index', ['type' => 'activities', 'project_id' => $project->id]) }}">
                        <i class="bi bi-file-earmark-bar-graph me-1" aria-hidden="true"></i>{{ __('projects.tabs.reports') }}
                    </a>
                </li>
                {{-- Etapa 8: relatório para o cliente em PDF --}}
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('projects.client-report', $project) }}">
                        <i class="bi bi-file-earmark-person me-1" aria-hidden="true"></i>{{ __('client_report.link') }}
                    </a>
                </li>
            @endcan
        </ul>
    </nav>

    {{-- Indicadores da obra, calculados no banco --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col"><x-kpi-card :label="__('projects.kpi.progress')" :value="\App\Support\Format::percent($summary['progress'], 0)" icon="bi-speedometer2" tone="primary" /></div>
        <div class="col"><x-kpi-card :label="__('projects.kpi.activities')" :value="\App\Support\Format::number($summary['activities'], 0)" icon="bi-list-check" tone="primary" /></div>
        <div class="col"><x-kpi-card :label="__('projects.kpi.late')" :value="\App\Support\Format::number($summary['late'], 0)" icon="bi-alarm" :tone="$summary['late'] > 0 ? 'danger' : 'success'" /></div>
        <div class="col"><x-kpi-card :label="__('projects.kpi.open_issues')" :value="\App\Support\Format::number($summary['open_issues'], 0)" icon="bi-exclamation-triangle" tone="warning" /></div>
    </div>

    @include('projects.tabs.'.$tab)
</x-layouts.app>
