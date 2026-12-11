<x-layouts.app :title="__('app.nav.settings')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('settings.eyebrow') }}</div>
        <h1 class="oc-page-header__title">{{ __('app.nav.settings') }}</h1>
        <div class="oc-page-header__meta">{{ $organization->name }}</div>
    </div>
    @include('settings._nav')

    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-3">
            {{-- RF-008: dados da empresa --}}
            <div class="col-xl-7">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('settings.company') }}</h2>
                        <x-form.input name="name" :label="__('settings.fields.name')" :value="$organization->name" required maxlength="150" />
                        <div class="row">
                            <div class="col-md-5">
                                <x-form.select name="person_type" :label="__('settings.fields.person_type')" :value="$organization->person_type" required
                                    :options="collect(App\Enums\PersonType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                            </div>
                            <div class="col-md-7"><x-form.input name="document" :label="__('settings.fields.document')" :value="$organization->document" maxlength="18" /></div>
                            <div class="col-md-7"><x-form.input name="email" type="email" :label="__('settings.fields.email')" :value="$organization->email" maxlength="150" /></div>
                            <div class="col-md-5"><x-form.input name="phone" type="tel" :label="__('settings.fields.phone')" :value="$organization->phone" maxlength="20" /></div>
                        </div>
                        <x-form.input name="address" :label="__('settings.fields.address')" :value="$organization->address" maxlength="255" />
                    </div>
                </div>
            </div>

            {{-- RF-138 / RF-145: preferências --}}
            <div class="col-xl-5">
                <div class="card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('settings.preferences') }}</h2>
                        <x-form.select name="locale" :label="__('settings.fields.locale')" :value="$organization->setting('locale')" required :options="config('app.available_locales')" />
                        <x-form.select name="currency" :label="__('settings.fields.currency')" :value="$organization->setting('currency')" required
                            :options="['BRL' => 'BRL – Real', 'USD' => 'USD – Dollar', 'EUR' => 'EUR – Euro']" />
                        <x-form.select name="theme" :label="__('settings.fields.theme')" :value="$organization->setting('theme')" required
                            :options="['dark' => __('settings.theme_dark'), 'light' => __('settings.theme_light')]" />

                        <div class="d-flex align-items-center gap-3 mb-2">
                            @if ($organization->setting('logo'))
                                <img src="{{ route('settings.logo') }}" alt="{{ __('settings.fields.logo') }}" class="oc-logo-preview">
                            @endif
                            <div class="flex-grow-1">
                                <label for="logo" class="form-label fw-medium">{{ __('settings.fields.logo') }}</label>
                                <input type="file" id="logo" name="logo" accept="image/jpeg,image/png,image/webp" @class(['form-control', 'is-invalid' => $errors->has('logo')]) aria-describedby="logo-help">
                                @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div id="logo-help" class="form-text">{{ __('settings.logo_help') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="mt-3"><button type="submit" class="btn btn-primary">{{ __('app.save') }}</button></div>
    </form>
</x-layouts.app>
