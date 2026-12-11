@php
    $editing = $supplier->exists;
    $selected = collect(old('categories', $supplier->categories?->pluck('id')->all() ?? []))->map(fn ($id) => (int) $id);
@endphp
<x-layouts.app :title="$editing ? $supplier->displayName() : __('suppliers.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('suppliers.index') }}">{{ __('app.nav.suppliers') }}</a></div>
        <h1 class="oc-page-header__title">{{ $editing ? $supplier->displayName() : __('suppliers.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ $editing ? route('suppliers.update', $supplier) : route('suppliers.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-7"><x-form.input name="name" :label="__('suppliers.fields.name')" :value="$supplier->name" required maxlength="150" /></div>
                            <div class="col-md-5"><x-form.input name="trade_name" :label="__('suppliers.fields.trade_name')" :value="$supplier->trade_name" maxlength="150" /></div>
                            <div class="col-md-4">
                                <x-form.select name="person_type" :label="__('suppliers.fields.person_type')" :value="$supplier->person_type" required
                                    :options="collect(App\Enums\PersonType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                            </div>
                            <div class="col-md-8"><x-form.input name="document" inputmode="numeric" :label="__('suppliers.fields.document')" :value="\App\Support\Format::document($supplier->document)" maxlength="18" :help="__('suppliers.document_help')" /></div>
                            <div class="col-md-6"><x-form.input name="email" type="email" :label="__('suppliers.fields.email')" :value="$supplier->email" maxlength="150" /></div>
                            <div class="col-md-6"><x-form.input name="phone" type="tel" :label="__('suppliers.fields.phone')" :value="$supplier->phone" maxlength="20" /></div>
                            <div class="col-md-6"><x-form.input name="address" :label="__('suppliers.fields.address')" :value="$supplier->address" maxlength="255" /></div>
                            <div class="col-md-4"><x-form.input name="city" :label="__('suppliers.fields.city')" :value="$supplier->city" maxlength="100" /></div>
                            <div class="col-md-2"><x-form.input name="state" :label="__('suppliers.fields.state')" :value="$supplier->state" maxlength="2" /></div>
                        </div>
                        <x-form.textarea name="notes" :label="__('suppliers.fields.notes')" :value="$supplier->notes" rows="3" maxlength="2000" />
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body p-4">
                        <fieldset>
                            <legend class="form-label fw-medium fs-6">{{ Str::ucfirst(__('suppliers.fields.categories')) }}</legend>
                            @forelse ($categories as $c)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="categories[]" value="{{ $c->id }}" id="cat-{{ $c->id }}" @checked($selected->contains($c->id))>
                                    <label class="form-check-label" for="cat-{{ $c->id }}">{{ $c->name }}</label>
                                </div>
                            @empty
                                <p class="small text-body-secondary mb-0">{{ __('suppliers.no_categories') }}</p>
                            @endforelse
                            @error('categories.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ $editing ? route('suppliers.show', $supplier) : route('suppliers.index') }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
