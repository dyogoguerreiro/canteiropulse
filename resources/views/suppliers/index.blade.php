<x-layouts.app :title="__('app.nav.suppliers')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('suppliers.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.suppliers') }}</h1>
            <div class="oc-page-header__meta">{{ trans_choice('suppliers.count', $suppliers->total(), ['count' => $suppliers->total()]) }}</div>
        </div>
        @can('create', App\Models\Supplier::class)
            <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('suppliers.new') }}</a>
        @endcan
    </div>

    {{-- RF-082: busca e filtros --}}
    <x-filters :action="route('suppliers.index')">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label small">{{ __('app.search') }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" maxlength="100" placeholder="{{ __('suppliers.search_hint') }}">
        </div>
        <div class="col-6 col-md-3">
            <label for="category" class="form-label small">{{ Str::ucfirst(__('suppliers.fields.categories')) }}</label>
            <select id="category" name="category" class="form-select">
                <option value="">{{ __('app.all') }}</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request()->integer('category') === $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small">{{ __('app.status') }}</label>
            <select id="status" name="status" class="form-select">
                <option value="">{{ __('app.active_plural') }}</option>
                <option value="inactive" @selected(request('status') === 'inactive')>{{ __('app.inactive_plural') }}</option>
            </select>
        </div>
    </x-filters>

    <div class="card">
        <div class="card-body p-4">
            @if ($suppliers->isEmpty())
                <x-empty-state icon="bi-truck" :title="__('suppliers.empty_title')" :text="__('suppliers.empty_text')" />
            @else
                <div class="table-responsive">
                    <table class="table oc-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('suppliers.fields.name') }}</th>
                                <th scope="col">{{ __('suppliers.fields.document') }}</th>
                                <th scope="col">{{ __('suppliers.fields.categories') }}</th>
                                <th scope="col">{{ __('suppliers.fields.phone') }}</th>
                                <th scope="col" class="text-end">{{ __('suppliers.proposals') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($suppliers as $s)
                                <tr>
                                    <td class="min-w-0">
                                        <a href="{{ route('suppliers.show', $s) }}" class="fw-semibold">{{ $s->displayName() }}</a>
                                        @if ($s->trade_name)<div class="small text-body-secondary">{{ $s->name }}</div>@endif
                                    </td>
                                    <td class="small text-nowrap">{{ \App\Support\Format::document($s->document) ?: '—' }}</td>
                                    <td class="small">{{ $s->categories->pluck('name')->join(', ') ?: '—' }}</td>
                                    <td class="small text-nowrap">{{ $s->phone ?: '—' }}</td>
                                    <td class="text-end small">{{ $s->proposals_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $suppliers->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.app>
