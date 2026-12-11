<x-layouts.guest :title="__('auth_pages.register_title')">
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <h2 class="oc-eyebrow mb-3">{{ __('auth_pages.section_you') }}</h2>
        <x-form.input name="name" :label="__('auth_pages.name')" required autofocus autocomplete="name" maxlength="150" />
        <x-form.input name="email" type="email" :label="__('auth_pages.email')" required autocomplete="email" maxlength="150" />
        <x-form.input name="password" type="password" :label="__('auth_pages.password')" required autocomplete="new-password" :help="__('auth_pages.password_rules')" />
        <x-form.input name="password_confirmation" type="password" :label="__('auth_pages.password_confirmation')" required autocomplete="new-password" />

        <h2 class="oc-eyebrow mt-4 mb-3">{{ __('auth_pages.section_company') }}</h2>
        <x-form.input name="organization_name" :label="__('auth_pages.organization_name')" required maxlength="150" autocomplete="organization" />

        <fieldset class="mb-4">
            <legend class="form-label fw-medium fs-6">{{ __('auth_pages.person_type') }} <span class="text-danger-emphasis-oc" aria-hidden="true">*</span></legend>
            @foreach (\App\Enums\PersonType::cases() as $type)
                <div class="form-check form-check-inline">
                    <input class="form-check-input @error('person_type') is-invalid @enderror" type="radio" name="person_type"
                           id="person_type_{{ $type->value }}" value="{{ $type->value }}" @checked(old('person_type', 'PJ') === $type->value) required>
                    <label class="form-check-label" for="person_type_{{ $type->value }}">{{ $type->label() }}</label>
                </div>
            @endforeach
            @error('person_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </fieldset>

        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('auth_pages.register') }}</button>
    </form>

    <p class="text-center text-body-secondary mt-4 mb-0">
        {{ __('auth_pages.has_account') }} <a href="{{ route('login') }}">{{ __('auth_pages.login') }}</a>
    </p>
</x-layouts.guest>
