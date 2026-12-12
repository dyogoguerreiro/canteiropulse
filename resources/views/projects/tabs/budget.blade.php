@php
    use App\Support\Format;
    $canImport = auth()->user()->can('import', [App\Models\Budget::class, $project]);
@endphp
<div class="d-flex flex-column gap-3">
    @if (! $budget)
        <div class="card"><div class="card-body p-4 text-center">
            <i class="bi bi-file-earmark-spreadsheet fs-1 text-body-secondary" aria-hidden="true"></i>
            <h2 class="h5 fw-bold mt-2">{{ __('budgets.empty_title') }}</h2>
            <p class="text-body-secondary mx-auto oc-measure">{{ __('budgets.empty_text') }}</p>
            @if ($canImport)
                <a href="{{ route('budgets.import.create', $project) }}" class="btn btn-primary"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('budgets.import_button') }}</a>
            @endif
        </div></div>
    @else
        {{-- Resumo do orçamento importado --}}
        <div class="card"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div class="min-w-0">
                    <h2 class="h6 fw-bold mb-1">{{ __('budgets.title') }} · {{ __('budgets.revision', ['n' => $budget->revision]) }}</h2>
                    <div class="small text-body-secondary">{{ __('budgets.imported_by', ['name' => $budget->importer?->name, 'date' => Format::dateTime($budget->created_at)]) }}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('budgets.compositions.index', $project) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-list-check me-1" aria-hidden="true"></i>{{ __('budgets.compositions.button') }}</a>
                    @if ($canImport)
                        <a href="{{ route('budgets.import.create', $project) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('budgets.reimport_button') }}</a>
                    @endif
                </div>
            </div>
            <div class="row g-3 small">
                <div class="col-sm-6 col-xl-3"><div class="text-body-secondary">{{ __('budgets.file') }}</div><div class="text-break">{{ $budget->file_name }} · {{ $budget->sheet }}</div></div>
                <div class="col-sm-6 col-xl-3"><div class="text-body-secondary">{{ __('budgets.tables') }}</div>
                    <div>{{ collect($budget->price_tables)->map(fn ($t) => trim($t['source'].' '.$t['ref']))->join(' + ') ?: '—' }}
                        @if ($budget->regime) · {{ __('budgets.regimes.'.$budget->regime) }}@endif</div></div>
                <div class="col-sm-6 col-xl-3"><div class="text-body-secondary">{{ __('budgets.bdi') }}</div><div>{{ $budget->bdi_percent !== null ? Format::number($budget->bdi_percent, 2).'%' : '—' }}</div></div>
                <div class="col-sm-6 col-xl-3"><div class="text-body-secondary">{{ __('budgets.declared_total') }}</div><div class="fs-5 fw-bold">{{ Format::money($budget->declared_total) }}</div></div>
                <div class="col-sm-6 col-xl-3"><div class="text-body-secondary">{{ __('budgets.format') }}</div><div>{{ __('budgets.formats.'.$budget->source_format) }}</div></div>
                <div class="col-sm-6 col-xl-3"><div class="text-body-secondary">{{ __('budgets.kind') }}</div><div>{{ __('budgets.kinds.'.$budget->kind) }}</div></div>
                <div class="col-sm-12 col-xl-6"><div class="text-body-secondary">{{ __('budgets.import.schedule') }}</div>
                    <div>@if ($budget->schedule_sheet)<a href="{{ route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']) }}">{{ $budget->schedule_sheet }} · {{ Format::money($budget->schedule_total) }}</a>@else<span class="text-body-secondary">{{ __('budgets.import.schedule_none') }}</span>@endif</div></div>
            </div>
            @if ($budget->warnings)
                <ul class="small text-warning mt-3 mb-0">@foreach ($budget->warnings as $w)<li>{{ $w }}</li>@endforeach</ul>
            @endif
            <p class="small text-body-secondary mt-3 mb-0"><i class="bi bi-lock me-1" aria-hidden="true"></i>{{ __('budgets.read_only') }}</p>
        </div></div>

        {{-- Duas visões do orçamento: estrutura (EAP) e insumos destrinchados (etapa 2) --}}
        <ul class="nav nav-pills oc-tabs">
            @foreach (['structure' => 'bi-diagram-3', 'inputs' => 'bi-boxes'] as $key => $icon)
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => $budgetView === $key]) href="{{ route('projects.show', [$project, 'tab' => 'budget', 'view' => $key === 'inputs' ? 'inputs' : null]) }}" @if ($budgetView === $key) aria-current="page" @endif>
                        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ __('budgets.inputs_view.'.$key) }}
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($budgetView === 'inputs')
            @include('projects.tabs.budget-inputs')
        @else
        {{-- Estrutura (EAP): etapas, subetapas e serviços, com a composição de cada serviço --}}
        <div class="card"><div class="card-body p-4">
            <div class="table-responsive">
                <table class="table oc-table">
                    <thead><tr>
                        @foreach (['number', 'code', 'description', 'unit', 'quantity', 'unit_price', 'total'] as $c)
                            <th scope="col" @class(['text-end' => in_array($c, ['quantity', 'unit_price', 'total'])])>{{ __('budgets.columns.'.$c) }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody>
                        @foreach ($budget->items as $item)
                            @if (! $item->isService())
                                <tr class="oc-budget-group oc-budget-group--{{ $item->level }}">
                                    <th scope="row" class="text-nowrap">{{ $item->number }}</th>
                                    <td colspan="5" class="fw-bold">{{ $item->description }}</td>
                                    <td class="text-end text-nowrap fw-bold">{{ $item->total !== null ? Format::money($item->total) : '' }}</td>
                                </tr>
                            @else
                                <tr>
                                    <td class="text-nowrap">{{ $item->number }}</td>
                                    <td class="small text-nowrap"><span class="text-body-secondary">{{ $item->source }}</span><br>{{ $item->code }}</td>
                                    <td class="min-w-0">{{ $item->description }}</td>
                                    <td>{{ $item->unit }}</td>
                                    <td class="text-end text-nowrap">{{ $item->quantity !== null ? Format::number($item->quantity, 2) : '' }}</td>
                                    <td class="text-end text-nowrap">{{ $item->unit_price !== null ? Format::money($item->unit_price) : '' }}</td>
                                    <td class="text-end text-nowrap">{{ $item->total !== null ? Format::money($item->total) : '' }}</td>
                                </tr>
                                @if ($item->composition)
                                    {{-- Composição numa linha própria, de largura total, para não alargar a tabela --}}
                                    <tr class="oc-budget-composition">
                                        <td></td>
                                        <td colspan="6" class="pt-0">
                                            <details>
                                                <summary class="small">{{ __('budgets.show_composition') }} ({{ $item->composition->inputs->count() }}) · {{ __('budgets.compositions.origins.'.$item->composition->origin) }}</summary>
                                                <div class="table-responsive">
                                                    <table class="table table-sm small mt-2 mb-1">
                                                        <thead><tr>
                                                            @foreach (['category', 'code', 'description', 'unit', 'coefficient', 'price', 'total'] as $c)
                                                                <th scope="col" @class(['text-end' => in_array($c, ['coefficient', 'price', 'total'])])>{{ __('budgets.columns.'.$c) }}</th>
                                                            @endforeach
                                                        </tr></thead>
                                                        <tbody>
                                                            @foreach ($item->composition->inputs as $input)
                                                                <tr>
                                                                    <td>{{ $input->category }}</td>
                                                                    <td class="text-nowrap">{{ $input->code }}</td>
                                                                    <td>{{ $input->description }}</td>
                                                                    <td>{{ $input->unit }}</td>
                                                                    <td class="text-end">{{ $input->coefficient !== null ? Format::number($input->coefficient, 4) : '' }}</td>
                                                                    <td class="text-end text-nowrap">{{ $input->unit_price !== null ? Format::money($input->unit_price) : '' }}</td>
                                                                    <td class="text-end text-nowrap">{{ $input->total !== null ? Format::money($input->total) : '' }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                                <div class="small text-body-secondary mb-2">{{ __('budgets.composition_value', ['value' => Format::money($item->composition->unit_cost ?? '0')]) }}</div>
                                            </details>
                                        </td>
                                    </tr>
                                @endif
                            @endif
                        @endforeach
                    </tbody>
                    <tfoot><tr>
                        <th scope="row" colspan="6">{{ __('budgets.declared_total') }}</th>
                        <td class="text-end text-nowrap fw-bold">{{ Format::money($budget->declared_total) }}</td>
                    </tr></tfoot>
                </table>
            </div>
        </div></div>
        @endif
    @endif
</div>
