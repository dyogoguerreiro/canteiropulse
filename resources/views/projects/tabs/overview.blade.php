<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">{{ __('projects.details') }}</h2>
                <dl class="oc-dl mb-0">
                    <dt>{{ __('projects.fields.client_name') }}</dt>
                    <dd>{{ $project->client_name ?: '—' }} @if ($project->client_phone)<span class="text-body-secondary small">· {{ $project->client_phone }}</span>@endif</dd>
                    <dt>{{ __('projects.fields.address') }}</dt>
                    <dd>{{ $project->address }} – {{ $project->city }}/{{ $project->state }}</dd>
                    <dt>{{ __('projects.fields.estimated_value') }}</dt>
                    <dd>{{ \App\Support\Format::money($project->estimated_value) }}</dd>
                    @if ($project->description)
                        <dt>{{ __('projects.fields.description') }}</dt>
                        <dd class="text-break oc-pre">{{ $project->description }}</dd>
                    @endif
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-7 d-flex flex-column gap-3">
        {{-- RN-016: atividades com prazo vencido --}}
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">{{ __('projects.late_activities') }}</h2>
                @forelse ($lateActivities as $activity)
                    <div class="d-flex justify-content-between gap-3 py-2 border-top">
                        <div class="min-w-0">
                            <a href="{{ route('activities.show', $activity) }}" class="fw-semibold text-truncate d-block">{{ $activity->name }}</a>
                            <span class="small text-body-secondary">{{ $activity->responsible?->name ?? __('app.unassigned') }}</span>
                        </div>
                        <span class="oc-late small text-nowrap">{{ \App\Support\Format::date($activity->due_date) }}</span>
                    </div>
                @empty
                    <p class="text-body-secondary mb-0"><i class="bi bi-check-circle me-1 text-success-emphasis-oc" aria-hidden="true"></i>{{ __('projects.no_late') }}</p>
                @endforelse
            </div>
        </div>

        {{-- RN-017: últimas atualizações de avanço --}}
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">{{ __('projects.recent_updates') }}</h2>
                @if ($recentUpdates->isEmpty())
                    <p class="text-body-secondary mb-0">{{ __('projects.no_updates') }}</p>
                @else
                    <ol class="oc-timeline">
                        @foreach ($recentUpdates as $update)
                            <li>
                                <div class="small text-body-secondary">{{ \App\Support\Format::dateTime($update->created_at) }} · {{ $update->user->name }}</div>
                                <a href="{{ route('activities.show', $update->activity_id) }}" class="fw-semibold">{{ $update->activity->name }}</a>
                                <div class="small">{{ \App\Support\Format::percent($update->progress_before, 0) }} → {{ \App\Support\Format::percent($update->progress_after, 0) }} · {{ $update->status_after->label() }}</div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>
    </div>
</div>
