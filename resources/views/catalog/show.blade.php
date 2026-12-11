<x-layouts.app :title="$item->description">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('catalog.list', $kind) }}">{{ __('catalog.kinds.'.$kind) }}</a> · {{ $item->code }}</div>
            <h1 class="oc-page-header__title text-break">{{ $item->description }}</h1>
            <div class="oc-page-header__meta">{{ $item->unit->symbol }} – {{ $item->unit->name }} @if ($item->category) · {{ $item->category->name }} @endif</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @unless ($item->is_active)<span class="oc-status oc-status--secondary">{{ __('app.inactive') }}</span>@endunless
            @can('update', $item)
                <a href="{{ route('catalog.edit', [$kind, $item]) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.edit') }}</a>
                <form method="POST" action="{{ route('catalog.toggle', [$kind, $item]) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">{{ $item->is_active ? __('app.deactivate') : __('app.activate') }}</button>
                </form>
            @endcan
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body p-4">
                    <div class="oc-eyebrow mb-1">{{ __('catalog.fields.reference_price') }}</div>
                    <div class="fs-3 fw-bold mb-3">{{ \App\Support\Format::money($item->reference_price) }}</div>
                    {{-- RF-066 / RN-025: histórico do preço de referência --}}
                    <h2 class="h6 fw-bold">{{ __('catalog.price_history') }}</h2>
                    @forelse ($item->priceHistories as $h)
                        <div class="d-flex justify-content-between small py-2 border-top">
                            <span>{{ \App\Support\Format::money($h->price) }} → {{ \App\Support\Format::money($h->new_price) }}</span>
                            <span class="text-body-secondary">{{ $h->author?->name }} · {{ \App\Support\Format::dateTime($h->created_at) }}</span>
                        </div>
                    @empty
                        <p class="small text-body-secondary mb-0">{{ __('catalog.no_price_history') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('catalog.used_in_quotations') }}</h2>
                    @if ($quotationItems->isEmpty())
                        <p class="small text-body-secondary mb-0">{{ __('catalog.not_quoted') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table oc-table">
                                <thead><tr>
                                    <th scope="col">{{ __('quotations.fields.code') }}</th>
                                    <th scope="col">{{ __('quotations.fields.project_id') }}</th>
                                    <th scope="col" class="text-end">{{ __('quotations.fields.quantity') }}</th>
                                    <th scope="col">{{ __('quotations.fields.status') }}</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($quotationItems as $qi)
                                        <tr>
                                            <td><a href="{{ route('quotations.show', $qi->quotation_id) }}">{{ $qi->quotation->code }}</a></td>
                                            <td class="small">{{ $qi->quotation->project->code }} – {{ $qi->quotation->project->name }}</td>
                                            <td class="text-end small text-nowrap">{{ \App\Support\Format::number($qi->quantity, 2) }} {{ $qi->unit->symbol }}</td>
                                            <td><x-status :value="$qi->quotation->status" class="oc-status--sm" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
