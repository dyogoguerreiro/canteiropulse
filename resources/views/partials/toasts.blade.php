{{-- Avisos de sucesso e erro após cada ação (RNF-016) --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3 oc-toasts" aria-live="polite" aria-atomic="true">
    @foreach (['success' => 'bi-check-circle-fill text-success-emphasis-oc', 'error' => 'bi-x-octagon-fill text-danger-emphasis-oc'] as $type => $icon)
        @if (session($type))
            <div class="toast align-items-center border" role="{{ $type === 'error' ? 'alert' : 'status' }}" data-bs-delay="6000">
                <div class="d-flex">
                    <div class="toast-body d-flex gap-2 align-items-center">
                        <i class="bi {{ $icon }}" aria-hidden="true"></i>{{ session($type) }}
                    </div>
                    <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="{{ __('app.close') }}"></button>
                </div>
            </div>
        @endif
    @endforeach
</div>
