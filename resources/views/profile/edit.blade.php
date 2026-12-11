<x-layouts.app :title="__('profile.title')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('profile.eyebrow') }}</div>
        <h1 class="oc-page-header__title">{{ __('profile.title') }}</h1>
        <div class="oc-page-header__meta">{{ __('profile.last_login', ['date' => \App\Support\Format::dateTime($user->last_login_at)]) }}</div>
    </div>

    <div class="row g-3">
        {{-- Dados pessoais e idioma (RF-005, RF-145, RNF-034) --}}
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('profile.personal_data') }}</h2>
                    <form method="POST" action="{{ route('profile.update') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-form.input name="name" :label="__('auth_pages.name')" :value="$user->name" required maxlength="150" autocomplete="name" />
                        <x-form.input name="email" type="email" :label="__('auth_pages.email')" :value="$user->email" required maxlength="150" autocomplete="email" :help="__('profile.email_help')" />
                        <x-form.input name="phone" type="tel" :label="__('profile.phone')" :value="$user->phone" maxlength="20" autocomplete="tel" />

                        <div class="mb-4">
                            <label for="locale" class="form-label fw-medium">{{ __('profile.locale') }}</label>
                            <select id="locale" name="locale" class="form-select @error('locale') is-invalid @enderror">
                                <option value="">{{ __('profile.locale_default') }}</option>
                                @foreach (config('app.available_locales') as $code => $name)
                                    <option value="{{ $code }}" lang="{{ str_replace('_', '-', $code) }}" @selected(old('locale', $user->locale) === $code)>{{ $name }}</option>
                                @endforeach
                            </select>
                            @error('locale')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Troca de senha (RF-006) --}}
        <div class="col-lg-5">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-1">{{ __('profile.change_password') }}</h2>
                    <p class="small text-body-secondary">{{ __('profile.change_password_help') }}</p>
                    <form method="POST" action="{{ route('profile.password') }}" novalidate>
                        @csrf
                        @method('PUT')
                        <x-form.input name="current_password" type="password" bag="updatePassword" :label="__('profile.current_password')" required autocomplete="current-password" />
                        <x-form.input name="password" type="password" bag="updatePassword" id="new_password" :label="__('auth_pages.new_password')" required autocomplete="new-password" :help="__('auth_pages.password_rules')" />
                        <x-form.input name="password_confirmation" type="password" bag="updatePassword" id="new_password_confirmation" :label="__('auth_pages.password_confirmation')" required autocomplete="new-password" />
                        <button type="submit" class="btn btn-primary">{{ __('profile.change_password') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
