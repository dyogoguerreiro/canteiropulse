{{-- Cronograma do engenheiro editável (etapa × mês), no formato da aba CRONOGRAMA dos orçamentos-modelo --}}
@php use App\Support\Format; @endphp
<x-layouts.app :title="__('schedule.engineer.edit_title')">
    <div class="oc-page-header mb-3">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ __('schedule.engineer.edit_title') }}</h1>
        <div class="oc-page-header__meta">{{ __('schedule.engineer.edit_help') }}</div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger small" role="alert">{{ $errors->first() }}</div>
    @endif
    @if ($suggested)
        <div class="alert alert-info small" role="status"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>{{ __('schedule.engineer.suggested_note') }}</div>
    @endif

    {{-- Prazo e sugestão (GET: só recarrega a grade, nada é gravado) --}}
    <form method="GET" action="{{ route('schedule.engineer.edit', $project) }}" class="card mb-3"><div class="card-body p-3 d-flex flex-wrap align-items-end gap-2">
        <div>
            <label for="months" class="form-label small mb-1">{{ __('schedule.engineer.months') }}</label>
            <input id="months" name="months" type="number" min="1" max="{{ \App\Services\Schedule\EngineerSchedulePlanner::MAX_MONTHS }}" value="{{ $months }}" class="form-control form-control-sm oc-w-sm">
        </div>
        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>{{ __('schedule.engineer.apply_months') }}</button>
        <button type="submit" name="suggest" value="1" class="btn btn-sm btn-outline-primary" data-oc-confirm-button="{{ __('schedule.engineer.suggest_confirm') }}"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>{{ __('schedule.engineer.suggest') }}</button>
        <span class="small text-body-secondary ms-auto">{{ __('schedule.engineer.budget_total') }}: <strong>{{ Format::money($budget->declared_total) }}</strong></span>
    </div></form>

    <form method="POST" action="{{ route('schedule.engineer.update', $project) }}" data-oc-grid data-currency="{{ app(\App\Services\Organizations\CurrentOrganization::class)->get()?->setting('currency') ?? 'BRL' }}">
        @csrf @method('PUT')
        <input type="hidden" name="months" value="{{ $months }}">
        <div class="card"><div class="card-body p-0">
            <div class="table-responsive oc-grid-wrap">
                <table class="table oc-table oc-grid table-sm small mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="oc-grid__sticky">{{ __('budgets.columns.number') }}</th>
                            <th scope="col" class="oc-grid__sticky oc-grid__desc">{{ __('schedule.engineer.stage') }}</th>
                            <th scope="col" class="text-end oc-grid__total">{{ __('schedule.engineer.total') }}</th>
                            @foreach ($periods as $p => $date)
                                <th scope="col" class="text-center text-nowrap">{{ __('schedule.engineer.month', ['n' => $p]) }}
                                    @if ($date)<span class="d-block fw-normal text-body-secondary">{{ $date->translatedFormat('M/y') }}</span>@endif
                                </th>
                            @endforeach
                            <th scope="col" class="text-end">{{ __('schedule.engineer.row_sum') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stages as $stage)
                            <tr data-oc-grid-row data-total="{{ $stage['total'] }}">
                                <td class="oc-grid__sticky text-nowrap">{{ $stage['number'] }}</td>
                                <td class="oc-grid__sticky oc-grid__desc">{{ $stage['description'] }}<span class="d-block text-body-secondary">{{ Format::percent($stage['share'], 2) }} {{ __('schedule.engineer.of_total') }}</span></td>
                                <td class="text-end text-nowrap">{{ Format::money($stage['total']) }}</td>
                                @foreach ($periods as $p => $date)
                                    @php $v = old("percent.{$stage['id']}.$p", $percents[$stage['id']][$p] ?? ''); @endphp
                                    <td class="oc-grid__cell">
                                        <input type="text" inputmode="decimal" name="percent[{{ $stage['id'] }}][{{ $p }}]" value="{{ $v !== '' ? str_replace('.', ',', $v) : '' }}"
                                               class="form-control form-control-sm text-end" data-oc-grid-input data-period="{{ $p }}"
                                               aria-label="{{ __('schedule.engineer.cell_label', ['stage' => $stage['number'], 'n' => $p]) }}" placeholder="%">
                                        <span class="d-block text-end text-body-secondary oc-grid__value" data-oc-grid-value></span>
                                    </td>
                                @endforeach
                                <td class="text-end text-nowrap fw-bold" data-oc-grid-sum></td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row" colspan="2" class="oc-grid__sticky">{{ __('schedule.engineer.month_total') }}</th>
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($budget->declared_total) }}</td>
                            @foreach ($periods as $p => $date)
                                <td class="text-end text-nowrap fw-bold" data-oc-grid-period="{{ $p }}"></td>
                            @endforeach
                            <td></td>
                        </tr>
                        <tr>
                            <th scope="row" colspan="3" class="oc-grid__sticky">{{ __('schedule.engineer.accumulated') }}</th>
                            @foreach ($periods as $p => $date)
                                <td class="text-end text-nowrap" data-oc-grid-acc="{{ $p }}"></td>
                            @endforeach
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div></div>
        <p class="small text-body-secondary mt-2 mb-3">{{ __('schedule.engineer.grid_hint') }}</p>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ __('schedule.engineer.save') }}</button>
            <a href="{{ route('projects.show', [$project, 'tab' => 'schedule', 'view' => 'engineer']) }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
