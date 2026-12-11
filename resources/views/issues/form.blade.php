@php
    $editing = $issue->exists;
    $manages = auth()->user()->can('issues.manage');
@endphp
<x-layouts.app :title="$editing ? __('issues.edit') : __('issues.new')">
    <div class="oc-page-header mb-4">
        <div class="oc-eyebrow"><a href="{{ route('projects.show', [$project, 'tab' => 'issues']) }}">{{ $project->code }} · {{ $project->name }}</a></div>
        <h1 class="oc-page-header__title">{{ $editing ? $issue->title : __('issues.new') }}</h1>
        <div class="oc-page-header__meta">{{ __('app.required_hint') }}</div>
    </div>

    <form method="POST" action="{{ $editing ? route('issues.update', $issue) : route('issues.store', $project) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card">
                    <div class="card-body p-4">
                        <x-form.input name="title" :label="__('issues.fields.title')" :value="$issue->title" required maxlength="150" />
                        <x-form.textarea name="description" :label="__('issues.fields.description')" :value="$issue->description" required rows="5" maxlength="5000" />
                        <div class="row">
                            <div class="col-md-7"><x-form.input name="location" :label="__('issues.fields.location')" :value="$issue->location" maxlength="150" :help="__('issues.location_help')" /></div>
                            <div class="col-md-5"><x-form.input name="category" :label="__('issues.fields.category')" :value="$issue->category" maxlength="60" /></div>
                        </div>
                        @unless ($editing)
                            {{-- RF-054: fotos da ocorrência --}}
                            <x-form.files name="photos" :label="__('issues.photos')" />
                        @endunless
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card">
                    <div class="card-body p-4">
                        <x-form.select name="priority" :label="__('issues.fields.priority')" :value="$issue->priority" required
                            :options="collect(App\Enums\IssuePriority::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])" />
                        @if ($manages)
                            <x-form.select name="responsible_id" :label="__('issues.fields.responsible_id')" :value="$issue->responsible_id"
                                :placeholder="__('app.none')" :options="$users->pluck('name', 'id')" />
                            <x-form.input name="due_date" type="date" :label="__('issues.fields.due_date')" :value="$issue->due_date?->format('Y-m-d')" :help="__('issues.due_date_help')" />
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ __('app.save') }}</button>
            <a href="{{ $editing ? route('issues.show', $issue) : route('projects.show', [$project, 'tab' => 'issues']) }}" class="btn btn-outline-secondary">{{ __('app.cancel') }}</a>
        </div>
    </form>
</x-layouts.app>
