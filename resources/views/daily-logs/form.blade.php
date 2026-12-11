@php
    $roles = __('daily_logs.default_roles');
    $workforce = collect(old('workforce', $log->workforce ?? []))->keyBy('role');
    $rows = collect($roles)->map(fn ($r) => ['role' => $r, 'count' => $workforce[$r]['count'] ?? ''])
        ->concat($workforce->except($roles)->values())->concat([['role' => '', 'count' => ''], ['role' => '', 'count' => '']])->values();
    $equipment = collect(old('equipment', $log->equipment ?? []))->concat([['name' => '', 'count' => ''], ['name' => '', 'count' => ''], ['name' => '', 'count' => '']])->values();
    $weather = collect(App\Models\DailyLog::WEATHER)->mapWithKeys(fn ($w) => [$w => __('daily_logs.weather.'.$w)]);
@endphp
<x-layouts.app :title="__('daily_logs.new')">
    <div class="oc-page-header mb-3">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'daily_logs']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ $log->exists ? __('daily_logs.edit') : __('daily_logs.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('daily_logs.offline_help') }}</div>
    </div>
    {{-- Aviso do modo sem internet e da fila de envios pendentes (preenchido pelo app.js) --}}
    <div class="alert alert-warning d-none" role="status" data-oc-offline-status
        data-msg-saved="{{ __('daily_logs.offline_saved') }}" data-msg-pending="{{ __('daily_logs.pending', ['count' => '{count}']) }}"
        data-msg-sent="{{ __('daily_logs.sent') }}" data-msg-failed="{{ __('daily_logs.send_failed', ['status' => '{status}']) }}"></div>

    <form method="POST" action="{{ route('daily-logs.store', $project) }}" enctype="multipart/form-data" novalidate data-oc-offline="rdo-{{ $project->id }}">
        @csrf
        <input type="hidden" name="client_uuid" value="" data-oc-uuid>
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card"><div class="card-body p-4">
                    <div class="row">
                        <div class="col-sm-4"><x-form.input name="log_date" type="date" :label="__('daily_logs.fields.log_date')" :value="$log->log_date?->toDateString()" :max="today()->toDateString()" required /></div>
                        <div class="col-sm-4"><x-form.select name="weather_morning" :label="__('daily_logs.fields.weather_morning')" :value="$log->weather_morning" :options="$weather" required /></div>
                        <div class="col-sm-4"><x-form.select name="weather_afternoon" :label="__('daily_logs.fields.weather_afternoon')" :value="$log->weather_afternoon" :options="$weather" required /></div>
                    </div>
                    <div class="form-check mb-3">
                        <input type="hidden" name="workable" value="0">
                        <input class="form-check-input" type="checkbox" name="workable" value="1" id="workable" @checked(old('workable', $log->workable ?? true))>
                        <label class="form-check-label" for="workable">{{ __('daily_logs.fields.workable') }}</label>
                    </div>
                    <x-form.textarea name="services_done" :label="__('daily_logs.fields.services_done')" :value="$log->services_done" rows="5" maxlength="10000" required :help="__('daily_logs.services_help')" />
                    @if ($activities->isNotEmpty())
                        <details class="small mb-3"><summary>{{ __('daily_logs.open_activities') }}</summary>
                            <ul class="mb-0 mt-1">@foreach ($activities as $a)<li>{{ trim($a->wbs.' '.$a->name) }}</li>@endforeach</ul>
                        </details>
                    @endif
                    <x-form.textarea name="occurrences" :label="__('daily_logs.fields.occurrences')" :value="$log->occurrences" rows="3" maxlength="10000" />
                    <div class="mb-3">
                        <label for="photos" class="form-label fw-medium">{{ Str::ucfirst(__('daily_logs.fields.photos')) }}</label>
                        <input type="file" name="photos[]" id="photos" class="form-control @error('photos*') is-invalid @enderror" accept="image/jpeg,image/png,image/webp" capture="environment" multiple aria-describedby="photos-help">
                        @foreach ($errors->get('photos*') as $messages)<div class="invalid-feedback d-block">{{ implode(' ', (array) $messages) }}</div>@endforeach
                        <div id="photos-help" class="form-text">{{ __('daily_logs.photos_help') }}</div>
                    </div>
                </div></div>
            </div>
            <div class="col-xl-4">
                <div class="card"><div class="card-body p-4">
                    <h2 class="h6">{{ Str::ucfirst(__('daily_logs.fields.workforce')) }}</h2>
                    @foreach ($rows as $i => $row)
                        <div class="row g-1 mb-1 align-items-center">
                            <div class="col-8">
                                <label class="visually-hidden" for="wf-role-{{ $i }}">{{ __('daily_logs.role') }}</label>
                                <input type="text" id="wf-role-{{ $i }}" name="workforce[{{ $i }}][role]" value="{{ $row['role'] }}" maxlength="60" class="form-control form-control-sm" placeholder="{{ __('daily_logs.role') }}">
                            </div>
                            <div class="col-4">
                                <label class="visually-hidden" for="wf-count-{{ $i }}">{{ __('daily_logs.count') }}: {{ $row['role'] }}</label>
                                <input type="number" id="wf-count-{{ $i }}" name="workforce[{{ $i }}][count]" value="{{ $row['count'] }}" min="0" max="999" class="form-control form-control-sm text-end" placeholder="0">
                            </div>
                        </div>
                    @endforeach
                    <h2 class="h6 mt-3">{{ Str::ucfirst(__('daily_logs.fields.equipment')) }}</h2>
                    @foreach ($equipment as $i => $row)
                        <div class="row g-1 mb-1">
                            <div class="col-8">
                                <label class="visually-hidden" for="eq-name-{{ $i }}">{{ __('daily_logs.equipment_name') }}</label>
                                <input type="text" id="eq-name-{{ $i }}" name="equipment[{{ $i }}][name]" value="{{ $row['name'] }}" maxlength="80" class="form-control form-control-sm" placeholder="{{ __('daily_logs.equipment_name') }}">
                            </div>
                            <div class="col-4">
                                <label class="visually-hidden" for="eq-count-{{ $i }}">{{ __('daily_logs.count') }}</label>
                                <input type="number" id="eq-count-{{ $i }}" name="equipment[{{ $i }}][count]" value="{{ $row['count'] }}" min="0" max="999" class="form-control form-control-sm text-end" placeholder="0">
                            </div>
                        </div>
                    @endforeach
                </div></div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-arrow-up me-1" aria-hidden="true"></i>{{ __('daily_logs.save') }}</button>
            <a href="{{ route('projects.show', [$project, 'tab' => 'daily_logs']) }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
