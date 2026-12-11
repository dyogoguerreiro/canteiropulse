<x-layouts.app :title="__('app.nav.quotations')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('quotations.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.quotations') }}</h1>
            <div class="oc-page-header__meta">{{ trans_choice('quotations.count', $quotations->total(), ['count' => $quotations->total()]) }}</div>
        </div>
        @can('create', App\Models\Quotation::class)
            <a href="{{ route('quotations.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('quotations.new') }}</a>
        @endcan
    </div>

    <x-filters :action="route('quotations.index')">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label small">{{ __('app.search') }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" maxlength="100">
        </div>
        <div class="col-6 col-md-3">
            <label for="project" class="form-label small">{{ Str::ucfirst(__('quotations.fields.project_id')) }}</label>
            <select id="project" name="project" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected(request()->integer('project') === $p->id)>{{ $p->code }} – {{ $p->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small">{{ Str::ucfirst(__('quotations.fields.status')) }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach (App\Enums\QuotationStatus::cases() as $case)<option value="{{ $case->value }}" @selected($status === $case)>{{ $case->label() }}</option>@endforeach
            </select>
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            @include('quotations._table', ['quotations' => $quotations, 'showProject' => true])
        </div>
    </div>
</x-layouts.app>
