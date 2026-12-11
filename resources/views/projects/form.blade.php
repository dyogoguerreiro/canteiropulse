@php($editing = $project->exists)
<x-layouts.app :title="$editing ? __('projects.edit') : __('projects.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow">{{ __('app.nav.projects') }}</div>
        <h1 class="oc-page-header__title">{{ $editing ? $project->name : __('projects.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ $editing ? route('projects.update', $project) : route('projects.store') }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card mb-3">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('projects.section_identification') }}</h2>
                        <div class="row">
                            <div class="col-md-4"><x-form.input name="code" :label="__('projects.fields.code')" :value="$project->code" required maxlength="30" :help="__('projects.code_help')" /></div>
                            <div class="col-md-8"><x-form.input name="name" :label="__('projects.fields.name')" :value="$project->name" required maxlength="150" /></div>
                            <div class="col-md-6"><x-form.input name="client_name" :label="__('projects.fields.client_name')" :value="$project->client_name" maxlength="150" /></div>
                            <div class="col-md-3"><x-form.input name="client_document" :label="__('projects.fields.client_document')" :value="$project->client_document" maxlength="18" /></div>
                            <div class="col-md-3"><x-form.input name="client_phone" type="tel" :label="__('projects.fields.client_phone')" :value="$project->client_phone" maxlength="20" /></div>
                        </div>
                        <x-form.textarea name="description" :label="__('projects.fields.description')" :value="$project->description" rows="3" maxlength="5000" />
                    </div>
                </div>

                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('projects.section_location') }}</h2>
                        <div class="row">
                            <div class="col-12"><x-form.input name="address" :label="__('projects.fields.address')" :value="$project->address" required maxlength="255" autocomplete="street-address" /></div>
                            <div class="col-md-9"><x-form.input name="city" :label="__('projects.fields.city')" :value="$project->city" required maxlength="100" /></div>
                            <div class="col-md-3"><x-form.input name="state" :label="__('projects.fields.state')" :value="$project->state" required maxlength="2" minlength="2" /></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">{{ __('projects.section_planning') }}</h2>
                        <x-form.select name="status" :label="__('projects.fields.status')" :value="$project->status" required
                            :options="collect(App\Enums\ProjectStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                        <x-form.select name="technical_manager_id" :label="__('projects.fields.technical_manager_id')" :value="$project->technical_manager_id"
                            :placeholder="__('app.none')" :options="$users->pluck('name', 'id')" />
                        <x-form.input name="start_date" type="date" :label="__('projects.fields.start_date')" :value="$project->start_date?->format('Y-m-d')" required />
                        <x-form.input name="expected_end_date" type="date" :label="__('projects.fields.expected_end_date')" :value="$project->expected_end_date?->format('Y-m-d')" required :help="__('projects.dates_help')" />
                        <x-form.input name="estimated_value" inputmode="decimal" :label="__('projects.fields.estimated_value')" :value="$project->estimated_value" maxlength="18" placeholder="0,00" />
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ $editing ? route('projects.show', $project) : route('projects.index') }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
