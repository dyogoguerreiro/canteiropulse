<div class="card">
    <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">{{ __('projects.tabs.issues') }}</h2>
            @can('create', [App\Models\Issue::class, $project])
                <a href="{{ route('issues.create', $project) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('issues.new') }}</a>
            @endcan
        </div>
        @include('issues._table', ['issues' => $issues, 'showProject' => false])
    </div>
</div>
