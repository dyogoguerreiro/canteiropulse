<x-layouts.guest :title="__('auth_pages.forgot_title')">
    <p class="text-body-secondary">{{ __('auth_pages.forgot_intro') }}</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form.input name="email" type="email" :label="__('auth_pages.email')" required autofocus autocomplete="email" />
        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('auth_pages.send_link') }}</button>
    </form>

    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('auth_pages.back_to_login') }}</a></p>
</x-layouts.guest>
