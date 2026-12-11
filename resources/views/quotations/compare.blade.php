@php
    use App\Support\Format;
    $canSelect = $quotation->status === App\Enums\QuotationStatus::UnderAnalysis && auth()->user()->can('update', $quotation);
@endphp
<x-layouts.app :title="__('quotations.compare_title', ['code' => $quotation->code])">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 oc-page-header">
        <div class="min-w-0">
            <div class="oc-eyebrow"><a href="{{ route('quotations.show', $quotation) }}">{{ $quotation->code }}</a> · {{ $quotation->project->code }} – {{ $quotation->project->name }}</div>
            <h1 class="oc-page-header__title">{{ __('quotations.compare') }}</h1>
            <div class="oc-page-header__meta">{{ __('quotations.compare_help') }}</div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <x-status :value="$quotation->status" />
            <a href="{{ route('quotations.pdf', $quotation) }}" class="btn btn-outline-secondary"><i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i>{{ __('quotations.pdf') }}</a>
        </div>
    </div>

    @if ($proposals->isEmpty())
        <div class="card"><div class="card-body p-4"><x-empty-state icon="bi-layout-three-columns" :title="__('quotations.no_proposals')" /></div></div>
    @else
        {{-- RF-094 / CA-030: itens nas linhas, fornecedores nas colunas --}}
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table oc-table oc-compare">
                        <caption class="visually-hidden">{{ __('quotations.compare_caption') }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">{{ __('quotations.fields.description_item') }}</th>
                                <th scope="col" class="text-end">{{ __('quotations.fields.quantity') }}</th>
                                @foreach ($proposals as $p)
                                    @php($best = in_array($p->id, $lowest, true))
                                    <th scope="col" @class(['text-end', 'oc-compare__col-best' => $best, 'oc-compare__col-selected' => $p->id === $quotation->selected_proposal_id])>
                                        <div>{{ $p->supplier->displayName() }}</div>
                                        <div class="small fw-normal text-body-secondary">{{ __('quotations.revision_short', ['n' => $p->revision]) }}</div>
                                        <div class="d-flex flex-wrap justify-content-end gap-1 mt-1">
                                            @if ($best)<span class="oc-status oc-status--success oc-status--sm"><i class="bi bi-trophy" aria-hidden="true"></i>{{ __('quotations.lowest') }}</span>@endif
                                            @if ($p->id === $quotation->selected_proposal_id)<span class="oc-status oc-status--primary oc-status--sm"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('quotations.chosen') }}</span>@endif
                                            @unless ($comparable[$p->id])
                                                <span class="oc-status oc-status--secondary oc-status--sm">{{ $p->isExpired() ? __('quotations.expired') : __('quotations.incomplete') }}</span>
                                            @endunless
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr>
                                    <th scope="row" class="fw-normal min-w-0">{{ $item->description }}</th>
                                    <td class="text-end text-nowrap small">{{ Format::number($item->quantity, 2) }} {{ $item->unit->symbol }}</td>
                                    @foreach ($proposals as $p)
                                        @php($price = $prices[$p->id]->get($item->id))
                                        @php($itemBest = $price && isset($itemLowest[$item->id]) && bccomp((string) $price->unit_price, $itemLowest[$item->id], 2) === 0 && $proposals->count() > 1)
                                        <td @class(['text-end text-nowrap', 'oc-compare__item-best' => $itemBest])>
                                            @if ($price)
                                                <div>{{ Format::money($price->subtotal) }}</div>
                                                <div class="small text-body-secondary">{{ Format::money($price->unit_price) }} / {{ $item->unit->symbol }}
                                                    @if ($itemBest)<span class="visually-hidden">({{ __('quotations.item_lowest') }})</span>@endif
                                                </div>
                                            @else
                                                <span class="text-body-secondary small">{{ __('quotations.not_quoted') }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            @foreach (['items_total' => 'subtotal', 'freight' => 'freight', 'discount' => 'discount'] as $field => $label)
                                <tr>
                                    <th scope="row" colspan="2">{{ Str::ucfirst(__('quotations.fields.'.$label)) }}</th>
                                    @foreach ($proposals as $p)
                                        <td class="text-end text-nowrap">{{ $field === 'discount' && (float) $p->discount > 0 ? '− ' : '' }}{{ Format::money($p->{$field}) }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th scope="row" colspan="2" class="oc-compare__total">{{ __('quotations.fields.total') }}</th>
                                @foreach ($proposals as $p)
                                    <td @class(['text-end text-nowrap oc-compare__total', 'text-success-emphasis' => in_array($p->id, $lowest, true)])>{{ Format::money($p->total) }}</td>
                                @endforeach
                            </tr>
                            <tr>
                                <th scope="row" colspan="2">{{ Str::ucfirst(__('quotations.fields.delivery_days')) }}</th>
                                @foreach ($proposals as $p)<td class="text-end small">{{ $p->delivery_days !== null ? trans_choice('quotations.days', $p->delivery_days, ['count' => $p->delivery_days]) : '—' }}</td>@endforeach
                            </tr>
                            <tr>
                                <th scope="row" colspan="2">{{ Str::ucfirst(__('quotations.fields.payment_terms')) }}</th>
                                @foreach ($proposals as $p)<td class="text-end small">{{ $p->payment_terms ?: '—' }}</td>@endforeach
                            </tr>
                            <tr>
                                <th scope="row" colspan="2">{{ Str::ucfirst(__('quotations.fields.valid_until')) }}</th>
                                @foreach ($proposals as $p)<td @class(['text-end small', 'oc-late' => $p->isExpired()])>{{ Format::date($p->valid_until) ?: '—' }}</td>@endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p class="small text-body-secondary mb-0 mt-2"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ __('quotations.comparable_rule') }}</p>
            </div>
        </div>

        @if ($quotation->selected_proposal_id)
            {{-- RN-037 / RN-038: registro da escolha --}}
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold">{{ __('quotations.selection') }}</h2>
                    <p class="mb-1">{{ __('quotations.selected_by', ['name' => $quotation->selector?->name, 'date' => Format::dateTime($quotation->selected_at)]) }}</p>
                    @if ($quotation->selection_justification)
                        <p class="small text-body-secondary mb-0"><strong>{{ Str::ucfirst(__('quotations.fields.justification')) }}:</strong> <span class="oc-pre">{{ $quotation->selection_justification }}</span></p>
                    @endif
                </div>
            </div>
        @elseif ($canSelect)
            {{-- RN-035 / RN-036: a menor é destacada, mas quem escolhe é o usuário --}}
            <form method="POST" action="{{ route('quotations.select', $quotation) }}" class="card" novalidate>
                @csrf
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold">{{ __('quotations.choose_proposal') }}</h2>
                    <fieldset class="mb-3">
                        <legend class="visually-hidden">{{ __('quotations.choose_proposal') }}</legend>
                        @foreach ($proposals->filter(fn ($p) => $comparable[$p->id]) as $p)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="proposal_id" id="proposal-{{ $p->id }}" value="{{ $p->id }}"
                                    @checked((int) old('proposal_id', $lowest[0] ?? 0) === $p->id)>
                                <label class="form-check-label" for="proposal-{{ $p->id }}">
                                    {{ $p->supplier->displayName() }} – {{ Format::money($p->total) }}
                                    @if (in_array($p->id, $lowest, true))<span class="small text-success-emphasis">({{ __('quotations.lowest') }})</span>@endif
                                </label>
                            </div>
                        @endforeach
                        @error('proposal_id')<div class="text-danger small">{{ $message }}</div>@enderror
                    </fieldset>
                    <x-form.textarea name="justification" :label="__('quotations.fields.justification')" rows="3" maxlength="2000" :help="__('quotations.justification_help')" />
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ __('quotations.confirm_selection') }}</button>
                </div>
            </form>
        @endif
    @endif
</x-layouts.app>
