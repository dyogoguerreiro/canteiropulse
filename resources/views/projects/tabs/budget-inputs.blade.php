@php
    use App\Support\Format;
    $groups = collect($inputs['inputs'])->groupBy('type');
@endphp
{{-- Etapa 2: insumos da obra destrinchados pelas composições (base da cotação) --}}
<div class="card"><div class="card-body p-4">
    <p class="small text-body-secondary">{{ __('budgets.inputs_view.inputs_help') }}</p>
    <div class="row g-2 mb-3">
        @foreach (App\Services\Budgets\BudgetInputs::TYPES as $type)
            <div class="col-6 col-xl-3"><div class="oc-kpi-mini">
                <div class="small text-body-secondary">{{ __('budgets.inputs_view.types.'.$type) }} ({{ $groups->get($type)?->count() ?? 0 }})</div>
                <div class="fw-bold">{{ Format::money($inputs['totals'][$type]) }}</div>
            </div></div>
        @endforeach
    </div>
    <dl class="row small mb-1">
        <dt class="col-sm-5">{{ __('budgets.inputs_view.direct_cost_inputs') }}</dt><dd class="col-sm-7 fw-bold">{{ Format::money($inputs['direct_cost_inputs']) }}</dd>
        <dt class="col-sm-5">{{ __('budgets.inputs_view.direct_cost_budget') }}</dt><dd class="col-sm-7">{{ Format::money($inputs['direct_cost_budget']) }}</dd>
    </dl>
    <p class="small text-body-secondary mb-0">{{ __('budgets.inputs_view.direct_cost_note') }}</p>
    @if ($inputs['without_composition'] !== [])
        <div class="small text-warning mt-2">{{ __('budgets.inputs_view.without_composition') }}
            {{ collect($inputs['without_composition'])->map(fn ($s) => $s->number.' '.$s->description)->join('; ') }}</div>
    @endif
</div></div>

@if ($inputs['inputs'] === [])
    <div class="card"><div class="card-body p-4 text-body-secondary">{{ __('budgets.inputs_view.no_inputs') }}</div></div>
@else
    <div class="card"><div class="card-body p-4">
        <div class="table-responsive">
            <table class="table oc-table">
                <thead><tr>
                    <th scope="col">{{ __('budgets.columns.code') }}</th>
                    <th scope="col">{{ __('budgets.columns.description') }}</th>
                    <th scope="col">{{ __('budgets.columns.unit') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.columns.quantity') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.inputs_view.reference_price') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.inputs_view.reference_total') }}</th>
                </tr></thead>
                @foreach (App\Services\Budgets\BudgetInputs::TYPES as $type)
                    @continue(! $groups->has($type))
                    <tbody>
                        <tr class="oc-budget-group oc-budget-group--1">
                            <th scope="rowgroup" colspan="5">{{ __('budgets.inputs_view.types.'.$type) }}</th>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($inputs['totals'][$type]) }}</td>
                        </tr>
                        @foreach ($groups[$type] as $row)
                            <tr>
                                <td class="small text-nowrap"><span class="text-body-secondary">{{ $row['source'] }}</span><br>{{ $row['code'] }}</td>
                                <td class="min-w-0">
                                    {{ $row['description'] }}
                                    @if ($row['whole_service'])<div class="small text-body-secondary"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('budgets.inputs_view.whole_service') }}</div>@endif
                                    <details class="mt-1">
                                        <summary class="small">{{ __('budgets.inputs_view.used_in', ['count' => count($row['services'])]) }}</summary>
                                        <ul class="small mb-0 mt-1">
                                            @foreach ($row['services'] as $s)
                                                <li>{{ $s['number'] }} {{ $s['description'] }} — {{ Format::number($s['quantity'], 2) }} {{ $row['unit'] }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                </td>
                                <td>{{ $row['unit'] }}</td>
                                <td class="text-end text-nowrap">{{ Format::number($row['quantity'], 2) }}</td>
                                <td class="text-end text-nowrap">{{ $row['unit_price'] !== null ? Format::money($row['unit_price']) : '—' }}</td>
                                <td class="text-end text-nowrap">{{ Format::money($row['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </div></div>
@endif
