@php($editing = $item->exists)
<x-layouts.app :title="$editing ? $item->description : __('catalog.new.'.$kind)">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('catalog.list', $kind) }}">{{ __('catalog.kinds.'.$kind) }}</a></div>
        <h1 class="oc-page-header__title">{{ $editing ? $item->description : __('catalog.new.'.$kind) }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ $editing ? route('catalog.update', [$kind, $item]) : route('catalog.store', $kind) }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-body p-4">
                <div class="row">
                    <div class="col-md-3"><x-form.input name="code" :label="__('catalog.fields.code')" :value="$item->code" required maxlength="30" /></div>
                    <div class="col-md-9"><x-form.input name="description" :label="__('catalog.fields.description')" :value="$item->description" required maxlength="255" /></div>
                    <div class="col-md-4">
                        {{-- RN-023 / CA-022: unidade obrigatória --}}
                        <x-form.select name="unit_id" :label="__('catalog.fields.unit_id')" :value="$item->unit_id" required :placeholder="__('app.choose')" :options="$units" />
                    </div>
                    <div class="col-md-4">
                        <x-form.select name="category_id" :label="__('catalog.fields.category_id')" :value="$item->category_id" :placeholder="__('app.none')" :options="$categories" />
                    </div>
                    <div class="col-md-4">
                        <x-form.input name="reference_price" inputmode="decimal" :label="__('catalog.fields.reference_price')"
                            :value="$editing ? $item->reference_price : null" :help="$editing ? __('catalog.price_history_help') : null" />
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ $editing ? route('catalog.show', [$kind, $item]) : route('catalog.list', $kind) }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
