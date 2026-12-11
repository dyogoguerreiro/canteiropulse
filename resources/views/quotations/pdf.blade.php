@php($fmt = \App\Support\Format::class)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation->code }}</title>
    {{-- CA-034: relatório da cotação. O dompdf só entende CSS simples embutido --}}
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 4px 6px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; }
        .r { text-align: right; }
        .best { background: #dcfce7; }
        .total td, .total th { font-weight: bold; }
        .box { border: 1px solid #d1d5db; padding: 6px 8px; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="muted">{{ $quotation->organization->name }}</div>
    <h1>{{ __('quotations.pdf_title') }} {{ $quotation->code }}</h1>
    <div>{{ __('quotations.fields.project_id') }}: {{ $quotation->project->code }} – {{ $quotation->project->name }} ({{ $quotation->project->city }}/{{ $quotation->project->state }})</div>
    <div>{{ __('quotations.fields.quotation_date') }}: {{ $fmt::date($quotation->quotation_date) }} · {{ __('quotations.fields.status') }}: {{ $quotation->status->label() }}</div>
    <div class="muted">{{ $quotation->description }}</div>

    <table>
        <thead>
            <tr>
                <th>{{ __('quotations.fields.description_item') }}</th>
                <th class="r">{{ __('quotations.fields.quantity') }}</th>
                @foreach ($proposals as $p)
                    <th class="r">{{ $p->supplier->displayName() }} ({{ __('quotations.revision_short', ['n' => $p->revision]) }})
                        @if (in_array($p->id, $lowest, true))<br>{{ __('quotations.lowest') }}@endif
                        @if ($p->id === $quotation->selected_proposal_id)<br>{{ __('quotations.chosen') }}@endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="r">{{ $fmt::number($item->quantity, 2) }} {{ $item->unit->symbol }}</td>
                    @foreach ($proposals as $p)
                        @php($price = $prices[$p->id]->get($item->id))
                        <td class="r">{{ $price ? $fmt::money($price->unit_price).' → '.$fmt::money($price->subtotal) : __('quotations.not_quoted') }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            @foreach (['items_total' => 'subtotal', 'freight' => 'freight', 'discount' => 'discount', 'total' => 'total'] as $field => $label)
                <tr @class(['total' => $field === 'total'])>
                    <th colspan="2">{{ Str::ucfirst(__('quotations.fields.'.$label)) }}</th>
                    @foreach ($proposals as $p)<td @class(['r', 'best' => $field === 'total' && in_array($p->id, $lowest, true)])>{{ $fmt::money($p->{$field}) }}</td>@endforeach
                </tr>
            @endforeach
            <tr>
                <th colspan="2">{{ Str::ucfirst(__('quotations.fields.delivery_days')) }}</th>
                @foreach ($proposals as $p)<td class="r">{{ $p->delivery_days ?? '—' }}</td>@endforeach
            </tr>
            <tr>
                <th colspan="2">{{ Str::ucfirst(__('quotations.fields.payment_terms')) }}</th>
                @foreach ($proposals as $p)<td class="r">{{ $p->payment_terms ?: '—' }}</td>@endforeach
            </tr>
            <tr>
                <th colspan="2">{{ Str::ucfirst(__('quotations.fields.valid_until')) }}</th>
                @foreach ($proposals as $p)<td class="r">{{ $fmt::date($p->valid_until) ?: '—' }}</td>@endforeach
            </tr>
        </tfoot>
    </table>

    @if ($quotation->selected_proposal_id)
        <div class="box">
            {{ __('quotations.selected_by', ['name' => $quotation->selector?->name, 'date' => $fmt::dateTime($quotation->selected_at)]) }}
            @if ($quotation->selection_justification)<br>{{ Str::ucfirst(__('quotations.fields.justification')) }}: {{ $quotation->selection_justification }}@endif
        </div>
    @endif
    <p class="muted">{{ __('quotations.pdf_generated', ['date' => $fmt::dateTime(now())]) }}</p>
</body>
</html>
