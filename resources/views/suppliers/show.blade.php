@php($canEdit = auth()->user()->can('update', $supplier))
<x-layouts.app :title="$supplier->displayName()">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('suppliers.index') }}">{{ __('app.nav.suppliers') }}</a></div>
            <h1 class="oc-page-header__title text-break">{{ $supplier->displayName() }}</h1>
            <div class="oc-page-header__meta">{{ $supplier->name }} @if ($supplier->document) · {{ \App\Support\Format::document($supplier->document) }} @endif</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @unless ($supplier->is_active)<span class="oc-status oc-status--secondary">{{ __('app.inactive') }}</span>@endunless
            @if ($canEdit)
                <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.edit') }}</a>
                <form method="POST" action="{{ route('suppliers.toggle', $supplier) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">{{ $supplier->is_active ? __('app.deactivate') : __('app.activate') }}</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-5 d-flex flex-column gap-3">
            <div class="card">
                <div class="card-body p-4">
                    <dl class="oc-dl mb-0">
                        <dt>{{ __('suppliers.fields.email') }}</dt><dd>{{ $supplier->email ?: '—' }}</dd>
                        <dt>{{ __('suppliers.fields.phone') }}</dt><dd>{{ $supplier->phone ?: '—' }}</dd>
                        <dt>{{ __('suppliers.fields.address') }}</dt>
                        <dd>{{ collect([$supplier->address, $supplier->city ? $supplier->city.($supplier->state ? '/'.$supplier->state : '') : null])->filter()->join(' · ') ?: '—' }}</dd>
                        <dt>{{ __('suppliers.fields.categories') }}</dt><dd>{{ $supplier->categories->pluck('name')->join(', ') ?: '—' }}</dd>
                        @if ($supplier->notes)<dt>{{ __('suppliers.fields.notes') }}</dt><dd class="oc-pre text-break">{{ $supplier->notes }}</dd>@endif
                    </dl>
                </div>
            </div>

            {{-- RF-076: contatos comerciais --}}
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('suppliers.contacts') }}</h2>
                    @forelse ($supplier->contacts as $contact)
                        <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-top">
                            <div class="small min-w-0">
                                <div class="fw-semibold">{{ $contact->name }} @if ($contact->role)<span class="text-body-secondary fw-normal">· {{ $contact->role }}</span>@endif</div>
                                <div class="text-body-secondary text-break">{{ collect([$contact->phone, $contact->email])->filter()->join(' · ') }}</div>
                            </div>
                            @if ($canEdit)
                                <form method="POST" action="{{ route('suppliers.contacts.destroy', [$supplier, $contact]) }}" data-oc-confirm="{{ __('suppliers.confirm_remove_contact') }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('app.remove') }} {{ $contact->name }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="small text-body-secondary">{{ __('suppliers.no_contacts') }}</p>
                    @endforelse
                    @if ($canEdit)
                        <form method="POST" action="{{ route('suppliers.contacts.store', $supplier) }}" class="mt-3" novalidate>
                            @csrf
                            <div class="row g-2">
                                <div class="col-sm-6"><x-form.input name="name" id="contact_name" :label="__('suppliers.contact_fields.name')" required maxlength="120" /></div>
                                <div class="col-sm-6"><x-form.input name="role" :label="__('suppliers.contact_fields.role')" maxlength="80" /></div>
                                <div class="col-sm-6"><x-form.input name="phone" id="contact_phone" type="tel" :label="__('suppliers.contact_fields.phone')" maxlength="20" /></div>
                                <div class="col-sm-6"><x-form.input name="email" id="contact_email" type="email" :label="__('suppliers.contact_fields.email')" maxlength="150" /></div>
                            </div>
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('suppliers.add_contact') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('suppliers.proposal_history') }}</h2>
                    @if ($proposals->isEmpty())
                        <p class="small text-body-secondary mb-0">{{ __('suppliers.no_proposals') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table oc-table">
                                <thead><tr>
                                    <th scope="col">{{ __('quotations.fields.code') }}</th>
                                    <th scope="col">{{ __('quotations.fields.project_id') }}</th>
                                    <th scope="col" class="text-end">{{ __('quotations.fields.total') }}</th>
                                    <th scope="col">{{ __('quotations.fields.status') }}</th>
                                </tr></thead>
                                <tbody>
                                    @foreach ($proposals as $p)
                                        <tr>
                                            <td class="text-nowrap"><a href="{{ route('quotations.show', $p->quotation_id) }}">{{ $p->quotation->code }}</a> <span class="small text-body-secondary">{{ __('quotations.revision_short', ['n' => $p->revision]) }}</span></td>
                                            <td class="small">{{ $p->quotation->project->code }} – {{ $p->quotation->project->name }}</td>
                                            <td class="text-end text-nowrap">{{ \App\Support\Format::money($p->total) }}</td>
                                            <td><x-status :value="$p->status" class="oc-status--sm" /></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
