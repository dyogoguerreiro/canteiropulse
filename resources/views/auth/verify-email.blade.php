<x-layouts.guest :title="__('auth_pages.verify_title')">
    <p class="text-body-secondary">{{ __('auth_pages.verify_intro', ['email' => auth()->user()->email]) }}</p>

    <div class="d-flex flex-wrap gap-2 justify-content-between mt-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('auth_pages.resend') }}</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary">{{ __('app.logout') }}</button>
        </form>
    </div>
</x-layouts.guest>
