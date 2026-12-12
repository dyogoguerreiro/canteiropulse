@php
    use App\Support\Format;
    $current = $service->composition;
    $categoryKey = fn (?string $category) => App\Services\Budgets\BudgetInputs::type($category);
    $rows = old('lines', $current?->inputs->map(fn ($i) => [
        'category' => $categoryKey($i->category), 'code' => $i->code === '-' ? '' : $i->code, 'description' => $i->description,
        'unit' => $i->unit, 'coefficient' => $i->coefficient !== null ? rtrim(rtrim((string) $i->coefficient, '0'), '.') : '',
        'unit_price' => $i->unit_price !== null ? rtrim(rtrim((string) $i->unit_price, '0'), '.') : '',
    ])->all() ?? []);
    $rows = array_values([...$rows, ...array_fill(0, 3, [])]);
    $categories = array_keys(App\Services\Budgets\CompositionService::CATEGORIES);
@endphp
<x-layouts.app :title="__('budgets.compositions.title')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('budgets.compositions.index', $project) }}">{{ __('budgets.compositions.back') }}</a></div>
        <h1 class="oc-page-header__title">{{ $service->number }} · {{ $service->description }}</h1>
        <div class="oc-page-header__meta">{{ trim($service->source.' '.$service->code) }} · {{ $service->unit }} · {{ Format::number($service->quantity ?? '0', 2) }}</div>
    </div>

    <div class="d-flex flex-column gap-3">
        {{-- Composição atual --}}
        <div class="card"><div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <h2 class="h6 fw-bold mb-0">{{ __('budgets.compositions.current') }}
                    @if ($current)<span class="badge text-bg-secondary ms-1">{{ __('budgets.compositions.origins.'.$current->origin) }}</span>@endif
                </h2>
                @if ($canEdit && ($current?->origin !== 'file' && ($current || $hasFileComposition)))
                    <form method="POST" action="{{ route('budgets.compositions.restore', [$project, $service]) }}" data-oc-confirm="{{ __('budgets.compositions.restore_confirm') }}">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>{{ __('budgets.compositions.restore') }}</button>
                    </form>
                @endif
            </div>
            @if ($current?->basedOn)
                <p class="small text-body-secondary">{{ __('budgets.compositions.based_on', ['code' => $current->basedOn->code, 'description' => $current->basedOn->description]) }}</p>
            @endif
            @if (! $current || $current->inputs->isEmpty())
                <p class="text-body-secondary mb-0">{{ __('budgets.compositions.none_current') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm small mb-1">
                        <thead><tr>
                            @foreach (['category', 'code', 'description', 'unit', 'coefficient', 'price', 'total'] as $c)
                                <th scope="col" @class(['text-end' => in_array($c, ['coefficient', 'price', 'total'])])>{{ __('budgets.columns.'.$c) }}</th>
                            @endforeach
                        </tr></thead>
                        <tbody>
                            @foreach ($current->inputs as $input)
                                <tr>
                                    <td>{{ $input->category }}</td><td class="text-nowrap">{{ $input->code }}</td><td>{{ $input->description }}</td><td>{{ $input->unit }}</td>
                                    <td class="text-end">{{ $input->coefficient !== null ? Format::number($input->coefficient, 4) : '' }}</td>
                                    <td class="text-end text-nowrap">{{ $input->unit_price !== null ? Format::money($input->unit_price) : '' }}</td>
                                    <td class="text-end text-nowrap">{{ $input->total !== null ? Format::money($input->total) : '' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="small text-body-secondary">{{ __('budgets.compositions.value', ['value' => Format::money($current->unit_cost ?? '0')]) }}</div>
            @endif
        </div></div>

        {{-- Base SEINFRA/SINAPI: pelo código e por descrição parecida --}}
        <div class="card"><div class="card-body p-4">
            @if ($byCode)
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="small"><span class="fw-bold">{{ __('budgets.compositions.by_code', ['code' => $byCode->code]) }}</span> · {{ $byCode->source }} {{ $byCode->version }} · {{ $byCode->description }}</div>
                    @if ($canEdit)
                        <form method="POST" action="{{ route('budgets.compositions.reference', [$project, $service]) }}">
                            @csrf <input type="hidden" name="reference_composition_id" value="{{ $byCode->id }}">
                            <button class="btn btn-sm btn-outline-primary text-nowrap">{{ __('budgets.compositions.use') }}</button>
                        </form>
                    @endif
                </div>
            @elseif ($service->code)
                <p class="small text-body-secondary">{{ __('budgets.compositions.by_code_none', ['code' => $service->code]) }}</p>
            @endif

            <form method="GET" action="{{ route('budgets.compositions.edit', [$project, $service]) }}" class="d-flex gap-2 mb-3" role="search">
                <label for="q" class="visually-hidden">{{ __('budgets.compositions.search') }}</label>
                <input type="search" id="q" name="q" value="{{ $search }}" maxlength="200" class="form-control form-control-sm" placeholder="{{ __('budgets.compositions.search') }}">
                <button class="btn btn-sm btn-outline-secondary text-nowrap"><i class="bi bi-search me-1" aria-hidden="true"></i>{{ __('budgets.compositions.search_button') }}</button>
            </form>
            @if ($candidates->isEmpty())
                <p class="small text-body-secondary mb-0">{{ $baseEmpty ? __('budgets.compositions.base_empty') : __('budgets.compositions.no_candidates') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table oc-table table-sm small">
                        <thead><tr>
                            <th scope="col">{{ __('budgets.columns.code') }}</th><th scope="col">{{ __('budgets.columns.description') }}</th>
                            <th scope="col">{{ __('budgets.columns.unit') }}</th><th scope="col" class="text-end">{{ __('budgets.compositions.score') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('budgets.compositions.use') }}</span></th>
                        </tr></thead>
                        <tbody>
                            @foreach ($candidates as $c)
                                <tr>
                                    <td class="text-nowrap"><span class="text-body-secondary">{{ $c->source }} {{ $c->version }}</span><br>{{ $c->code }}</td>
                                    <td>{{ $c->description }}</td><td>{{ $c->unit }}</td>
                                    <td class="text-end">{{ Format::number(min(100, (float) $c->score * 100), 0) }}%</td>
                                    <td class="text-end">
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('budgets.compositions.reference', [$project, $service]) }}">
                                                @csrf <input type="hidden" name="reference_composition_id" value="{{ $c->id }}">
                                                <button class="btn btn-sm btn-outline-primary text-nowrap">{{ __('budgets.compositions.use') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div></div>

        {{-- Montar à mão ou ajustar --}}
        @if ($canEdit)
            <div class="card"><div class="card-body p-4">
                <h2 class="h6 fw-bold mb-1">{{ __('budgets.compositions.edit_title') }}</h2>
                <p class="small text-body-secondary">{{ __('budgets.compositions.edit_help') }}</p>
                <form method="POST" action="{{ route('budgets.compositions.save', [$project, $service]) }}" novalidate>
                    @csrf @method('PUT')
                    @error('lines')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                    <div class="table-responsive">
                        <table class="table table-sm small align-middle" data-oc-rows>
                            <thead><tr>
                                <th scope="col">{{ __('budgets.columns.category') }}</th><th scope="col">{{ __('budgets.columns.code') }}</th>
                                <th scope="col">{{ __('budgets.columns.description') }}</th><th scope="col">{{ __('budgets.columns.unit') }}</th>
                                <th scope="col">{{ __('budgets.columns.coefficient') }}</th><th scope="col">{{ __('budgets.columns.price') }}</th>
                            </tr></thead>
                            <tbody>
                                @foreach ($rows as $n => $row)
                                    <tr data-oc-row>
                                        <td><select name="lines[{{ $n }}][category]" class="form-select form-select-sm" aria-label="{{ __('budgets.columns.category') }}">
                                            @foreach ($categories as $cat)<option value="{{ $cat }}" @selected(($row['category'] ?? 'material') === $cat)>{{ __('budgets.compositions.categories.'.$cat) }}</option>@endforeach
                                        </select></td>
                                        <td><input name="lines[{{ $n }}][code]" value="{{ $row['code'] ?? '' }}" maxlength="40" class="form-control form-control-sm" aria-label="{{ __('budgets.columns.code') }}"></td>
                                        <td><input name="lines[{{ $n }}][description]" value="{{ $row['description'] ?? '' }}" maxlength="500" @class(['form-control form-control-sm', 'is-invalid' => $errors->has("lines.$n.description")]) aria-label="{{ __('budgets.columns.description') }}"></td>
                                        <td><input name="lines[{{ $n }}][unit]" value="{{ $row['unit'] ?? '' }}" maxlength="20" class="form-control form-control-sm" aria-label="{{ __('budgets.columns.unit') }}"></td>
                                        <td><input name="lines[{{ $n }}][coefficient]" value="{{ $row['coefficient'] ?? '' }}" inputmode="decimal" @class(['form-control form-control-sm', 'is-invalid' => $errors->has("lines.$n.coefficient")]) aria-label="{{ __('budgets.columns.coefficient') }}"></td>
                                        <td><input name="lines[{{ $n }}][unit_price]" value="{{ $row['unit_price'] ?? '' }}" inputmode="decimal" @class(['form-control form-control-sm', 'is-invalid' => $errors->has("lines.$n.unit_price")]) aria-label="{{ __('budgets.columns.price') }}"></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @foreach ($errors->get('lines.*') as $messages)<div class="text-danger small">{{ $messages[0] }}</div>@endforeach
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-oc-add-row><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('budgets.compositions.add_line') }}</button>
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('budgets.compositions.save') }}</button>
                    </div>
                </form>
            </div></div>
        @endif
    </div>
</x-layouts.app>
