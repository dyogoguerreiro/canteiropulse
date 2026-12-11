@props(['items', 'canDelete' => false])
{{-- Galeria de anexos: miniaturas das fotos e lista dos PDFs, sempre pela rota protegida --}}
@if ($items->isNotEmpty())
    <ul class="list-unstyled oc-attachments mb-0">
        @foreach ($items as $file)
            <li class="oc-attachment">
                <a href="{{ route('attachments.show', $file) }}" target="_blank" rel="noopener" class="oc-attachment__link">
                    @if ($file->isImage())
                        <img src="{{ route('attachments.show', $file) }}" alt="{{ $file->original_name }}" loading="lazy" class="oc-attachment__thumb">
                    @else
                        <span class="oc-attachment__thumb oc-attachment__thumb--doc"><i class="bi bi-file-earmark-pdf fs-3" aria-hidden="true"></i></span>
                    @endif
                    <span class="oc-attachment__name text-truncate">{{ $file->original_name }}</span>
                </a>
                @if ($canDelete)
                    @can('delete', $file)
                        <form method="POST" action="{{ route('attachments.destroy', $file) }}" data-oc-confirm="{{ __('attachments.confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-link text-danger-emphasis-oc p-0">{{ __('app.delete') }}</button>
                        </form>
                    @endcan
                @endif
            </li>
        @endforeach
    </ul>
@endif
