@php($fmt = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $budget->code }} v{{ $budget->version }}</title>
    {{-- RF-132 / RF-134: relatório do orçamento. O dompdf só entende CSS simples embutido --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .logo { max-height: 40px; max-width: 160px; margin-bottom: 6px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .r { text-align: right; white-space: nowrap; }
        .stage th { background: #e5e7eb; }
        .total th, .total td { font-weight: bold; }
        .summary { width: 50%; margin-left: 50%; }
    </style>
</head>
<body>
    @if ($logo = $budget->organization->logoDataUri())
        <img class="logo" src="{{ $logo }}" alt="">
    @endif
    <div class="muted">{{ $budget->organization->name }}</div>
    <h1>{{ __('budgets.pdf_title') }} {{ $budget->code }} — {{ __('budgets.version_short', ['n' => $budget->version]) }}</h1>
    <div>{{ Str::ucfirst(__('budgets.fields.project_id')) }}: {{ $budget->project->code }} – {{ $budget->project->name }} ({{ $budget->project->city }}/{{ $budget->project->state }})</div>
    <div>{{ Str::ucfirst(__('budgets.fields.status')) }}: {{ $budget->status->label() }}
        @if ($budget->approved_at) · {{ __('budgets.approved_by', ['name' => $budget->approver?->name, 'date' => $fmt::dateTime($budget->approved_at)]) }} @endif
    </div>
    @if ($budget->description)<div class="muted">{{ $budget->description }}</div>@endif

    <table>
        <thead>
            <tr>
                <th>{{ Str::ucfirst(__('budgets.fields.description')) }}</th>
                <th>{{ Str::ucfirst(__('budgets.fields.cost_type')) }}</th>
                <th class="r">{{ Str::ucfirst(__('budgets.fields.quantity')) }}</th>
                <th class="r">{{ Str::ucfirst(__('budgets.fields.unit_cost')) }}</th>
                <th class="r">{{ Str::ucfirst(__('budgets.fields.item_total')) }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($budget->stages as $stage)
                <tr class="stage"><th colspan="5">{{ $loop->iteration }}. {{ $stage->name }}</th></tr>
                @foreach ($stage->items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->cost_type->label() }}</td>
                        <td class="r">{{ $fmt::number($item->quantity, 2) }} {{ $item->unit?->symbol }}</td>
                        <td class="r">{{ $fmt::money($item->unit_cost) }}</td>
                        <td class="r">{{ $fmt::money($item->total) }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td colspan="4">{{ __('budgets.stage_subtotal') }}</td>
                    <td class="r">{{ $fmt::money(\App\Support\Decimal::sum($stage->items->map(fn ($i) => (string) $i->total))) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- RN-043 a RN-045: custo direto, BDI e total --}}
    <table class="summary">
        <tr><th>{{ __('budgets.direct_cost') }}</th><td class="r">{{ $fmt::money($budget->direct_cost) }}</td></tr>
        <tr><th>{{ __('budgets.fields.bdi_percent') }}</th><td class="r">{{ $fmt::percent($budget->bdi_percent, 2) }}</td></tr>
        <tr><th>{{ __('budgets.bdi_amount') }}</th><td class="r">{{ $fmt::money($budget->bdiAmount()) }}</td></tr>
        <tr class="total"><th>{{ Str::ucfirst(__('budgets.fields.total')) }}</th><td class="r">{{ $fmt::money($budget->total) }}</td></tr>
    </table>

    <p class="muted">{{ __('budgets.pdf_generated', ['date' => $fmt::dateTime(now())]) }}</p>
</body>
</html>
