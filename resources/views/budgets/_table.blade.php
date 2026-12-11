{{-- Tabela de orçamentos reaproveitada na lista geral e na aba da obra --}}
@if ($budgets->isEmpty())
    <x-empty-state icon="bi-calculator" :title="__('budgets.empty_title')" :text="__('budgets.empty_text')" />
@else
    <div class="table-responsive">
        <table class="table oc-table">
            <thead>
                <tr>
                    <th scope="col">{{ __('budgets.fields.code') }}</th>
                    @if ($showProject)<th scope="col">{{ __('budgets.fields.project_id') }}</th>@endif
                    <th scope="col" class="text-end">{{ __('budgets.fields.bdi_percent') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.fields.total') }}</th>
                    <th scope="col">{{ __('budgets.fields.status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($budgets as $b)
                    <tr>
                        <td class="min-w-0">
                            <a href="{{ route('budgets.show', $b) }}" class="fw-semibold">{{ $b->code }}</a>
                            <span class="small text-body-secondary">{{ __('budgets.version_short', ['n' => $b->version]) }}</span>
                            <div class="small text-body-secondary text-truncate">{{ $b->description }}</div>
                        </td>
                        @if ($showProject)<td class="small"><a href="{{ route('projects.show', [$b->project_id, 'tab' => 'budget']) }}">{{ $b->project->code }}</a></td>@endif
                        <td class="text-end small">{{ \App\Support\Format::percent($b->bdi_percent, 2) }}</td>
                        <td class="text-end text-nowrap">{{ \App\Support\Format::money($b->total) }}</td>
                        <td><x-status :value="$b->status" class="oc-status--sm" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if (method_exists($budgets, 'links'))<div class="mt-3">{{ $budgets->links() }}</div>@endif
@endif
