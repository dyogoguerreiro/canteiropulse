<x-layouts.app :title="__('app.nav.activities')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('activities.eyebrow') }}</div>
        <h1 class="oc-page-header__title">{{ __('app.nav.activities') }}</h1>
        <div class="oc-page-header__meta">{{ trans_choice('activities.count', $activities->total(), ['count' => $activities->total()]) }}</div>
    </div>

    {{-- RF-044 / RF-045: filtros por obra, responsável, situação e atraso --}}
    <x-filters :action="route('activities.index')">
        <div class="col-12 col-md-3">
            <label for="q" class="form-label small">{{ __('app.search') }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" maxlength="100">
        </div>
        <div class="col-6 col-md-2">
            <label for="project" class="form-label small">{{ Str::ucfirst(__('activities.fields.project')) }}</label>
            <select id="project" name="project" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected(request()->integer('project') === $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="responsible" class="form-label small">{{ Str::ucfirst(__('activities.fields.responsible_id')) }}</label>
            <select id="responsible" name="responsible" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request()->integer('responsible') === $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small">{{ Str::ucfirst(__('activities.fields.status')) }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach (App\Enums\ActivityStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-auto">
            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" id="late" name="late" value="1" @checked(request()->boolean('late'))>
                <label class="form-check-label small" for="late">{{ __('activities.only_late') }}</label>
            </div>
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            @include('activities._table', ['activities' => $activities, 'showProject' => true])
        </div>
    </div>
</x-layouts.app>
