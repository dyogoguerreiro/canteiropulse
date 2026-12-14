{{-- Etapa 9: cronograma físico-financeiro do engenheiro, lido do Excel do orçamento (referência do previsto × realizado) --}}
@php use App\Support\Format; @endphp
<div class="card"><div class="card-body p-4">
    @php $canEditEngineer = $project->activeBudget()->exists() && auth()->user()->can('import', [\App\Models\Budget::class, $project]); @endphp
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-1">
        <h2 class="h5 fw-bold mb-0">{{ __('schedule.engineer.title') }}</h2>
        @if ($canEditEngineer)
            <a href="{{ route('schedule.engineer.edit', $project) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>{{ $engineer ? __('schedule.engineer.edit') : __('schedule.engineer.fill') }}</a>
        @endif
    </div>
    @if (! $engineer)
        <p class="text-body-secondary mb-0">{{ $canEditEngineer ? __('schedule.engineer.none_fill') : __('schedule.engineer.none') }}</p>
    @else
        <p class="small text-body-secondary mb-1">{{ $engineer['sheet'] ? __('schedule.engineer.help', ['sheet' => $engineer['sheet']]) : __('schedule.engineer.help_manual') }}</p>
        <p class="small text-body-secondary">{{ $engineer['start'] ? __('schedule.engineer.starts', ['date' => Format::date($engineer['start'])]) : __('schedule.engineer.no_start') }}</p>
        <p @class(['small', 'oc-diff-down' => $engineer['matches'], 'oc-diff-up' => ! $engineer['matches']])>
            <i @class(['bi me-1', 'bi-check-circle' => $engineer['matches'], 'bi-exclamation-triangle' => ! $engineer['matches']]) aria-hidden="true"></i>{{ $engineer['matches'] ? __('schedule.engineer.matches') : __('schedule.engineer.differs', ['schedule' => Format::money($engineer['total']), 'budget' => Format::money($engineer['budget_total'])]) }}
        </p>
        <div class="table-responsive">
            <table class="table oc-table table-sm small">
                <thead>
                    <tr>
                        <th scope="col">{{ __('budgets.columns.number') }}</th>
                        <th scope="col">{{ __('schedule.engineer.stage') }}</th>
                        <th scope="col" class="text-end">{{ __('schedule.engineer.total') }}</th>
                        @foreach ($engineer['periods'] as $p)
                            <th scope="col" class="text-end text-nowrap">{{ __('schedule.engineer.month', ['n' => $p['period']]) }}
                                @if ($p['start'])<span class="d-block fw-normal text-body-secondary">{{ $p['start']->translatedFormat('M/y') }}</span>@endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($engineer['rows'] as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row['number'] }}</td>
                            <td class="min-w-0">{{ $row['description'] }}</td>
                            <td class="text-end text-nowrap">{{ Format::money($row['total']) }}</td>
                            @foreach ($engineer['periods'] as $p)
                                @php $v = $row['values'][$p['period']] ?? null; @endphp
                                <td class="text-end text-nowrap">
                                    @if ($v && bccomp($v['value'], '0', 2) !== 0)
                                        {{ Format::money($v['value']) }}
                                        @if ($v['percent'] !== null)<span class="d-block text-body-secondary">{{ Format::percent($v['percent'], 1) }}</span>@endif
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th scope="row" colspan="2">{{ __('schedule.engineer.total') }}</th>
                        <td class="text-end text-nowrap fw-bold">{{ Format::money($engineer['total']) }}</td>
                        @foreach ($engineer['periods'] as $p)
                            <td class="text-end text-nowrap fw-bold">{{ Format::money($p['value']) }}<span class="d-block fw-normal text-body-secondary">{{ Format::percent($p['percent'], 1) }}</span></td>
                        @endforeach
                    </tr>
                    <tr>
                        <th scope="row" colspan="3">{{ __('schedule.engineer.accumulated') }}</th>
                        @foreach ($engineer['periods'] as $p)
                            <td class="text-end text-nowrap">{{ Format::money($p['accumulated']) }}<span class="d-block text-body-secondary">{{ Format::percent($p['accumulated_percent'], 1) }}</span></td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
    @endif
</div></div>
