@php($editing = $member->exists)
<x-layouts.app :title="$editing ? __('users.change_role') : __('users.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('app.nav.users') }}</div>
        <h1 class="oc-page-header__title">{{ $editing ? $member->name : __('users.new') }}</h1>
        <div class="oc-page-header__meta">{{ $editing ? $member->email : __('users.invite_text') }}</div>
    </div>

    <div class="row">
        <div class="col-lg-7 col-xl-6">
            <div class="card">
                <div class="card-body p-4">
                    <form method="POST" action="{{ $editing ? route('users.update', $member) : route('users.store') }}" novalidate>
                        @csrf
                        @if ($editing) @method('PUT') @endif
                        @unless ($editing)
                            <x-form.input name="name" :label="__('users.fields.name')" required maxlength="150" autocomplete="off" />
                            <x-form.input name="email" type="email" :label="__('users.fields.email')" required maxlength="150" autocomplete="off" :help="__('users.email_help')" />
                            <x-form.input name="phone" type="tel" :label="__('users.fields.phone')" maxlength="20" autocomplete="off" />
                        @endunless
                        <x-form.select name="role" :label="__('users.fields.role')" :value="$role" required
                            :options="collect(App\Enums\OrganizationRole::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                        @can('settings.manage')
                            <p class="small"><a href="{{ route('settings.roles') }}">{{ __('users.roles_link') }}</a></p>
                        @endcan
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">{{ $editing ? __('app.save') : __('users.send_invite') }}</button>
                            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
