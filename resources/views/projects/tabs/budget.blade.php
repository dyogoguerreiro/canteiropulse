@php
    use App\Support\Format;
    $canManage = auth()->user()->can('create', [App\Models\Expense::class, $project]);
    $diff = function (string $a, string $b) {
        $d = bcsub($a, $b, 2);
        return ['value' => $d, 'class' => bccomp($d, '0', 2) > 0 ? 'oc-diff-up' : (bccomp($d, '0', 2) < 0 ? 'oc-diff-down' : '')];
    };
@endphp
<div class="d-flex flex-column gap-3">
    {{-- Orçamentos da obra (versão mais nova de cada um) --}}
    <div class="card">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">{{ __('app.nav.budgets') }}</h2>
                @can('create', [App\Models\Budget::class, $project])
                    <a href="{{ route('budgets.create', ['project' => $project->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('budgets.new') }}</a>
                @endcan
            </div>
            @include('budgets._table', ['budgets' => $budgets, 'showProject' => false])
        </div>
    </div>

    {{-- RF-112 / CA-040: previsto × cotado × realizado, cada valor da sua própria tabela (RN-046) --}}
    <div class="card">
        <div class="card-body p-4">
            <h2 class="h6 fw-bold">{{ __('budgets.comparison_title') }}</h2>
            <p class="small text-body-secondary">{{ __('budgets.comparison_help') }}</p>
            <div class="table-responsive">
                <table class="table oc-table">
                    <thead><tr>
                        <th scope="col">{{ __('budgets.fields.cost_type') }}</th>
                        <th scope="col" class="text-end">{{ __('budgets.planned') }}</th>
                        <th scope="col" class="text-end">{{ __('budgets.quoted') }}</th>
                        <th scope="col" class="text-end">{{ __('budgets.actual') }}</th>
                        <th scope="col" class="text-end">{{ __('budgets.actual_minus_planned') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($costs['rows'] as $type => $row)
                            @php($d = $diff($row['actual'], $row['planned']))
                            <tr>
                                <th scope="row" class="fw-normal">{{ App\Enums\CostType::from($type)->label() }}</th>
                                <td class="text-end text-nowrap">{{ Format::money($row['planned']) }}</td>
                                <td class="text-end text-nowrap">{{ Format::money($row['quoted']) }}</td>
                                <td class="text-end text-nowrap">{{ Format::money($row['actual']) }}</td>
                                <td class="text-end text-nowrap"><span class="{{ $d['class'] }}">{{ bccomp($d['value'], '0', 2) > 0 ? '+' : '' }}{{ Format::money($d['value']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">{{ __('budgets.direct_cost') }}</th>
                            <td class="text-end text-nowrap">{{ Format::money($costs['totals']['planned_direct']) }}</td>
                            <td class="text-end text-nowrap">{{ Format::money($costs['totals']['quoted_items']) }}</td>
                            <td class="text-end text-nowrap">{{ Format::money($costs['totals']['actual_total']) }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <th scope="row">{{ __('budgets.total_with_extras') }}</th>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($costs['totals']['planned_total']) }}</td>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($costs['totals']['quoted_total']) }}</td>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($costs['totals']['actual_total']) }}</td>
                            @php($d = $diff($costs['totals']['actual_total'], $costs['totals']['planned_total']))
                            <td class="text-end text-nowrap fw-bold"><span class="{{ $d['class'] }}">{{ bccomp($d['value'], '0', 2) > 0 ? '+' : '' }}{{ Format::money($d['value']) }}</span></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="small text-body-secondary mb-0">{{ __('budgets.totals_note') }}</p>

            @if ($costs['items'] !== [])
                {{-- RN-048: item a item só com o mesmo material/serviço e a mesma unidade --}}
                <h3 class="h6 fw-bold mt-4">{{ __('budgets.item_comparison') }}</h3>
                <div class="table-responsive">
                    <table class="table oc-table">
                        <thead><tr>
                            <th scope="col">{{ __('budgets.fields.description') }}</th>
                            <th scope="col" class="text-end">{{ __('budgets.planned_unit') }}</th>
                            <th scope="col" class="text-end">{{ __('budgets.quoted_unit') }}</th>
                            <th scope="col" class="text-end">{{ __('budgets.difference') }}</th>
                        </tr></thead>
                        <tbody>
                            @foreach ($costs['items'] as $row)
                                <tr>
                                    <td class="min-w-0">{{ $row['description'] }} <span class="small text-body-secondary">({{ $row['unit'] }})</span></td>
                                    <td class="text-end text-nowrap">{{ Format::money($row['planned_unit']) }}</td>
                                    <td class="text-end text-nowrap">{{ Format::money($row['quoted_unit']) }}</td>
                                    <td class="text-end text-nowrap">
                                        @if ($row['compatible'])
                                            @php($cls = bccomp($row['difference'], '0', 2) > 0 ? 'oc-diff-up' : (bccomp($row['difference'], '0', 2) < 0 ? 'oc-diff-down' : ''))
                                            <span class="{{ $cls }}">{{ bccomp($row['difference'], '0', 2) > 0 ? '+' : '' }}{{ Format::money($row['difference']) }}</span>
                                        @else
                                            <span class="small text-body-secondary">{{ __('budgets.unit_mismatch') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{-- RF-111: despesas realizadas --}}
    <div class="card">
        <div class="card-body p-4">
            <h2 class="h6 fw-bold mb-3">{{ __('budgets.expenses') }}</h2>
            @if ($expenses->isEmpty())
                <p class="small text-body-secondary">{{ __('budgets.no_expenses') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table oc-table">
                        <thead><tr>
                            <th scope="col">{{ __('budgets.fields.expense_date') }}</th>
                            <th scope="col">{{ __('budgets.fields.description') }}</th>
                            <th scope="col">{{ __('budgets.fields.cost_type') }}</th>
                            <th scope="col">{{ __('budgets.fields.supplier_id') }}</th>
                            <th scope="col" class="text-end">{{ __('budgets.fields.amount') }}</th>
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
                                            <a href="{{ route('attachments.show', $a) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('budgets.receipt') }}"><i class="bi bi-receipt" aria-hidden="true"></i></a>
                                        @endforeach
                                        @if ($canManage)
                                            <form method="POST" action="{{ route('expenses.destroy', [$project, $e]) }}" class="d-inline" data-oc-confirm="{{ __('budgets.confirm_delete_expense') }}">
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
                    <h3 class="h6 fw-bold">{{ __('budgets.new_expense') }}</h3>
                    <div class="row g-2">
                        <div class="col-md-6"><x-form.input name="description" id="expense_description" :label="__('budgets.fields.description')" required maxlength="255" /></div>
                        <div class="col-md-3"><x-form.select name="cost_type" id="expense_cost_type" :label="__('budgets.fields.cost_type')" required :options="App\Enums\CostType::options()" /></div>
                        <div class="col-md-3"><x-form.input name="amount" inputmode="decimal" :label="__('budgets.fields.amount')" required /></div>
                        <div class="col-md-3"><x-form.input name="expense_date" type="date" :label="__('budgets.fields.expense_date')" :value="now()->format('Y-m-d')" required /></div>
                        <div class="col-md-3"><x-form.input name="document_number" :label="__('budgets.fields.document_number')" maxlength="60" /></div>
                        <div class="col-md-3"><x-form.select name="supplier_id" id="expense_supplier" :label="__('budgets.fields.supplier_id')" :placeholder="__('app.none')" :options="$expenseSuppliers->mapWithKeys(fn ($s) => [$s->id => $s->displayName()])" /></div>
                        <div class="col-md-3"><x-form.select name="budget_item_id" :label="__('budgets.fields.budget_item_id')" :placeholder="__('app.none')" :options="$budgetItems->pluck('description', 'id')" /></div>
                        <div class="col-md-6">
                            <label for="receipt" class="form-label fw-medium">{{ Str::ucfirst(__('budgets.fields.receipt')) }}</label>
                            <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.webp,.pdf" @class(['form-control', 'is-invalid' => $errors->has('receipt')])>
                            @error('receipt')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">{{ __('budgets.receipt_help') }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-secondary mt-3"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('budgets.add_expense') }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
