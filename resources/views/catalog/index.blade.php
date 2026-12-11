@php($canManage = auth()->user()->can('materials.manage'))
<x-layouts.app :title="__('app.nav.catalog')">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div>
            <div class="oc-eyebrow">{{ __('catalog.eyebrow') }}</div>
            <h1 class="oc-page-header__title">{{ __('app.nav.catalog') }}</h1>
            <div class="oc-page-header__meta">{{ trans_choice('catalog.count', $items->total(), ['count' => $items->total()]) }}</div>
        </div>
        @if ($canManage)
            <a href="{{ route('catalog.create', $kind) }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('catalog.new.'.$kind) }}</a>
        @endif
    </div>

    <nav aria-label="{{ __('catalog.kinds_label') }}" class="mb-3">
        <ul class="nav nav-pills oc-tabs">
            @foreach (['materials' => 'bi-bricks', 'services' => 'bi-tools'] as $key => $icon)
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => $kind === $key]) href="{{ route('catalog.list', $key) }}" @if ($kind === $key) aria-current="page" @endif>
                        <i class="bi {{ $icon }} me-1" aria-hidden="true"></i>{{ __('catalog.kinds.'.$key) }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    <x-filters :action="route('catalog.list', $kind)">
        <div class="col-12 col-md-4">
            <label for="q" class="form-label small">{{ __('app.search') }}</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control" maxlength="100" placeholder="{{ __('catalog.search_hint') }}">
        </div>
        <div class="col-6 col-md-3">
            <label for="category" class="form-label small">{{ Str::ucfirst(__('catalog.fields.category_id')) }}</label>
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

    <div class="row g-3">
        <div @class(['col-xl-9' => $canManage, 'col-12' => ! $canManage])>
            <div class="card">
                <div class="card-body p-4">
                    @if ($items->isEmpty())
                        <x-empty-state icon="bi-box-seam" :title="__('catalog.empty_title')" :text="__('catalog.empty_text')" />
                    @else
                        <div class="table-responsive">
                            <table class="table oc-table">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('catalog.fields.code') }}</th>
                                        <th scope="col">{{ __('catalog.fields.description') }}</th>
                                        <th scope="col">{{ __('catalog.fields.category_id') }}</th>
                                        <th scope="col">{{ __('catalog.fields.unit_id') }}</th>
                                        <th scope="col" class="text-end">{{ __('catalog.fields.reference_price') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $item)
                                        <tr>
                                            <td class="small text-nowrap">{{ $item->code }}</td>
                                            <td class="min-w-0"><a href="{{ route('catalog.show', [$kind, $item]) }}" class="fw-semibold">{{ $item->description }}</a></td>
                                            <td class="small">{{ $item->category?->name ?? '—' }}</td>
                                            <td class="small">{{ $item->unit->symbol }}</td>
                                            <td class="text-end text-nowrap">{{ \App\Support\Format::money($item->reference_price) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">{{ $items->links() }}</div>
                    @endif
                </div>
            </div>
        </div>

        @if ($canManage)
            {{-- Tabelas de apoio: unidades personalizadas e categorias (Quadro 41) --}}
            <div class="col-xl-3 d-flex flex-column gap-3">
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">{{ __('catalog.units') }}</h2>
                        <p class="small text-body-secondary mb-2">{{ $units->pluck('symbol')->join(' · ') }}</p>
                        <form method="POST" action="{{ route('catalog.units.store') }}" novalidate>
                            @csrf
                            <div class="row g-2">
                                <div class="col-5"><x-form.input name="symbol" :label="__('catalog.fields.symbol')" required maxlength="10" bag="unit" /></div>
                                <div class="col-7"><x-form.input name="name" :label="__('catalog.fields.unit_name')" required maxlength="60" bag="unit" /></div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('app.add') }}</button>
                        </form>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h6 fw-bold mb-3">{{ __('catalog.categories') }}</h2>
                        <ul class="list-unstyled small mb-3">
                            @forelse ($allCategories as $c)
                                <li><span class="text-body-secondary">{{ $c->type->label() }}:</span> {{ $c->name }}</li>
                            @empty
                                <li class="text-body-secondary">{{ __('catalog.no_categories') }}</li>
                            @endforelse
                        </ul>
                        <form method="POST" action="{{ route('catalog.categories.store') }}" novalidate>
                            @csrf
                            <x-form.select name="type" :label="__('catalog.fields.type')" required bag="category"
                                :options="collect(App\Enums\CategoryType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                            <x-form.input name="name" id="category_name" :label="__('catalog.fields.category_name')" required maxlength="80" bag="category" />
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('app.add') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
