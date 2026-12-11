<x-layouts.app :title="__('settings.tabs.roles')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('settings.eyebrow') }}</div>
        <h1 class="oc-page-header__title">{{ __('settings.tabs.roles') }}</h1>
        <div class="oc-page-header__meta">{{ __('settings.roles_text') }}</div>
    </div>
    @include('settings._nav')

    {{-- RF-137 / TCC Quadro 3: E = consultar e editar, C = consultar, P = só o que foi atribuído --}}
    <div class="card">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table oc-table oc-matrix">
                    <caption class="small text-body-secondary">{{ __('settings.matrix_legend') }}</caption>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('settings.module') }}</th>
                            @foreach ($roles as $role)<th scope="col">{{ $role->label() }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($modules as $module)
                            <tr>
                                <th scope="row" class="fw-medium">{{ __('settings.modules.'.$module) }}</th>
                                @foreach ($roles as $role)
                                    @php
                                        $perms = $role->permissions();
                                        $hasPartial = collect($partial)->contains(fn ($p) => str_starts_with($p, $module.'.') && in_array($p, $perms, true));
                                        $level = in_array("$module.manage", $perms, true) ? 'E' : (in_array("$module.view", $perms, true) ? 'C' : ($hasPartial ? 'P' : '—'));
                                        $tone = ['E' => 'success', 'C' => 'primary', 'P' => 'warning', '—' => 'secondary'][$level];
                                    @endphp
                                    <td><span class="oc-status oc-status--sm oc-status--{{ $tone }}" title="{{ __('settings.levels.'.($level === '—' ? 'none' : $level)) }}">{{ $level }}</span></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts.app>
