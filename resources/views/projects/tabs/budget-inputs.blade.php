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
    @if (($inputs['via_reference'] ?? []) !== [])
        <div class="small text-body-secondary mt-2"><i class="bi bi-database me-1" aria-hidden="true"></i>{{ __('budgets.inputs_view.via_reference', ['items' => implode(', ', $inputs['via_reference'])]) }}</div>
    @endif
    @if ($inputs['without_composition'] !== [])
        <div class="small text-warning mt-2">{{ __('budgets.inputs_view.without_composition') }}
            {{ collect($inputs['without_composition'])->map(fn ($s) => $s->number.' '.$s->description)->join('; ') }}</div>
    @endif
</div></div>

@php $canQuote = auth()->user()->can('create', [App\Models\Quotation::class, $project]); $t = $inputs['tracking']; @endphp
<div class="card"><div class="card-body p-4">
    <h2 class="h6 mb-2">{{ __('budgets.tracking.title') }}</h2>
    <p class="small text-body-secondary">{{ __('budgets.tracking.help') }}</p>
    <div class="row g-2">
        <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('budgets.tracking.planned') }}</div><div class="fw-bold">{{ Format::money($t['planned']) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('budgets.tracking.quoted') }}</div><div class="fw-bold">{{ Format::money($t['quoted']) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('budgets.tracking.quoted_planned') }}</div><div class="fw-bold">{{ Format::money($t['quoted_planned']) }}</div></div></div>
        <div class="col-6 col-xl-3"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('budgets.tracking.actual') }}</div><div class="fw-bold">{{ Format::money($t['actual']) }}</div></div></div>
    </div>
</div></div>

@if ($inputs['inputs'] === [])
    <div class="card"><div class="card-body p-4 text-body-secondary">{{ __('budgets.inputs_view.no_inputs') }}</div></div>
@else
    <form method="POST" action="{{ route('budgets.inputs.quotation', $project) }}" class="card"><div class="card-body p-4">
        @csrf
        @if ($canQuote)
            <div class="row g-2 align-items-end mb-2">
                <div class="col-md-6"><x-form.input name="description" id="quote_description" :label="__('budgets.tracking.description')" :value="__('budgets.tracking.default_description')" maxlength="2000" required /></div>
                <div class="col-md-3"><x-form.input name="deadline" id="quote_deadline" type="date" :label="__('budgets.tracking.deadline')" /></div>
                <div class="col-md-3 mb-3"><button class="btn btn-primary w-100"><i class="bi bi-cart-plus me-1" aria-hidden="true"></i>{{ __('budgets.tracking.new_quotation') }}</button></div>
            </div>
            @error('keys')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
        @endif
        <div class="table-responsive">
            <table class="table oc-table">
                <thead><tr>
                    @if ($canQuote)<th scope="col"><span class="visually-hidden">{{ __('budgets.tracking.select') }}</span></th>@endif
                    <th scope="col">{{ __('budgets.columns.code') }}</th>
                    <th scope="col">{{ __('budgets.columns.description') }}</th>
                    <th scope="col">{{ __('budgets.columns.unit') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.columns.quantity') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.inputs_view.reference_price') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.inputs_view.reference_total') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.tracking.quoted_price') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.tracking.actual') }}</th>
                </tr></thead>
                @foreach (App\Services\Budgets\BudgetInputs::TYPES as $type)
                    @continue(! $groups->has($type))
                    <tbody>
                        <tr class="oc-budget-group oc-budget-group--1">
                            @if ($canQuote)<td><input type="checkbox" class="form-check-input" data-oc-check-group="inp-{{ $type }}" aria-label="{{ __('budgets.tracking.select_all') }}"></td>@endif
                            <th scope="rowgroup" colspan="5">{{ __('budgets.inputs_view.types.'.$type) }}</th>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($inputs['totals'][$type]) }}</td>
                            <td colspan="2"></td>
                        </tr>
                        @foreach ($groups[$type] as $row)
                            <tr>
                                @if ($canQuote)<td><input type="checkbox" class="form-check-input" name="keys[]" value="{{ $row['key'] }}" data-oc-group="inp-{{ $type }}" aria-label="{{ __('budgets.tracking.select') }}: {{ $row['description'] }}" @checked(in_array($row['key'], old('keys', []), true))></td>@endif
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
                                    @if ($row['quotations'] !== [])
                                        <div class="small mt-1">{{ __('budgets.tracking.in_quotations') }}:
                                            @foreach ($row['quotations'] as $q)<a href="{{ route('quotations.show', $q['id']) }}" class="me-1">{{ $q['code'] }}</a>@endforeach
                                        </div>
                                    @endif
                                </td>
                                <td>{{ $row['unit'] }}</td>
                                <td class="text-end text-nowrap">{{ Format::number($row['quantity'], 2) }}</td>
                                <td class="text-end text-nowrap">{{ $row['unit_price'] !== null ? Format::money($row['unit_price']) : '—' }}</td>
                                <td class="text-end text-nowrap">{{ Format::money($row['total']) }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($row['quoted_price'] !== null)
                                        {{ Format::money($row['quoted_price']) }}
                                        @if ($row['variance'] !== null)
                                            <div class="small {{ bccomp($row['variance'], '0', 2) > 0 ? 'text-danger' : 'text-success' }}">{{ bccomp($row['variance'], '0', 2) > 0 ? '+' : '' }}{{ Format::money($row['variance']) }}</div>
                                        @endif
                                    @else — @endif
                                </td>
                                <td class="text-end text-nowrap">{{ $row['actual'] !== null ? Format::money($row['actual']) : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </div></form>
@endif
