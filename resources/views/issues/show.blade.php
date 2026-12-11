@php($overdue = $issue->isOverdue())
<x-layouts.app :title="$issue->title">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('projects.show', [$issue->project_id, 'tab' => 'issues']) }}">{{ $issue->project->code }} · {{ $issue->project->name }}</a></div>
            <h1 class="oc-page-header__title text-break">{{ $issue->title }}</h1>
            <div class="oc-page-header__meta">{{ __('issues.opened_by', ['name' => $issue->creator->name, 'date' => \App\Support\Format::dateTime($issue->created_at)]) }}</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-status :value="$issue->priority" />
            <x-status :value="$issue->status" />
            @can('update', $issue)
                <a href="{{ route('issues.edit', $issue) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.edit') }}</a>
            @endcan
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="card">
                <div class="card-body p-4">
                    <dl class="oc-dl mb-0">
                        <dt>{{ __('issues.fields.description') }}</dt>
                        <dd class="oc-pre text-break">{{ $issue->description }}</dd>
                        <dt>{{ __('issues.fields.location') }}</dt>
                        <dd>{{ $issue->location ?: '—' }} @if ($issue->category)<span class="text-body-secondary small">· {{ $issue->category }}</span>@endif</dd>
                        <dt>{{ __('issues.fields.responsible_id') }}</dt>
                        <dd>{{ $issue->responsible?->name ?? __('app.unassigned') }}</dd>
                        <dt>{{ __('issues.fields.due_date') }}</dt>
                        <dd @class(['oc-late' => $overdue])>{{ \App\Support\Format::date($issue->due_date) ?: '—' }}</dd>
                        @if ($issue->resolution)
                            <dt>{{ __('issues.fields.resolution') }}</dt>
                            <dd class="oc-pre text-break">{{ $issue->resolution }}
                                <span class="d-block small text-body-secondary">{{ $issue->resolver?->name }} · {{ \App\Support\Format::dateTime($issue->resolved_at) }}</span>
                            </dd>
                        @endif
                    </dl>
                </div>
            </div>

            {{-- RF-055 / CA-019: situação e resolução --}}
            @can('changeStatus', $issue)
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('issues.change_status') }}</h2>
                        <form method="POST" action="{{ route('issues.status', $issue) }}" novalidate>
                            @csrf
                            <x-form.select name="status" id="issue-status" :label="__('issues.fields.status')" :value="$issue->status" required bag="status"
                                :options="collect(App\Enums\IssueStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                            <div data-oc-show-when="issue-status:resolved">
                                <x-form.textarea name="resolution" :label="__('issues.fields.resolution')" rows="3" maxlength="5000" bag="status" :help="__('issues.resolution_help')" />
                            </div>
                            <x-form.textarea name="comment" :label="__('issues.fields.comment')" rows="2" maxlength="2000" bag="status" />
                            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
                        </form>
                    </div>
                </div>
            @endcan
        </div>

        <div class="col-lg-7 d-flex flex-column gap-3">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('issues.photos') }}</h2>
                    @if ($issue->attachments->isEmpty())
                        <p class="text-body-secondary">{{ __('attachments.empty') }}</p>
                    @else
                        <x-attachments :items="$issue->attachments" can-delete />
                    @endif
                    @can('attach', $issue)
                        <form method="POST" action="{{ route('issues.attachments.store', $issue) }}" enctype="multipart/form-data" class="mt-3">
                            @csrf
                            <x-form.files name="files" :label="__('attachments.add_more')" />
                            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('attachments.send') }}</button>
                        </form>
                    @endcan
                </div>
            </div>

            {{-- CA-020 / RN-022: histórico com quem mudou e quando --}}
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('issues.history') }}</h2>
                    <ol class="oc-timeline">
                        @foreach ($issue->updates as $update)
                            <li>
                                <div class="small text-body-secondary">{{ \App\Support\Format::dateTime($update->created_at) }} · {{ $update->user->name }}</div>
                                <div class="fw-semibold">
                                    @if ($update->status_before)
                                        {{ $update->status_before->label() }} → {{ $update->status_after->label() }}
                                    @else
                                        {{ __('issues.history_opened') }}
                                    @endif
                                </div>
                                @if ($update->comment)<p class="mb-0 oc-pre text-break">{{ $update->comment }}</p>@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
