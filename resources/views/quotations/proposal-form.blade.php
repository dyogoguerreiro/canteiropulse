@php($prices = $previous?->items->keyBy('quotation_item_id') ?? collect())
<x-layouts.app :title="$previous ? __('quotations.new_revision') : __('quotations.new_proposal')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('quotations.show', $quotation) }}">{{ $quotation->code }}</a></div>
        <h1 class="oc-page-header__title">
            {{ $previous ? __('quotations.revision_of', ['supplier' => $previous->supplier->displayName(), 'n' => $previous->revision + 1]) : __('quotations.new_proposal') }}
        </h1>
        <div class="oc-page-header__meta">{{ __('quotations.proposal_help') }}</div>
    </div>

    <form method="POST" action="{{ $previous ? route('quotations.proposals.update', [$quotation, $previous]) : route('quotations.proposals.store', $quotation) }}" novalidate>
        @csrf
        @if ($previous) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body p-4">
                        @unless ($previous)
                            {{-- RN-026: só fornecedores ativos da empresa --}}
                            <x-form.select name="supplier_id" :label="__('quotations.fields.supplier_id')" required :placeholder="__('app.choose')"
                                :options="$suppliers->mapWithKeys(fn ($s) => [$s->id => $s->displayName()])" />
                            @if ($suppliers->isEmpty())<p class="small text-body-secondary">{{ __('quotations.no_suppliers_left') }}</p>@endif
                        @endunless

                        {{-- Preço unitário por item; em branco = o fornecedor não cotou (RN-034) --}}
                        <div class="table-responsive">
                            <table class="table oc-table">
                                <thead><tr>
                                    <th scope="col">{{ __('quotations.fields.description_item') }}</th>
                                    <th scope="col" class="text-end">{{ __('quotations.fields.quantity') }}</th>
                                    <th scope="col" class="oc-w-price">{{ __('quotations.fields.unit_price') }}</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($quotation->items as $item)
                                        @php($field = 'prices.'.$item->id)
                                        <tr>
                                            <td class="min-w-0"><label for="price-{{ $item->id }}">{{ $item->description }}</label></td>
                                            <td class="text-end text-nowrap small">{{ \App\Support\Format::number($item->quantity, 2) }} {{ $item->unit->symbol }}</td>
                                            <td>
                                                <input type="text" inputmode="decimal" id="price-{{ $item->id }}" name="prices[{{ $item->id }}]"
                                                    value="{{ old($field, $prices->get($item->id)?->unit_price) }}"
                                                    @class(['form-control form-control-sm text-end', 'is-invalid' => $errors->has($field)])
                                                    @error($field) aria-invalid="true" aria-describedby="price-{{ $item->id }}-error" @enderror>
                                                @error($field)<div id="price-{{ $item->id }}-error" class="invalid-feedback">{{ $message }}</div>@enderror
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('prices')<div class="text-danger small">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-6"><x-form.input name="freight" inputmode="decimal" :label="__('quotations.fields.freight')" :value="$previous?->freight" /></div>
                            <div class="col-6"><x-form.input name="discount" inputmode="decimal" :label="__('quotations.fields.discount')" :value="$previous?->discount" /></div>
                        </div>
                        <x-form.input name="delivery_days" type="number" min="0" max="3650" :label="__('quotations.fields.delivery_days')" :value="$previous?->delivery_days" />
                        <x-form.input name="payment_terms" :label="__('quotations.fields.payment_terms')" :value="$previous?->payment_terms" maxlength="120" :help="__('quotations.payment_terms_help')" />
                        <x-form.input name="valid_until" type="date" :label="__('quotations.fields.valid_until')" :value="$previous?->valid_until?->format('Y-m-d')" />
                        <x-form.textarea name="notes" :label="__('quotations.fields.notes')" :value="$previous?->notes" rows="3" maxlength="2000" />
                        <p class="small text-body-secondary mb-0">{{ __('quotations.total_calculated') }}</p>
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
