<x-layouts.app :title="__('app.nav.projects')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('projects.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.projects') }}</h1>
            <div class="oc-page-header__meta">{{ trans_choice('projects.count', $projects->total(), ['count' => $projects->total()]) }}</div>
        </div>
        @can('create', App\Models\Project::class)
            <a href="{{ route('projects.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('projects.new') }}</a>
        @endcan
    </div>

    {{-- RF-029 a RF-031: busca, filtro e ordenação --}}
    <x-filters :action="route('projects.index')">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label small">{{ __('app.search') }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('projects.search_placeholder') }}" maxlength="100">
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small">{{ Str::ucfirst(__('projects.fields.status')) }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach (App\Enums\ProjectStatus::cases() as $case)
                    <option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="sort" class="form-label small">{{ __('app.sort_by') }}</label>
            <select id="sort" name="sort" class="form-select">
                @foreach (['created_at', 'name', 'code', 'start_date', 'expected_end_date'] as $option)
                    <option value="{{ $option }}" @selected($sort === $option)>{{ __('projects.sort.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-auto">
            <label for="direction" class="form-label small">{{ __('app.order') }}</label>
            <select id="direction" name="direction" class="form-select">
                <option value="desc" @selected($direction === 'desc')>{{ __('app.desc') }}</option>
                <option value="asc" @selected($direction === 'asc')>{{ __('app.asc') }}</option>
            </select>
        </div>
        <div class="col-6 col-md-auto">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="archived" name="archived" value="1" @checked($archived)>
                <label class="form-check-label small" for="archived">{{ __('projects.show_archived') }}</label>
            </div>
        </div>
    </x-filters>

    @if ($projects->isEmpty())
        <div class="card">
            <x-empty-state icon="bi-buildings" :title="__('projects.empty_title')" :text="__('projects.empty_text')">
                @can('create', App\Models\Project::class)
                    <a href="{{ route('projects.create') }}" class="btn btn-primary">{{ __('projects.new') }}</a>
                @endcan
            </x-empty-state>
        </div>
    @else
        {{-- CA-012: cada obra com seus dados principais --}}
        <div class="row row-cols-1 row-cols-md-2 row-cols-xxl-3 g-3 mb-3">
            @foreach ($projects as $project)
                <div class="col">
                    <article class="card h-100 oc-project-card position-relative">
                        <div class="card-body p-4 d-flex flex-column gap-3">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="min-w-0">
                                    <div class="oc-eyebrow">{{ $project->code }}</div>
                                    <h2 class="h5 fw-bold mb-0 text-truncate">
                                        <a href="{{ route('projects.show', $project) }}" class="stretched-link">{{ $project->name }}</a>
                                    </h2>
                                    <div class="small text-body-secondary text-truncate">{{ $project->city }}/{{ $project->state }}</div>
                                </div>
                                <x-status :value="$project->status" class="oc-status--sm flex-shrink-0" />
                            </div>
                            <x-progress :value="$project->progress_avg ?? 0" />
                            <div class="d-flex flex-wrap gap-3 small text-body-secondary mt-auto">
                                <span><i class="bi bi-calendar-event me-1" aria-hidden="true"></i>{{ \App\Support\Format::date($project->expected_end_date) }}</span>
                                <span @class(['oc-late' => $project->late_count > 0])><i class="bi bi-alarm me-1" aria-hidden="true"></i>{{ trans_choice('projects.late_count', $project->late_count, ['count' => $project->late_count]) }}</span>
                                <span><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ trans_choice('projects.open_issues', $project->open_issues_count, ['count' => $project->open_issues_count]) }}</span>
                            </div>
                            @if ($project->technicalManager)
                                <div class="small"><span class="text-body-secondary">{{ Str::ucfirst(__('projects.fields.technical_manager_id')) }}:</span> {{ $project->technicalManager->name }}</div>
                            @endif
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
        {{ $projects->links() }}
    @endif
</x-layouts.app>
