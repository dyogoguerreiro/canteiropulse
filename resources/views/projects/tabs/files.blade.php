<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">{{ __('projects.tabs.files') }}</h2>
                @if ($attachments->isEmpty())
                    <x-empty-state icon="bi-paperclip" :title="__('attachments.empty')" />
                @else
                    <x-attachments :items="$attachments" can-delete />
                @endif
            </div>
        </div>
    </div>
    @can('attach', $project)
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('attachments.upload') }}</h2>
                    {{-- RF-028: plantas, contratos e fotos da obra --}}
                    <form method="POST" action="{{ route('projects.attachments.store', $project) }}" enctype="multipart/form-data">
                        @csrf
                        <x-form.files name="files" :label="__('attachments.files')" />
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1" aria-hidden="true"></i>{{ __('attachments.send') }}</button>
                    </form>
                </div>
            </div>
        </div>
    @endcan
</div>
