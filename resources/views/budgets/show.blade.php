@php
    use App\Support\Format;
    $canUpdate = auth()->user()->can('update', $budget);
    $isLatest = $budget->versions->first()?->id === $budget->id;
@endphp
<x-layouts.app :title="$budget->code.' '.__('budgets.version_short', ['n' => $budget->version])">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('projects.show', [$budget->project_id, 'tab' => 'budget']) }}">{{ $budget->project->code }} · {{ $budget->project->name }}</a></div>
            <h1 class="oc-page-header__title text-break">{{ $budget->code }} <span class="fs-5 text-body-secondary">{{ __('budgets.version_short', ['n' => $budget->version]) }}</span></h1>
            <div class="oc-page-header__meta">{{ $budget->description }}
                @if ($budget->approved_at) · {{ __('budgets.approved_by', ['name' => $budget->approver?->name, 'date' => Format::dateTime($budget->approved_at)]) }} @endif
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-status :value="$budget->status" />
            <a href="{{ route('budgets.pdf', $budget) }}" class="btn btn-outline-secondary"><i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i>{{ __('budgets.pdf') }}</a>
            @if ($editable)
                <form method="POST" action="{{ route('budgets.approve', $budget) }}" data-oc-confirm="{{ __('budgets.confirm_approve') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" @disabled($budget->stages->flatMap->items->isEmpty())><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ __('budgets.approve') }}</button>
                </form>
            @elseif ($canUpdate && $budget->status === App\Enums\BudgetStatus::Approved && $isLatest)
                {{-- RN-047 / CA-039: revisão gera nova versão --}}
                <form method="POST" action="{{ route('budgets.revise', $budget) }}" data-oc-confirm="{{ __('budgets.confirm_revise') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-files me-1" aria-hidden="true"></i>{{ __('budgets.revise') }}</button>
                </form>
            @endif
        </div>
    </div>

    {{-- CA-037 / CA-038: custo direto, BDI e total --}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
        <div class="col"><x-kpi-card :label="__('budgets.direct_cost')" :value="Format::money($budget->direct_cost)" icon="bi-cash-stack" /></div>
        <div class="col"><x-kpi-card :label="__('budgets.fields.bdi_percent')" :value="Format::percent($budget->bdi_percent, 2)" icon="bi-percent" /></div>
        <div class="col"><x-kpi-card :label="__('budgets.bdi_amount')" :value="Format::money($budget->bdiAmount())" icon="bi-plus-slash-minus" /></div>
        <div class="col"><x-kpi-card :label="__('budgets.fields.total')" :value="Format::money($budget->total)" icon="bi-calculator" tone="success" /></div>
    </div>

    <div class="row g-3">
        <div class="col-xl-9">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('budgets.stages_items') }}</h2>
                    @if ($budget->stages->isEmpty())
                        <p class="small text-body-secondary">{{ __('budgets.no_stages') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table oc-table">
                                <thead><tr>
                                    <th scope="col">{{ __('budgets.fields.description') }}</th>
                                    <th scope="col">{{ __('budgets.fields.cost_type') }}</th>
                                    <th scope="col" class="text-end">{{ __('budgets.fields.quantity') }}</th>
                                    <th scope="col" class="text-end">{{ __('budgets.fields.unit_cost') }}</th>
                                    <th scope="col" class="text-end">{{ __('budgets.fields.item_total') }}</th>
                                    @if ($editable)<th scope="col"><span class="visually-hidden">{{ __('app.actions') }}</span></th>@endif
                                </tr></thead>
                                <tbody>
                                    @foreach ($budget->stages as $stage)
                                        <tr class="oc-stage-row">
                                            <th scope="rowgroup" colspan="4">{{ $stage->position }}. {{ $stage->name }}</th>
                                            <th class="text-end text-nowrap">{{ Format::money(\App\Support\Decimal::sum($stage->items->map(fn ($i) => (string) $i->total))) }}</th>
                                            @if ($editable)
                                                <th class="text-end">
                                                    <form method="POST" action="{{ route('budgets.stages.destroy', [$budget, $stage]) }}" data-oc-confirm="{{ __('budgets.confirm_remove_stage') }}">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('app.remove') }} {{ $stage->name }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                    </form>
                                                </th>
                                            @endif
                                        </tr>
                                        @forelse ($stage->items as $item)
                                            <tr>
                                                <td class="min-w-0 ps-4">{{ $item->description }}</td>
                                                <td class="small">{{ $item->cost_type->label() }}</td>
                                                <td class="text-end text-nowrap small">{{ Format::number($item->quantity, 2) }} {{ $item->unit->symbol }}</td>
                                                <td class="text-end text-nowrap small">{{ Format::money($item->unit_cost) }}</td>
                                                <td class="text-end text-nowrap">{{ Format::money($item->total) }}</td>
                                                @if ($editable)
                                                    <td class="text-end">
                                                        <form method="POST" action="{{ route('budgets.items.destroy', [$budget, $item]) }}">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('app.remove') }} {{ $item->description }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                                        </form>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr><td colspan="{{ $editable ? 6 : 5 }}" class="small text-body-secondary ps-4">{{ __('budgets.no_items') }}</td></tr>
                                        @endforelse
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($editable)
                        <hr>
                        <form method="POST" action="{{ route('budgets.stages.store', $budget) }}" class="row g-2 align-items-end" novalidate>
                            @csrf
                            <div class="col-md-8"><x-form.input name="name" id="stage_name" :label="__('budgets.fields.stage')" required maxlength="120" :help="__('budgets.stage_help')" /></div>
                            <div class="col-md-4 mb-3"><button type="submit" class="btn btn-outline-secondary w-100"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('budgets.add_stage') }}</button></div>
                        </form>

                        @if ($budget->stages->isNotEmpty())
                            {{-- RN-042 a RN-044 / CA-036: total do item calculado no servidor --}}
                            <form method="POST" action="{{ route('budgets.items.store', $budget) }}" novalidate>
                                @csrf
                                <h3 class="h6 fw-bold mt-2">{{ __('budgets.add_item') }}</h3>
                                <div class="row g-2">
                                    <div class="col-md-4"><x-form.select name="budget_stage_id" :label="__('budgets.fields.stage')" required :options="$budget->stages->pluck('name', 'id')" /></div>
                                    <div class="col-md-4"><x-form.select name="cost_type" :label="__('budgets.fields.cost_type')" required :options="App\Enums\CostType::options()" /></div>
                                    <div class="col-md-4">
                                        <label for="catalog" class="form-label fw-medium">{{ Str::ucfirst(__('budgets.fields.catalog')) }}</label>
                                        <select id="catalog" name="catalog" class="form-select" data-oc-fill-description="description">
                                            <option value="">{{ __('app.none') }}</option>
                                            @foreach ($catalog as $type => $options)
                                                <optgroup label="{{ __('catalog.kinds.'.$type.'s') }}">
                                                    @foreach ($options as $value => $label)<option value="{{ $value }}" @selected(old('catalog') === $value)>{{ $label }}</option>@endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        <div class="form-text">{{ __('budgets.catalog_help') }}</div>
                                    </div>
                                    <div class="col-md-12"><x-form.input name="description" :label="__('budgets.fields.description')" required maxlength="255" /></div>
                                    <div class="col-md-4"><x-form.select name="unit_id" :label="__('budgets.fields.unit_id')" required :placeholder="__('app.choose')" :options="$units" /></div>
                                    <div class="col-md-4"><x-form.input name="quantity" inputmode="decimal" :label="__('budgets.fields.quantity')" required /></div>
                                    <div class="col-md-4"><x-form.input name="unit_cost" inputmode="decimal" :label="__('budgets.fields.unit_cost')" required /></div>
                                </div>
                                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('budgets.add_item') }}</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-3 d-flex flex-column gap-3">
            @if ($editable)
                <form method="POST" action="{{ route('budgets.update', $budget) }}" class="card" novalidate>
                    @csrf @method('PUT')
                    <div class="card-body p-4">
                        <x-form.input name="description" id="budget_description" :label="__('budgets.fields.description')" :value="$budget->description" required maxlength="255" />
                        <x-form.input name="bdi_percent" inputmode="decimal" :label="__('budgets.fields.bdi_percent')" :value="$budget->bdi_percent" required :help="__('budgets.bdi_help')" />
                        <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('app.save') }}</button>
                    </div>
                </form>
            @endif

            {{-- RN-047: versões anteriores continuam disponíveis --}}
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('budgets.versions') }}</h2>
                    @foreach ($budget->versions as $v)
                        <div class="d-flex justify-content-between align-items-center gap-2 py-2 border-top small">
                            <a href="{{ route('budgets.show', $v) }}" @if ($v->id === $budget->id) aria-current="page" class="fw-bold" @endif>{{ __('budgets.version_short', ['n' => $v->version]) }}</a>
                            <span class="text-nowrap">{{ Format::money($v->total) }}</span>
                            <x-status :value="$v->status" class="oc-status--sm" />
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
