<x-layouts.app :title="__('notifications.title')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('notifications.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('notifications.title') }}</h1>
            <div class="oc-page-header__meta">{{ __('notifications.intro') }}</div>
        </div>
        @if ($notifications->contains(fn ($n) => $n->read_at === null))
            <form method="POST" action="{{ route('notifications.read_all') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-check2-all me-1" aria-hidden="true"></i>{{ __('notifications.mark_all') }}</button>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="card-body p-0">
            @if ($notifications->isEmpty())
                <x-empty-state icon="bi-bell" :title="__('notifications.empty_title')" :text="__('notifications.empty_text')" />
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($notifications as $notification)
                        @php($unread = $notification->read_at === null)
                        <li @class(['list-group-item d-flex align-items-start gap-3 px-4 py-3', 'oc-notification--unread' => $unread])>
                            <i @class(['bi mt-1', 'bi-bell-fill text-primary' => $unread, 'bi-bell text-body-secondary' => ! $unread]) aria-hidden="true"></i>
                            <div class="flex-grow-1 min-w-0">
                                <div @class(['fw-semibold' => $unread])>{{ __('notifications.messages.'.$notification->data['key'], $notification->data['params'] ?? []) }}</div>
                                <div class="small text-body-secondary">{{ App\Support\Format::dateTime($notification->created_at) }}
                                    @if ($unread) · <span class="text-primary">{{ __('notifications.unread') }}</span>@endif
                                </div>
                            </div>
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('notifications.open') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <div class="px-4 py-3">{{ $notifications->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
