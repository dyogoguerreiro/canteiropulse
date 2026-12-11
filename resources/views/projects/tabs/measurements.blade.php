@php use App\Support\Format; @endphp
{{-- Etapa 6: boletins de medição da obra --}}
<div class="card"><div class="card-body p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">{{ __('measurements.title') }}</h2>
    </div>
    <p class="small text-body-secondary">{{ __('measurements.help') }}</p>
    @can('create', [App\Models\Measurement::class, $project])
        @if (! $measurements->contains(fn ($m) => $m->isDraft()))
            <form method="POST" action="{{ route('measurements.store', $project) }}" class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-sm-4"><x-form.input name="period_start" type="date" :label="__('measurements.fields.period_start')" :value="$nextPeriod['start']" required /></div>
                <div class="col-sm-4"><x-form.input name="period_end" type="date" :label="__('measurements.fields.period_end')" :value="$nextPeriod['end']" required /></div>
                <div class="col-sm-4 mb-3"><button class="btn btn-primary w-100"><i class="bi bi-rulers me-1" aria-hidden="true"></i>{{ __('measurements.new') }}</button></div>
            </form>
        @endif
    @endcan
    @if ($measurements->isEmpty())
        <p class="text-body-secondary mb-0">{{ __('measurements.empty') }}</p>
    @else
        <div class="table-responsive">
            <table class="table oc-table">
                <thead><tr>
                    <th scope="col">{{ __('measurements.fields.number') }}</th>
                    <th scope="col">{{ __('measurements.fields.period') }}</th>
                    <th scope="col">{{ __('measurements.fields.status') }}</th>
                    <th scope="col" class="text-end">{{ __('measurements.fields.total') }}</th>
                    <th scope="col" class="text-end">{{ __('measurements.fields.accumulated') }}</th>
                </tr></thead>
                <tbody>
                    @php $acc = '0'; $rows = []; foreach ($measurements->sortBy('number') as $m) { $acc = bcadd($acc, (string) $m->total, 2); $rows[$m->id] = $acc; } @endphp
                    @foreach ($measurements as $m)
                        <tr>
                            <td><a href="{{ route('measurements.show', $m) }}">{{ __('measurements.number', ['number' => $m->number]) }}</a></td>
                            <td class="text-nowrap">{{ Format::date($m->period_start) }} – {{ Format::date($m->period_end) }}</td>
                            <td><span @class(['badge', 'text-bg-success' => ! $m->isDraft(), 'text-bg-secondary' => $m->isDraft()])>{{ __('measurements.status.'.$m->status) }}</span></td>
                            <td class="text-end text-nowrap">{{ Format::money($m->total) }}</td>
                            <td class="text-end text-nowrap">{{ Format::money($rows[$m->id]) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div></div>
