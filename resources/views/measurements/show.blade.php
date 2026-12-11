@php use App\Support\Format; $editable = auth()->user()->can('update', $measurement); @endphp
<x-layouts.app :title="__('measurements.number', ['number' => $measurement->number])">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'measurements']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ __('measurements.number', ['number' => $measurement->number]) }}
            <span @class(['badge align-middle fs-6', 'text-bg-success' => ! $measurement->isDraft(), 'text-bg-secondary' => $measurement->isDraft()])>{{ __('measurements.status.'.$measurement->status) }}</span></h1>
        <div class="oc-page-header__meta">
            {{ Format::date($measurement->period_start) }} – {{ Format::date($measurement->period_end) }}
            · {{ __('measurements.fields.total') }}: <strong>{{ Format::money($measurement->total) }}</strong>
            @if ($measurement->approver) · {{ __('measurements.approved_by', ['name' => $measurement->approver->name, 'date' => Format::dateTime($measurement->approved_at)]) }}@endif
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('measurements.pdf', $measurement) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i>{{ __('measurements.pdf') }}</a>
        @if ($editable)
            <form method="POST" action="{{ route('measurements.destroy', $measurement) }}" data-oc-confirm="{{ __('measurements.delete_confirm') }}">@csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1" aria-hidden="true"></i>{{ __('measurements.delete') }}</button>
            </form>
        @endif
    </div>

    <form method="POST" action="{{ route('measurements.update', $measurement) }}" class="card"><div class="card-body p-4">
        @csrf @method('PUT')
        @if ($editable)
            <p class="small text-body-secondary">{{ __('measurements.edit_help') }}</p>
            <div class="row">
                <div class="col-sm-4"><x-form.input name="period_end" type="date" :label="__('measurements.fields.period_end')" :value="$measurement->period_end->toDateString()" required /></div>
                <div class="col-sm-8"><x-form.input name="notes" :label="__('measurements.fields.notes')" :value="$measurement->notes" maxlength="5000" /></div>
            </div>
        @elseif ($measurement->notes)
            <p class="small">{{ $measurement->notes }}</p>
        @endif
        <div class="table-responsive">
            <table class="table oc-table align-middle">
                <thead><tr>
                    <th scope="col">{{ __('schedule.columns.wbs') }}</th>
                    <th scope="col">{{ __('schedule.columns.activity') }}</th>
                    <th scope="col" class="text-end">{{ __('measurements.fields.planned_value') }}</th>
                    <th scope="col" class="text-end">{{ __('measurements.fields.previous') }}</th>
                    <th scope="col" class="text-end">{{ __('measurements.fields.accumulated_percent') }}</th>
                    <th scope="col" class="text-end">{{ __('measurements.fields.amount') }}</th>
                </tr></thead>
                <tbody>
                    @foreach ($measurement->items as $item)
                        <tr>
                            <td class="small text-nowrap">{{ $item->activity->wbs }}</td>
                            <td class="min-w-0">{{ $item->activity->name }}</td>
                            <td class="text-end text-nowrap">{{ Format::money($item->planned_value) }}</td>
                            <td class="text-end">{{ Format::number($item->previous_percent, 2) }}%</td>
                            <td class="text-end">
                                @if ($editable)
                                    <label class="visually-hidden" for="pct-{{ $item->id }}">{{ __('measurements.fields.accumulated_percent') }}: {{ $item->activity->name }}</label>
                                    <input type="text" inputmode="decimal" id="pct-{{ $item->id }}" name="percents[{{ $item->id }}]" class="form-control form-control-sm text-end oc-input-pct @error('percents.'.$item->id) is-invalid @enderror"
                                        value="{{ old('percents.'.$item->id, Format::number($item->accumulated_percent, 2)) }}">
                                @else
                                    {{ Format::number($item->accumulated_percent, 2) }}%
                                @endif
                            </td>
                            <td class="text-end text-nowrap">{{ Format::money($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot><tr class="fw-bold"><td colspan="5" class="text-end">{{ __('measurements.fields.total') }}</td><td class="text-end text-nowrap">{{ Format::money($measurement->total) }}</td></tr></tfoot>
            </table>
        </div>
        @if ($editable)
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary">{{ __('app.save') }}</button>
                <button class="btn btn-primary" name="approve" value="1" data-oc-confirm-button="{{ __('measurements.approve_confirm') }}"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ __('measurements.approve') }}</button>
            </div>
        @endif
    </div></form>
</x-layouts.app>
