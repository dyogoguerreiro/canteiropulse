<div class="card">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">{{ __('projects.tabs.activities') }}</h2>
            @can('create', [App\Models\Activity::class, $project])
                <a href="{{ route('activities.create', $project) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('activities.new') }}</a>
            @endcan
        </div>
        @include('activities._table', ['activities' => $activities, 'showProject' => false])
    </div>
</div>
