<x-layouts.guest :title="__('auth_pages.login_title')">
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" :label="__('auth_pages.email')" required autofocus autocomplete="username" />
        <x-form.input name="password" type="password" :label="__('auth_pages.password')" required autocomplete="current-password" />

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label" for="remember">{{ __('auth_pages.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="small">{{ __('auth_pages.forgot') }}</a>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('auth_pages.login') }}</button>
    </form>

    <p class="text-center text-body-secondary mt-4 mb-0">
        {{ __('auth_pages.no_account') }} <a href="{{ route('register') }}">{{ __('auth_pages.register_link') }}</a>
    </p>
</x-layouts.guest>
