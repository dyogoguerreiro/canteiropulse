<x-layouts.app :title="__('budgets.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('budgets.index') }}">{{ __('app.nav.budgets') }}</a></div>
        <h1 class="oc-page-header__title">{{ __('budgets.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ route('budgets.store') }}" novalidate>
        @csrf
        <div class="card">
            <div class="card-body p-4">
                {{-- RN-041: todo orçamento pertence a uma obra --}}
                <x-form.select name="project_id" :label="__('budgets.fields.project_id')" :value="$budget->project_id" required
                    :placeholder="__('app.choose_project')" :options="$projects->mapWithKeys(fn ($p) => [$p->id => $p->code.' – '.$p->name])" />
                <div class="row">
                    <div class="col-md-8"><x-form.input name="description" :label="__('budgets.fields.description')" required maxlength="255" /></div>
                    <div class="col-md-4"><x-form.input name="bdi_percent" inputmode="decimal" :label="__('budgets.fields.bdi_percent')" value="0" required :help="__('budgets.bdi_help')" /></div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ route('budgets.index') }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
