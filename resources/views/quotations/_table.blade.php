{{-- Tabela de cotações reaproveitada na lista geral e na aba da obra --}}
@if ($quotations->isEmpty())
    <x-empty-state icon="bi-cart3" :title="__('quotations.empty_title')" :text="__('quotations.empty_text')" />
@else
    <div class="table-responsive">
        <table class="table oc-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('quotations.fields.code') }}</th>
                    @if ($showProject)<th scope="col">{{ __('quotations.fields.project_id') }}</th>@endif
                    <th scope="col">{{ __('quotations.fields.quotation_date') }}</th>
                    <th scope="col" class="text-end">{{ __('quotations.items') }}</th>
                    <th scope="col" class="text-end">{{ __('quotations.proposals') }}</th>
                    <th scope="col">{{ __('quotations.selected_supplier') }}</th>
                    <th scope="col">{{ __('quotations.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($quotations as $q)
                    <tr>
                        <td class="min-w-0">
                            <a href="{{ route('quotations.show', $q) }}" class="fw-semibold">{{ $q->code }}</a>
                            <div class="small text-body-secondary text-truncate">{{ Str::limit($q->description, 60) }}</div>
                        </td>
                        @if ($showProject)<td class="small"><a href="{{ route('projects.show', [$q->project_id, 'tab' => 'quotations']) }}">{{ $q->project->code }}</a></td>@endif
                        <td class="small text-nowrap">{{ \App\Support\Format::date($q->quotation_date) }}</td>
                        <td class="text-end small">{{ $q->items_count }}</td>
                        <td class="text-end small">{{ $q->current_proposals_count }}</td>
                        <td class="small">
                            @if ($q->selectedProposal)
                                {{ $q->selectedProposal->supplier->displayName() }}
                                <div class="text-body-secondary">{{ \App\Support\Format::money($q->selectedProposal->total) }}</div>
                            @else — @endif
                        </td>
                        <td><x-status :value="$q->status" class="oc-status--sm" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $quotations->links() }}</div>
@endif
