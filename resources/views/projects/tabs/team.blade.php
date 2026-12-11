@php($canManage = auth()->user()->can('manageTeam', $project))
<div class="row g-3">
    <div @class(['col-lg-8' => $canManage, 'col-12' => ! $canManage])>
        <div class="card">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-3">{{ __('projects.team') }}</h2>
                @if ($members->isEmpty())
                    <x-empty-state icon="bi-people" :title="__('projects.team_empty')" />
                @else
                    <div class="table-responsive">
                        <table class="table oc-table">
                            <thead>
                                <tr>
                                    <th scope="col">{{ __('users.fields.name') }}</th>
                                    <th scope="col">{{ __('projects.fields.role_in_project') }}</th>
                                    @if ($canManage)<th scope="col"><span class="visually-hidden">{{ __('app.actions') }}</span></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($members as $member)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="oc-avatar" aria-hidden="true">{{ $member->initials() }}</span>
                                                <div>
                                                    <div class="fw-semibold">{{ $member->name }}</div>
                                                    <div class="small text-body-secondary">{{ $member->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            {{ $member->pivot->role_in_project ?: '—' }}
                                            @if ($member->id === $project->technical_manager_id)
                                                <span class="oc-status oc-status--primary oc-status--sm ms-1">{{ Str::ucfirst(__('projects.fields.technical_manager_id')) }}</span>
                                            @endif
                                        </td>
                                        @if ($canManage)
                                            <td class="text-end">
                                                @unless ($member->id === $project->technical_manager_id)
                                                    <form method="POST" action="{{ route('projects.members.destroy', [$project, $member]) }}" data-oc-confirm="{{ __('projects.confirm_remove_member', ['name' => $member->name]) }}">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('app.remove') }}</button>
                                                    </form>
                                                @endunless
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($canManage)
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">{{ __('projects.add_member') }}</h2>
                    @if ($candidates->isEmpty())
                        <p class="text-body-secondary small mb-0">{{ __('projects.no_candidates') }}</p>
                    @else
                        <form method="POST" action="{{ route('projects.members.store', $project) }}" novalidate>
                            @csrf
                            <x-form.select name="user_id" :label="__('users.fields.name')" required :placeholder="__('app.choose')" :options="$candidates->pluck('name', 'id')" />
                            <x-form.input name="role_in_project" :label="__('projects.fields.role_in_project')" maxlength="50" :help="__('projects.role_in_project_help')" />
                            <button type="submit" class="btn btn-primary">{{ __('app.add') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
