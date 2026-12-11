<x-layouts.app :title="__('settings.tabs.audit')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('settings.eyebrow') }}</div>
        <h1 class="oc-page-header__title">{{ __('settings.tabs.audit') }}</h1>
        <div class="oc-page-header__meta">{{ __('settings.audit_text') }}</div>
    </div>
    @include('settings._nav')

    {{-- RF-139: quem fez o quê e quando --}}
    <x-filters :action="route('settings.audit')">
        <div class="col-12 col-md-4">
            <label for="action" class="form-label small">{{ __('settings.audit_action') }}</label>
            <input type="search" id="action" name="action" value="{{ request('action') }}" class="form-control" placeholder="project, issue, auth…" maxlength="60">
        </div>
        <div class="col-12 col-md-3">
            <label for="user" class="form-label small">{{ __('settings.audit_user') }}</label>
            <select id="user" name="user" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request()->integer('user') === $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            @if ($logs->isEmpty())
                <x-empty-state icon="bi-journal-text" :title="__('settings.audit_empty')" />
            @else
                <div class="table-responsive">
                    <table class="table oc-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('settings.audit_date') }}</th>
                                <th scope="col">{{ __('settings.audit_user') }}</th>
                                <th scope="col">{{ __('settings.audit_action') }}</th>
                                <th scope="col">{{ __('settings.audit_record') }}</th>
                                <th scope="col">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="small text-nowrap">{{ \App\Support\Format::dateTime($log->created_at) }}</td>
                                    <td class="small">{{ $log->user?->name ?? '—' }}</td>
                                    <td class="small"><code>{{ $log->action }}</code></td>
                                    <td class="small">{{ $log->auditable_type ? $log->auditable_type.' #'.$log->auditable_id : '—' }}</td>
                                    <td class="small text-nowrap">{{ $log->ip ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
