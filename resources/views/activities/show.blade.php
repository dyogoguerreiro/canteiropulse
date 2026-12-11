@php($late = $activity->isLate())
<x-layouts.app :title="$activity->name">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('projects.show', [$activity->project_id, 'tab' => 'activities']) }}">{{ $activity->project->code }} · {{ $activity->project->name }}</a></div>
            <h1 class="oc-page-header__title text-break">{{ $activity->name }}</h1>
            <div class="oc-page-header__meta">{{ $activity->stage ?: __('activities.no_stage') }}</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-status :value="$activity->status" />
            @if ($late)<span class="oc-status oc-status--danger"><i class="bi bi-alarm" aria-hidden="true"></i>{{ __('activities.late') }}</span>@endif
            @can('update', $activity)
                <a href="{{ route('activities.edit', $activity) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.edit') }}</a>
            @endcan
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="card">
                <div class="card-body p-4">
                    <x-progress :value="$activity->progress" :late="$late" />
                    <dl class="oc-dl mt-4 mb-0">
                        <dt>{{ __('activities.fields.responsible_id') }}</dt>
                        <dd>{{ $activity->responsible?->name ?? __('app.unassigned') }}</dd>
                        <dt>{{ __('activities.period') }}</dt>
                        <dd><span>{{ \App\Support\Format::date($activity->start_date) ?: '—' }}</span> – <span @class(['oc-late' => $late])>{{ \App\Support\Format::date($activity->due_date) ?: '—' }}</span></dd>
                        @if ($activity->description)
                            <dt>{{ __('activities.fields.description') }}</dt>
                            <dd class="oc-pre text-break">{{ $activity->description }}</dd>
                        @endif
                        @if ($activity->notes)
                            <dt>{{ __('activities.fields.notes') }}</dt>
                            <dd class="oc-pre text-break">{{ $activity->notes }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- RF-041 / RF-043: atualização de avanço com fotos --}}
            @can('updateProgress', $activity)
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('activities.register_progress') }}</h2>
                        <form method="POST" action="{{ route('activities.progress', $activity) }}" enctype="multipart/form-data" novalidate>
                            @csrf
                            <div class="row">
                                <div class="col-6"><x-form.input name="progress" id="progress-value" type="number" min="0" max="100" step="0.01" :label="__('activities.fields.progress')" :value="$activity->progress" required bag="progress" /></div>
                                <div class="col-6"><x-form.select name="status" id="progress-status" :label="__('activities.fields.status')" :value="$activity->status" required bag="progress"
                                    :options="collect(App\Enums\ActivityStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" /></div>
                            </div>
                            <x-form.textarea name="comment" :label="__('activities.fields.comment')" rows="2" maxlength="2000" bag="progress" />
                            <x-form.files name="photos" :label="__('activities.photos')" bag="progress" accept="image/jpeg,image/png,image/webp,application/pdf" />
                            <button type="submit" class="btn btn-primary">{{ __('activities.save_progress') }}</button>
                        </form>
                    </div>
                </div>
            @endcan
        </div>

        {{-- RN-017: histórico das alterações --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('activities.history') }}</h2>
                    @if ($activity->updates->isEmpty())
                        <p class="text-body-secondary mb-0">{{ __('activities.no_history') }}</p>
                    @else
                        <ol class="oc-timeline">
                            @foreach ($activity->updates as $update)
                                <li>
                                    <div class="small text-body-secondary">{{ \App\Support\Format::dateTime($update->created_at) }} · {{ $update->user->name }}</div>
                                    <div class="fw-semibold">
                                        {{ \App\Support\Format::percent($update->progress_before, 0) }} → {{ \App\Support\Format::percent($update->progress_after, 0) }}
                                        @if ($update->status_before !== $update->status_after)
                                            · {{ $update->status_before->label() }} → {{ $update->status_after->label() }}
                                        @endif
                                    </div>
                                    @if ($update->comment)<p class="mb-2 oc-pre text-break">{{ $update->comment }}</p>@endif
                                    <x-attachments :items="$update->attachments" can-delete />
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
