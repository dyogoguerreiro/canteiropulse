@php
    use App\Support\Format;
    $money = fn (?string $v) => $v === null ? '—' : Format::money($v);
    $month = fn (?string $ymd) => $ymd ? substr($ymd, 5, 2).'/'.substr($ymd, 0, 4) : '—';
@endphp
<x-layouts.app :title="__('budgets.import.title')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'budget']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ $result ? __('budgets.import.review_title') : __('budgets.import.title') }}</h1>
        <div class="oc-page-header__meta">{{ $result ? __('budgets.import.review_help') : __('budgets.import.help') }}</div>
    </div>

    @if (! $result)
        {{-- Passo 1: enviar o Excel --}}
        <div class="card"><div class="card-body p-4">
            <form method="POST" action="{{ route('budgets.import.upload', $project) }}" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="row g-3">
                    @foreach (['budget_file' => true, 'compositions_file' => false] as $field => $required)
                        <div class="col-lg-6">
                            <label for="{{ $field }}" class="form-label fw-medium">{{ Str::ucfirst(__('budgets.fields.'.$field)) }} @if ($required)<span class="text-danger" aria-hidden="true">*</span>@endif</label>
                            <input type="file" id="{{ $field }}" name="{{ $field }}" accept=".xlsx,.xlsm" @if ($required) required @endif
                                @class(['form-control', 'is-invalid' => $errors->has($field)]) aria-describedby="{{ $field }}_help">
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div id="{{ $field }}_help" class="form-text">{{ __($field === 'budget_file' ? 'budgets.import.budget_help' : 'budgets.import.compositions_help') }}</div>
                        </div>
                    @endforeach
                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="labor_contract" name="labor_contract" value="1" @checked(old('labor_contract')) aria-describedby="labor_contract_help">
                            <label class="form-check-label" for="labor_contract">{{ __('budgets.import.labor_contract') }}</label>
                            <div id="labor_contract_help" class="form-text">{{ __('budgets.import.labor_contract_help') }}</div>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-4"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('budgets.import.send') }}</button>
            </form>
        </div></div>
    @else
        {{-- Passo 2: conferir e escolher a aba --}}
        @if ($result['warnings'] !== [])
            <div class="alert alert-warning" role="status">
                <div class="fw-bold mb-1">{{ __('budgets.warnings') }}</div>
                <ul class="mb-0 small">@foreach ($result['warnings'] as $w)<li>{{ $w }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($result['applied_mapping'] ?? null)
            <div class="alert alert-info small" role="status"><i class="bi bi-table me-1" aria-hidden="true"></i>{{ __('budgets.import.applied_mapping', ['name' => $result['applied_mapping']]) }}</div>
        @endif

        @if ($result['budgets'] === [])
            @if (($result['previews'] ?? []) !== [])
                @include('budgets.partials.mapping')
            @endif
            <div class="card mt-3"><div class="card-body p-4">
                <p class="mb-3">{{ __('budgets.import.nothing_found') }}</p>
                <a href="{{ route('budgets.import.create', $project) }}" class="btn btn-outline-secondary">{{ __('budgets.import.other_file') }}</a>
            </div></div>
        @else
            <form method="POST" action="{{ route('budgets.import.confirm', [$project, $token]) }}">
                @csrf
                <fieldset>
                    <legend class="h6 fw-bold mb-3">{{ __('budgets.import.choose_sheet') }}</legend>
                    @error('sheet')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <div class="d-flex flex-column gap-3">
                        @foreach ($result['budgets'] as $i => $b)
                            @php
                                $levels = array_count_values(array_column($b['items'], 'level'));
                                $diff = bcsub($b['computed_total'], $b['declared_total'] ?? '0', 2);
                                $match = bccomp(ltrim($diff, '-'), App\Services\Budgets\Import\BudgetWorkbookReader::TOTAL_TOLERANCE, 2) <= 0;
                            @endphp
                            <div class="card"><div class="card-body p-4">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="sheet" id="sheet_{{ $i }}" value="{{ $i }}" @checked($i === 0)>
                                    <label class="form-check-label fw-bold" for="sheet_{{ $i }}">{{ __('budgets.sheet') }} {{ $b['sheet'] }}
                                        @if ($b['regime'])<span class="badge text-bg-secondary ms-1">{{ __('budgets.regimes.'.$b['regime']) }}</span>@endif
                                        <span class="badge text-bg-secondary ms-1">{{ __('budgets.formats.'.($b['format'] ?? 'office')) }}</span>
                                        @if (($result['meta']['kind'] ?? 'budget') === 'labor_contract')<span class="badge text-bg-warning ms-1">{{ __('budgets.kinds.labor_contract') }}</span>@endif
                                    </label>
                                </div>
                                <dl class="row small mb-3">
                                    <dt class="col-sm-3">{{ __('budgets.work') }}</dt><dd class="col-sm-9">{{ $b['work'] ?? '—' }} @if ($b['municipality'])· {{ $b['municipality'] }}@endif</dd>
                                    <dt class="col-sm-3">{{ __('budgets.tables') }}</dt>
                                    <dd class="col-sm-9">{{ collect($b['tables'])->map(fn ($t) => trim($t['source'].' '.$t['ref'].' '.($t['reference'] ? '('.$month($t['reference'].'-01').')' : '')))->join(' + ') ?: '—' }}</dd>
                                    <dt class="col-sm-3">{{ __('budgets.bdi') }}</dt><dd class="col-sm-9">{{ $b['bdi_percent'] !== null ? Format::number($b['bdi_percent'], 2).'%' : '—' }}</dd>
                                    <dt class="col-sm-3">{{ __('budgets.budget_date') }}</dt><dd class="col-sm-9">{{ $month($b['budget_date']) }}</dd>
                                    <dt class="col-sm-3">{{ __('budgets.stages') }} / {{ __('budgets.services') }}</dt><dd class="col-sm-9">{{ $levels[1] ?? 0 }} / {{ $levels[3] ?? 0 }}</dd>
                                    <dt class="col-sm-3">{{ __('budgets.with_composition') }}</dt><dd class="col-sm-9">{{ $result['links'][$i]['with_composition'] }} / {{ $result['links'][$i]['services'] }}</dd>
                                    @php $sched = isset($result['schedule_for'][$i]) ? $result['schedules'][$result['schedule_for'][$i]] : null; @endphp
                                    <dt class="col-sm-3">{{ __('budgets.import.schedule') }}</dt>
                                    <dd class="col-sm-9">
                                        @if ($sched)
                                            {{ __('budgets.import.schedule_found', ['sheet' => $sched['sheet'], 'periods' => $sched['periods'], 'days' => $sched['period_days'], 'total' => $money($sched['total'])]) }}
                                            @php $schedOk = $result['schedule_matches'][$i] ?? false; @endphp
                                            <span @class(['d-block', 'oc-diff-down' => $schedOk, 'oc-diff-up' => ! $schedOk])>{{ $schedOk ? __('budgets.import.schedule_matches') : __('budgets.import.schedule_differs') }}</span>
                                            @foreach ($sched['warnings'] as $w)<span class="d-block text-warning">{{ $w }}</span>@endforeach
                                        @else
                                            <span class="text-body-secondary">{{ __('budgets.import.schedule_none') }}</span>
                                        @endif
                                    </dd>
                                </dl>
                                <div class="row g-2 mb-2">
                                    <div class="col-sm-6"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('budgets.computed_total') }}</div><div class="fs-5 fw-bold">{{ $money($b['computed_total']) }}</div></div></div>
                                    <div class="col-sm-6"><div class="oc-kpi-mini"><div class="small text-body-secondary">{{ __('budgets.declared_total') }}</div><div class="fs-5 fw-bold">{{ $money($b['declared_total']) }}</div></div></div>
                                </div>
                                <p @class(['small mb-2', 'oc-diff-down' => $match, 'oc-diff-up' => ! $match])>
                                    <i @class(['bi me-1', 'bi-check-circle' => $match, 'bi-exclamation-triangle' => ! $match]) aria-hidden="true"></i>{{ $match ? __('budgets.totals_match') : __('budgets.totals_differ') }}
                                </p>
                                @if ($b['warnings'] !== [])
                                    <ul class="small text-warning mb-2">@foreach ($b['warnings'] as $w)<li>{{ $w }}</li>@endforeach</ul>
                                @endif
                                <details>
                                    <summary class="small">{{ __('budgets.import.preview_items', ['count' => count($b['items'])]) }}</summary>
                                    <div class="table-responsive mt-2">
                                        <table class="table oc-table table-sm small">
                                            <thead><tr>
                                                @foreach (['number', 'code', 'description', 'unit', 'quantity', 'total'] as $c)
                                                    <th scope="col" @class(['text-end' => in_array($c, ['quantity', 'total'])])>{{ __('budgets.columns.'.$c) }}</th>
                                                @endforeach
                                            </tr></thead>
                                            <tbody>
                                                @foreach ($b['items'] as $item)
                                                    <tr @class(['fw-bold' => $item['level'] < 3])>
                                                        <td class="text-nowrap">{{ $item['number'] }}</td>
                                                        <td class="text-nowrap">{{ $item['code'] }}</td>
                                                        <td class="min-w-0">{{ $item['description'] }}</td>
                                                        <td>{{ $item['unit'] }}</td>
                                                        <td class="text-end text-nowrap">{{ $item['quantity'] !== null ? Format::number($item['quantity'], 2) : '' }}</td>
                                                        <td class="text-end text-nowrap">{{ $item['total'] !== null ? Format::money($item['total']) : '' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </details>
                            </div></div>
                        @endforeach
                    </div>
                </fieldset>
                @if ($project->activeBudget)
                    <p class="small text-body-secondary mt-3 mb-0">{{ __('budgets.import.confirm_revision') }}</p>
                @endif
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1" aria-hidden="true"></i>{{ __('budgets.import.confirm') }}</button>
                    <a href="{{ route('budgets.import.create', $project) }}" class="btn btn-outline-secondary">{{ __('budgets.import.other_file') }}</a>
                </div>
            </form>
        @endif
    @endif
</x-layouts.app>
