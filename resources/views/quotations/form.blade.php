@php($editing = $quotation->exists)
<x-layouts.app :title="$editing ? $quotation->code : __('quotations.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('quotations.index') }}">{{ __('app.nav.quotations') }}</a></div>
        <h1 class="oc-page-header__title">{{ $editing ? $quotation->code : __('quotations.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ $editing ? route('quotations.update', $quotation) : route('quotations.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-body p-4">
                @unless ($editing)
                    {{-- RN-027: toda cotação pertence a uma obra --}}
                    <x-form.select name="project_id" :label="__('quotations.fields.project_id')" :value="$quotation->project_id" required
                        :placeholder="__('app.choose_project')" :options="$projects->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name])" />
                @endunless
                <x-form.textarea name="description" :label="__('quotations.fields.description')" :value="$quotation->description" required rows="3" maxlength="2000" :help="__('quotations.description_help')" />
                <div class="row">
                    <div class="col-md-6"><x-form.input name="quotation_date" type="date" :label="__('quotations.fields.quotation_date')" :value="$quotation->quotation_date?->format('Y-m-d')" required /></div>
                    <div class="col-md-6"><x-form.input name="deadline" type="date" :label="__('quotations.fields.deadline')" :value="$quotation->deadline?->format('Y-m-d')" :help="__('quotations.deadline_help')" /></div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ $editing ? route('quotations.show', $quotation) : route('quotations.index') }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
