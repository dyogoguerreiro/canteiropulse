@php($editing = $activity->exists)
<x-layouts.app :title="$editing ? __('activities.edit') : __('activities.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'activities']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ $editing ? $activity->name : __('activities.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ $editing ? route('activities.update', $activity) : route('activities.store', $project) }}" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-8"><x-form.input name="name" :label="__('activities.fields.name')" :value="$activity->name" required maxlength="150" /></div>
                            <div class="col-md-4"><x-form.input name="stage" :label="__('activities.fields.stage')" :value="$activity->stage" maxlength="100" :help="__('activities.stage_help')" /></div>
                        </div>
                        <x-form.textarea name="description" :label="__('activities.fields.description')" :value="$activity->description" rows="4" maxlength="5000" />
                        <x-form.textarea name="notes" :label="__('activities.fields.notes')" :value="$activity->notes" rows="2" maxlength="5000" />
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body p-4">
                        <x-form.select name="responsible_id" :label="__('activities.fields.responsible_id')" :value="$activity->responsible_id"
                            :placeholder="__('app.none')" :options="$users->pluck('name', 'id')" />
                        <div class="row">
                            <div class="col-6"><x-form.input name="start_date" type="date" :label="__('activities.fields.start_date')" :value="$activity->start_date?->format('Y-m-d')" /></div>
                            <div class="col-6"><x-form.input name="due_date" type="date" :label="__('activities.fields.due_date')" :value="$activity->due_date?->format('Y-m-d')" /></div>
                        </div>
                        <x-form.select name="status" :label="__('activities.fields.status')" :value="$activity->status" required
                            :options="collect(App\Enums\ActivityStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                        <x-form.input name="progress" type="number" min="0" max="100" step="0.01" :label="__('activities.fields.progress')" :value="$activity->progress ?? 0" required :help="__('activities.progress_help')" />
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ $editing ? route('activities.show', $activity) : route('projects.show', [$project, 'tab' => 'activities']) }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
