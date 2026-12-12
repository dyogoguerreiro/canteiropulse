@php
    use App\Support\Format;
    $pending = collect($statuses)->filter(fn ($s) => $s === 'none')->count();
    $badge = ['file' => 'text-bg-secondary', 'reference' => 'text-bg-info', 'manual' => 'text-bg-primary', 'adapted' => 'text-bg-primary', 'base_code' => 'text-bg-info', 'none' => 'text-bg-warning'];
@endphp
<x-layouts.app :title="__('budgets.compositions.title')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'budget']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ __('budgets.compositions.title') }}</h1>
        <div class="oc-page-header__meta">{{ __('budgets.compositions.help') }}</div>
    </div>

    @if ($budget->isLaborContract())
        <div class="alert alert-info small" role="status">{{ __('budgets.compositions.labor_contract_note') }}</div>
    @endif

    <div class="card"><div class="card-body p-4">
        @if ($pending > 0)
            <p class="small text-warning"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ __('budgets.compositions.pending_count', ['count' => $pending]) }}</p>
        @endif
        <div class="table-responsive">
            <table class="table oc-table">
                <thead><tr>
                    <th scope="col">{{ __('budgets.columns.number') }}</th>
                    <th scope="col">{{ __('budgets.columns.code') }}</th>
                    <th scope="col">{{ __('budgets.compositions.service') }}</th>
                    <th scope="col">{{ __('budgets.columns.unit') }}</th>
                    <th scope="col" class="text-end">{{ __('budgets.columns.quantity') }}</th>
                    <th scope="col">{{ __('budgets.compositions.status') }}</th>
                    <th scope="col"><span class="visually-hidden">{{ __('budgets.compositions.open') }}</span></th>
                </tr></thead>
                <tbody>
                    @foreach ($budget->items as $item)
                        @continue(! isset($statuses[$item->id]))
                        <tr>
                            <td class="text-nowrap">{{ $item->number }}</td>
                            <td class="small text-nowrap"><span class="text-body-secondary">{{ $item->source }}</span><br>{{ $item->code }}</td>
                            <td class="min-w-0">{{ $item->description }}</td>
                            <td>{{ $item->unit }}</td>
                            <td class="text-end text-nowrap">{{ $item->quantity !== null ? Format::number($item->quantity, 2) : '' }}</td>
                            <td><span class="badge {{ $badge[$statuses[$item->id]] }}">{{ __('budgets.compositions.origins.'.$statuses[$item->id]) }}</span></td>
                            <td class="text-end"><a href="{{ route('budgets.compositions.edit', [$project, $item]) }}" class="btn btn-sm btn-outline-secondary text-nowrap">{{ __('budgets.compositions.open') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div></div>
</x-layouts.app>
