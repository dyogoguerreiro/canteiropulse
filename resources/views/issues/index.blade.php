<x-layouts.app :title="__('app.nav.issues')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('issues.eyebrow') }}</div>
        <h1 class="oc-page-header__title">{{ __('app.nav.issues') }}</h1>
        <div class="oc-page-header__meta">{{ trans_choice('issues.count', $issues->total(), ['count' => $issues->total()]) }}</div>
    </div>

    {{-- RF-057: filtros por obra, prioridade, situação e responsável --}}
    <x-filters :action="route('issues.index')">
        <div class="col-12 col-md-3">
            <label for="q" class="form-label small">{{ __('app.search') }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" maxlength="100">
        </div>
        <div class="col-6 col-md-2">
            <label for="project" class="form-label small">{{ Str::ucfirst(__('issues.fields.project')) }}</label>
            <select id="project" name="project" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected(request()->integer('project') === $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="priority" class="form-label small">{{ Str::ucfirst(__('issues.fields.priority')) }}</label>
            <select id="priority" name="priority" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach (App\Enums\IssuePriority::cases() as $case)<option value="{{ $case->value }}" @selected($priority === $case)>{{ $case->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small">{{ Str::ucfirst(__('issues.fields.status')) }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach (App\Enums\IssueStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="responsible" class="form-label small">{{ Str::ucfirst(__('issues.fields.responsible_id')) }}</label>
            <select id="responsible" name="responsible" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request()->integer('responsible') === $u->id)>{{ $u->name }}</option>@endforeach
            </select>
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            @include('issues._table', ['issues' => $issues, 'showProject' => true])
        </div>
    </div>
</x-layouts.app>
