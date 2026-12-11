{{-- Aba Cotações da obra --}}
<div class="card">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <h2 class="h6 fw-bold mb-0">{{ __('app.nav.quotations') }}</h2>
            @can('create', [App\Models\Quotation::class, $project])
                <a href="{{ route('quotations.create', ['project' => $project->id]) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('quotations.new') }}</a>
            @endcan
        </div>
        @include('quotations._table', ['quotations' => $quotations, 'showProject' => false])
    </div>
</div>
