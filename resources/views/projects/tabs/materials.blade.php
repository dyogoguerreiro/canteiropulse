{{-- Aba Materiais: o que foi pedido nas cotações da obra e o preço escolhido --}}
<div class="card">
    <div class="card-body p-4">
        <h2 class="h6 fw-bold mb-3">{{ __('projects.materials_title') }}</h2>
        @if ($materials === [])
            <x-empty-state icon="bi-box-seam" :title="__('projects.materials_empty')" :text="__('projects.materials_empty_text')" />
        @else
            <div class="table-responsive">
                <table class="table oc-table">
                    <thead><tr>
                        <th scope="col">{{ __('quotations.fields.description_item') }}</th>
                        <th scope="col" class="text-end">{{ __('quotations.fields.quantity') }}</th>
                        <th scope="col" class="text-end">{{ __('projects.selected_price') }}</th>
                        <th scope="col">{{ __('app.nav.quotations') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($materials as $m)
                            <tr>
                                <td class="min-w-0">{{ $m['description'] }} <span class="small text-body-secondary">· {{ __('catalog.kind_single.'.$m['kind']) }}</span></td>
                                <td class="text-end text-nowrap">{{ \App\Support\Format::number($m['quantity'], 2) }} {{ $m['unit'] }}</td>
                                <td class="text-end text-nowrap">{{ $m['unit_price'] !== null ? \App\Support\Format::money($m['unit_price']) : '—' }}</td>
                                <td class="small">{{ $m['quotations'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
