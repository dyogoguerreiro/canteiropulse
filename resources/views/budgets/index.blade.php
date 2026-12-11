<x-layouts.app :title="__('app.nav.budgets')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('budgets.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.budgets') }}</h1>
            <div class="oc-page-header__meta">{{ trans_choice('budgets.count', $budgets->total(), ['count' => $budgets->total()]) }}</div>
        </div>
        @can('create', App\Models\Budget::class)
            <a href="{{ route('budgets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('budgets.new') }}</a>
        @endcan
    </div>

    <x-filters :action="route('budgets.index')">
        <div class="col-6 col-md-4">
            <label for="project" class="form-label small">{{ Str::ucfirst(__('budgets.fields.project_id')) }}</label>
            <select id="project" name="project" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected(request()->integer('project') === $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label for="status" class="form-label small">{{ Str::ucfirst(__('budgets.fields.status')) }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach (App\Enums\BudgetStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>@endforeach
            </select>
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            @include('budgets._table', ['budgets' => $budgets, 'showProject' => true])
        </div>
    </div>
</x-layouts.app>
