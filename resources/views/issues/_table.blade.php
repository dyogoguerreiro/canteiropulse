{{-- Tabela de pendências reaproveitada na lista geral e na aba da obra --}}
@if ($issues->isEmpty())
    <x-empty-state icon="bi-exclamation-triangle" :title="__('issues.empty_title')" :text="__('issues.empty_text')" />
@else
    <div class="table-responsive">
        <table class="table oc-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('issues.fields.title') }}</th>
                    @if ($showProject)<th scope="col">{{ __('issues.fields.project') }}</th>@endif
                    <th scope="col">{{ __('issues.fields.priority') }}</th>
                    <th scope="col">{{ __('issues.fields.responsible_id') }}</th>
                    <th scope="col">{{ __('issues.fields.due_date') }}</th>
                    <th scope="col">{{ __('issues.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($issues as $issue)
                    @php($overdue = $issue->isOverdue())
                    <tr>
                        <td class="min-w-0">
                            <a href="{{ route('issues.show', $issue) }}" class="fw-semibold">{{ $issue->title }}</a>
                            @if ($issue->location)<div class="small text-body-secondary">{{ $issue->location }}</div>@endif
                        </td>
                        @if ($showProject)
                            <td class="small"><a href="{{ route('projects.show', $issue->project_id) }}">{{ $issue->project->code }}</a></td>
                        @endif
                        <td><x-status :value="$issue->priority" class="oc-status--sm" /></td>
                        <td class="small">{{ $issue->responsible?->name ?? __('app.unassigned') }}</td>
                        <td class="small text-nowrap"><span @class(['oc-late' => $overdue])>{{ \App\Support\Format::date($issue->due_date) ?: '—' }}</span></td>
                        <td><x-status :value="$issue->status" class="oc-status--sm" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $issues->links() }}</div>
@endif
