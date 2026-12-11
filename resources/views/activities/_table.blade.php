{{-- Tabela de atividades reaproveitada na lista geral e na aba da obra. CA-016: atraso destacado --}}
@if ($activities->isEmpty())
    <x-empty-state icon="bi-list-check" :title="__('activities.empty_title')" :text="__('activities.empty_text')" />
@else
    <div class="table-responsive">
        <table class="table oc-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('activities.fields.name') }}</th>
                    @if ($showProject)<th scope="col">{{ __('activities.fields.project') }}</th>@endif
                    <th scope="col">{{ __('activities.fields.responsible_id') }}</th>
                    <th scope="col">{{ __('activities.fields.due_date') }}</th>
                    <th scope="col">{{ __('activities.fields.progress') }}</th>
                    <th scope="col">{{ __('activities.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($activities as $activity)
                    @php($late = $activity->isLate())
                    <tr>
                        <td class="min-w-0">
                            <a href="{{ route('activities.show', $activity) }}" class="fw-semibold">{{ $activity->name }}</a>
                            @if ($activity->stage)<div class="small text-body-secondary">{{ $activity->stage }}</div>@endif
                        </td>
                        @if ($showProject)
                            <td class="small"><a href="{{ route('projects.show', $activity->project_id) }}">{{ $activity->project->code }}</a></td>
                        @endif
                        <td class="small">{{ $activity->responsible?->name ?? __('app.unassigned') }}</td>
                        <td class="small text-nowrap">
                            <span @class(['oc-late' => $late])>{{ \App\Support\Format::date($activity->due_date) }}</span>
                            @if ($late)<span class="oc-status oc-status--danger oc-status--sm ms-1">{{ __('activities.late') }}</span>@endif
                        </td>
                        <td><x-progress :value="$activity->progress" :late="$late" /></td>
                        <td><x-status :value="$activity->status" class="oc-status--sm" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $activities->links() }}</div>
@endif
