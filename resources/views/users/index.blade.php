<x-layouts.app :title="__('app.nav.users')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('users.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.users') }}</h1>
            <div class="oc-page-header__meta">{{ trans_choice('users.count', $users->total(), ['count' => $users->total()]) }}</div>
        </div>
        @can('create', App\Models\User::class)
            <a href="{{ route('users.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>{{ __('users.new') }}</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('users.index') }}" class="mb-3" role="search">
        <label for="q" class="visually-hidden">{{ __('app.search') }}</label>
        <div class="input-group oc-search">
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('users.search_placeholder') }}" maxlength="100">
            <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('app.search') }}</span></button>
        </div>
    </form>

    <div class="card">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table oc-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('users.fields.name') }}</th>
                            <th scope="col">{{ __('users.fields.role') }}</th>
                            <th scope="col">{{ __('users.last_login') }}</th>
                            <th scope="col">{{ __('users.status') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('app.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $member)
                            @php
                                $role = App\Enums\OrganizationRole::tryFrom((string) $member->roles->first()?->name);
                                $active = (bool) $member->pivot->is_active;
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="oc-avatar" aria-hidden="true">{{ $member->initials() }}</span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold">{{ $member->name }} @if ($member->id === auth()->id())<span class="small text-body-secondary">({{ __('users.you') }})</span>@endif</div>
                                            <div class="small text-body-secondary text-truncate">{{ $member->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small">{{ $role?->label() ?? '—' }}</td>
                                <td class="small text-nowrap">{{ \App\Support\Format::dateTime($member->last_login_at) ?: '—' }}</td>
                                <td>
                                    <span @class(['oc-status oc-status--sm', 'oc-status--success' => $active, 'oc-status--secondary' => ! $active])>
                                        {{ $active ? __('users.active') : __('users.inactive') }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @can('update', $member)
                                        <a href="{{ route('users.edit', $member) }}" class="btn btn-sm btn-outline-secondary">{{ __('users.change_role') }}</a>
                                    @endcan
                                    @can('toggleActive', $member)
                                        <form method="POST" action="{{ route('users.toggle', $member) }}" class="d-inline"
                                            data-oc-confirm="{{ $active ? __('users.confirm_deactivate', ['name' => $member->name]) : __('users.confirm_activate', ['name' => $member->name]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ $active ? __('users.deactivate') : __('users.activate') }}</button>
                                        </form>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $users->links() }}</div>
        </div>
    </div>
</x-layouts.app>
