@props(['action'])
{{-- Barra de filtros por GET: os filtros ficam na URL e podem ser compartilhados --}}
<form method="GET" action="{{ $action }}" class="card mb-3" role="search">
    <div class="card-body p-3">
        <div class="row g-2 align-items-end">
            {{ $slot }}
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1" aria-hidden="true"></i>{{ __('app.filter') }}</button>
                <a href="{{ $action }}" class="btn btn-outline-secondary">{{ __('app.clear') }}</a>
            </div>
        </div>
    </div>
</form>
