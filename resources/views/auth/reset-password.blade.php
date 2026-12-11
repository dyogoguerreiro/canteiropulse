<x-layouts.guest :title="__('auth_pages.reset_title')">
    <form method="POST" action="{{ route('password.store') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-form.input name="email" type="email" :label="__('auth_pages.email')" :value="$email" required autocomplete="username" />
        <x-form.input name="password" type="password" :label="__('auth_pages.new_password')" required autofocus autocomplete="new-password" :help="__('auth_pages.password_rules')" />
        <x-form.input name="password_confirmation" type="password" :label="__('auth_pages.password_confirmation')" required autocomplete="new-password" />
        <button type="submit" class="btn btn-primary w-100 py-2">{{ __('auth_pages.reset_button') }}</button>
    </form>
</x-layouts.guest>
