@php
    use App\Support\Format;
    $canManage = auth()->user()->can('create', [App\Models\Expense::class, $project]);
    $diff = function (string $a, string $b) {
        $d = bcsub($a, $b, 2);
        return ['value' => $d, 'class' => bccomp($d, '0', 2) > 0 ? 'oc-diff-up' : (bccomp($d, '0', 2) < 0 ? 'oc-diff-down' : '')];
    };
@endphp
<div class="d-flex flex-column gap-3">
    {{-- RF-112: cotado × realizado, cada valor da sua própria tabela (RN-046) --}}
    <div class="card">
        <div class="card-body p-4">
            <h2 class="h6 fw-bold">{{ __('costs.comparison_title') }}</h2>
            <p class="small text-body-secondary">{{ __('costs.comparison_help') }}</p>
            <div class="table-responsive">
                <table class="table oc-table">
                    <thead><tr>
                        <th scope="col">{{ __('costs.fields.cost_type') }}</th>
                        <th scope="col" class="text-end">{{ __('costs.quoted') }}</th>
                        <th scope="col" class="text-end">{{ __('costs.actual') }}</th>
                        <th scope="col" class="text-end">{{ __('costs.actual_minus_quoted') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($costs['rows'] as $type => $row)
                            @php($d = $diff($row['actual'], $row['quoted']))
                            <tr>
                                <th scope="row" class="fw-normal">{{ App\Enums\CostType::from($type)->label() }}</th>
                                <td class="text-end text-nowrap">{{ Format::money($row['quoted']) }}</td>
                                <td class="text-end text-nowrap">{{ Format::money($row['actual']) }}</td>
                                <td class="text-end text-nowrap"><span class="{{ $d['class'] }}">{{ bccomp($d['value'], '0', 2) > 0 ? '+' : '' }}{{ Format::money($d['value']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">{{ __('costs.items_subtotal') }}</th>
                            <td class="text-end text-nowrap">{{ Format::money($costs['totals']['quoted_items']) }}</td>
                            <td class="text-end text-nowrap">{{ Format::money($costs['totals']['actual_total']) }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('costs.total_with_extras') }}</th>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($costs['totals']['quoted_total']) }}</td>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($costs['totals']['actual_total']) }}</td>
                            @php($d = $diff($costs['totals']['actual_total'], $costs['totals']['quoted_total']))
                            <td class="text-end text-nowrap fw-bold"><span class="{{ $d['class'] }}">{{ bccomp($d['value'], '0', 2) > 0 ? '+' : '' }}{{ Format::money($d['value']) }}</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="small text-body-secondary mb-0">{{ __('costs.totals_note') }}</p>
        </div>
    </div>

    {{-- RF-111: despesas realizadas --}}
    <div class="card">
        <div class="card-body p-4">
            <h2 class="h6 fw-bold mb-3">{{ __('costs.expenses') }}</h2>
            @if ($expenses->isEmpty())
                <p class="small text-body-secondary">{{ __('costs.no_expenses') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table oc-table">
                        <thead><tr>
                            <th scope="col">{{ __('costs.fields.expense_date') }}</th>
                            <th scope="col">{{ __('costs.fields.description') }}</th>
                            <th scope="col">{{ __('costs.fields.cost_type') }}</th>
                            <th scope="col">{{ __('costs.fields.supplier_id') }}</th>
                            <th scope="col" class="text-end">{{ __('costs.fields.amount') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('app.actions') }}</span></th>
                        </tr></thead>
                        <tbody>
                            @foreach ($expenses as $e)
                                <tr>
                                    <td class="small text-nowrap">{{ Format::date($e->expense_date) }}</td>
                                    <td class="min-w-0">{{ $e->description }} @if ($e->document_number)<span class="small text-body-secondary">· {{ $e->document_number }}</span>@endif</td>
                                    <td class="small">{{ $e->cost_type->label() }}</td>
                                    <td class="small">{{ $e->supplier?->displayName() ?? '—' }}</td>
                                    <td class="text-end text-nowrap">{{ Format::money($e->amount) }}</td>
                                    <td class="text-end text-nowrap">
                                        @foreach ($e->attachments as $a)
                                            <a href="{{ route('attachments.show', $a) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('costs.receipt') }}"><i class="bi bi-receipt" aria-hidden="true"></i></a>
                                        @endforeach
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('expenses.destroy', [$project, $e]) }}" class="d-inline" data-oc-confirm="{{ __('costs.confirm_delete_expense') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('app.delete') }} {{ $e->description }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($canManage)
                <form method="POST" action="{{ route('expenses.store', $project) }}" enctype="multipart/form-data" class="mt-3" novalidate>
                    @csrf
                    <h3 class="h6 fw-bold">{{ __('costs.new_expense') }}</h3>
                    <div class="row g-2">
                        <div class="col-md-6"><x-form.input name="description" id="expense_description" :label="__('costs.fields.description')" required maxlength="255" /></div>
                        <div class="col-md-3"><x-form.select name="cost_type" id="expense_cost_type" :label="__('costs.fields.cost_type')" required :options="App\Enums\CostType::options()" /></div>
                        <div class="col-md-3"><x-form.input name="amount" inputmode="decimal" :label="__('costs.fields.amount')" required /></div>
                        <div class="col-md-3"><x-form.input name="expense_date" type="date" :label="__('costs.fields.expense_date')" :value="now()->format('Y-m-d')" required /></div>
                        <div class="col-md-3"><x-form.input name="document_number" :label="__('costs.fields.document_number')" maxlength="60" /></div>
                        <div class="col-md-3"><x-form.select name="supplier_id" id="expense_supplier" :label="__('costs.fields.supplier_id')" :placeholder="__('app.none')" :options="$expenseSuppliers->mapWithKeys(fn ($s) => [$s->id => $s->displayName()])" /></div>
                        @if ($expenseInputs !== [])
                            <div class="col-12"><x-form.select name="budget_input_key" id="expense_input" :label="__('costs.fields.budget_input_key')" :placeholder="__('app.none')" :options="$expenseInputs" /></div>
                        @endif
                        <div class="col-md-3">
                            <label for="receipt" class="form-label fw-medium">{{ Str::ucfirst(__('costs.fields.receipt')) }}</label>
                            <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" @class(['form-control', 'is-invalid' => $errors->has('receipt')])>
                            @error('receipt')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">{{ __('costs.receipt_help') }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary mt-3"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('costs.add_expense') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
