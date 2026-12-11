@php($status = $quotation->status)
<x-layouts.app :title="$quotation->code">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('projects.show', [$quotation->project_id, 'tab' => 'quotations']) }}">{{ $quotation->project->code }} · {{ $quotation->project->name }}</a></div>
            <h1 class="oc-page-header__title">{{ $quotation->code }}</h1>
            <div class="oc-page-header__meta">
                {{ \App\Support\Format::date($quotation->quotation_date) }}
                @if ($quotation->deadline) · {{ __('quotations.deadline_until', ['date' => \App\Support\Format::date($quotation->deadline)]) }} @endif
                · {{ $quotation->creator->name }}
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-status :value="$status" />
            @if ($quotation->proposals->isNotEmpty())
                <a href="{{ route('quotations.compare', $quotation) }}" class="btn btn-primary"><i class="bi bi-layout-three-columns me-1" aria-hidden="true"></i>{{ __('quotations.compare') }}</a>
                <a href="{{ route('quotations.pdf', $quotation) }}" class="btn btn-outline-secondary"><i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i>{{ __('quotations.pdf') }}</a>
            @endif
            @if ($canEdit)
                @if ($status->acceptsItems())
                    <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-outline-secondary"><i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('app.edit') }}</a>
                    <form method="POST" action="{{ route('quotations.transition', [$quotation, 'send']) }}" data-oc-confirm="{{ __('quotations.confirm_send') }}">
                        @csrf
                        <button type="submit" class="btn btn-primary" @disabled($quotation->items->isEmpty())><i class="bi bi-send me-1" aria-hidden="true"></i>{{ __('quotations.send') }}</button>
                    </form>
                @endif
                @if ($status === App\Enums\QuotationStatus::Approved)
                    <form method="POST" action="{{ route('quotations.transition', [$quotation, 'close']) }}" data-oc-confirm="{{ __('quotations.confirm_close') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-check2-all me-1" aria-hidden="true"></i>{{ __('quotations.close') }}</button>
                    </form>
                @endif
                @if ($status->canBeCancelled())
                    <form method="POST" action="{{ route('quotations.transition', [$quotation, 'cancel']) }}" data-oc-confirm="{{ __('quotations.confirm_cancel') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('quotations.cancel') }}</button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    <p class="oc-pre text-break mb-4">{{ $quotation->description }}</p>

    @if ($quotation->selectedProposal)
        <div class="alert alert-success d-flex gap-2" role="status">
            <i class="bi bi-check-circle" aria-hidden="true"></i>
            <div>
                {{ __('quotations.selected_summary', ['supplier' => $quotation->selectedProposal->supplier->displayName(), 'total' => \App\Support\Format::money($quotation->selectedProposal->total)]) }}
                <div class="small">{{ $quotation->selector?->name }} · {{ \App\Support\Format::dateTime($quotation->selected_at) }}</div>
            </div>
        </div>
    @endif

    <div class="row g-3">
        {{-- Itens da cotação (RF-088, RF-089; CA-026) --}}
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('quotations.items') }}</h2>
                    @if ($quotation->items->isEmpty())
                        <p class="small text-body-secondary">{{ __('quotations.no_items') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table oc-table">
                                <thead><tr>
                                    <th scope="col">{{ __('quotations.fields.description_item') }}</th>
                                    <th scope="col" class="text-end">{{ __('quotations.fields.quantity') }}</th>
                                    <th scope="col">{{ __('quotations.fields.unit') }}</th>
                                    @if ($canEdit && $status->acceptsItems())<th scope="col"><span class="visually-hidden">{{ __('app.actions') }}</span></th>@endif
                                </tr></thead>
                                <tbody>
                                    @foreach ($quotation->items as $item)
                                        <tr>
                                            <td class="min-w-0">{{ $item->description }} <span class="small text-body-secondary">· {{ __('catalog.kind_single.'.$item->itemable_type) }}</span></td>
                                            <td class="text-end text-nowrap">{{ \App\Support\Format::number($item->quantity, 2) }}</td>
                                            <td class="small">{{ $item->unit->symbol }}</td>
                                            @if ($canEdit && $status->acceptsItems())
                                                <td class="text-end">
                                                    <form method="POST" action="{{ route('quotations.items.destroy', [$quotation, $item]) }}">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('app.remove') }} {{ $item->description }}"><i class="bi bi-trash" aria-hidden="true"></i></button>
                                                    </form>
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ($canEdit && $status->acceptsItems())
                        <form method="POST" action="{{ route('quotations.items.store', $quotation) }}" class="row g-2 align-items-end mt-2" novalidate>
                            @csrf
                            <div class="col-md-3">
                                <x-form.select name="kind" :label="__('quotations.fields.kind')" :value="old('kind', 'material')" required
                                    :options="['material' => __('catalog.kind_single.material'), 'service' => __('catalog.kind_single.service')]" />
                            </div>
                            <div class="col-md-6">
                                {{-- Lista agrupada: o JS mostra só o grupo do tipo escolhido --}}
                                <label for="catalog_id" class="form-label fw-medium">{{ Str::ucfirst(__('quotations.fields.catalog_id')) }} <span class="text-danger-emphasis-oc" aria-hidden="true">*</span></label>
                                <select id="catalog_id" name="catalog_id" required data-oc-kind-filter="kind" @class(['form-select', 'is-invalid' => $errors->has('catalog_id')])>
                                    <option value="">{{ __('app.choose') }}</option>
                                    @foreach ($catalog as $type => $options)
                                        <optgroup label="{{ __('catalog.kinds.'.$type.'s') }}" data-kind="{{ $type }}">
                                            @foreach ($options as $id => $label)<option value="{{ $id }}" @selected(old('kind') === $type && (int) old('catalog_id') === $id)>{{ $label }}</option>@endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                @error('catalog_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="mb-3"></div>
                            </div>
                            <div class="col-md-3"><x-form.input name="quantity" inputmode="decimal" :label="__('quotations.fields.quantity')" required /></div>
                            <div class="col-12"><button type="submit" class="btn btn-outline-secondary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('quotations.add_item') }}</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Propostas recebidas, com revisões (RF-090 a RF-093; RN-039) --}}
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
                        <h2 class="h6 fw-bold mb-0">{{ __('quotations.proposals') }}</h2>
                        @if ($canEdit && $status->acceptsProposals())
                            <a href="{{ route('quotations.proposals.create', $quotation) }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('quotations.new_proposal') }}</a>
                        @endif
                    </div>
                    @forelse ($quotation->proposals as $p)
                        <div class="d-flex justify-content-between align-items-start gap-2 py-2 border-top">
                            <div class="small min-w-0">
                                <div class="fw-semibold">{{ $p->supplier->displayName() }} <span class="text-body-secondary fw-normal">{{ __('quotations.revision_short', ['n' => $p->revision]) }}</span></div>
                                <div class="text-body-secondary">{{ \App\Support\Format::money($p->total) }}
                                    @if ($p->delivery_days !== null) · {{ trans_choice('quotations.days', $p->delivery_days, ['count' => $p->delivery_days]) }} @endif
                                    @if ($p->isExpired()) · <span class="oc-late">{{ __('quotations.expired') }}</span> @endif
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <x-status :value="$p->status" class="oc-status--sm" />
                                @if ($canEdit && $status->acceptsProposals() && $p->status !== App\Enums\ProposalStatus::Superseded)
                                    <a href="{{ route('quotations.proposals.edit', [$quotation, $p]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('quotations.new_revision') }}" aria-label="{{ __('quotations.new_revision') }} – {{ $p->supplier->displayName() }}"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="small text-body-secondary mb-0">{{ $status === App\Enums\QuotationStatus::Draft ? __('quotations.send_first') : __('quotations.no_proposals') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
