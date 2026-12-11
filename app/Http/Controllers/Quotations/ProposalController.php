<?php

namespace App\Http\Controllers\Quotations;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quotations\ProposalRequest;
use App\Models\Quotation;
use App\Models\Supplier;
use App\Models\SupplierProposal;
use App\Services\Quotations\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Propostas dos fornecedores e suas revisões (RF-090 a RF-093, RN-026, RN-038, RN-039; CA-027). */
class ProposalController extends Controller
{
    public function __construct(private readonly QuotationService $quotations) {}

    public function create(Quotation $quotation): View
    {
        $this->authorize('update', $quotation);
        $quoted = $quotation->proposals()->pluck('supplier_id');

        return view('quotations.proposal-form', [
            'quotation' => $quotation->load('items.unit:id,symbol'),
            'proposal' => new SupplierProposal,
            'previous' => null,
            // Fornecedores ativos que ainda não mandaram proposta para esta cotação
            'suppliers' => Supplier::active()->whereNotIn('id', $quoted)->orderBy('name')->get(['id', 'name', 'trade_name']),
        ]);
    }

    public function store(ProposalRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);
        $supplier = Supplier::findOrFail($request->validated('supplier_id'));
        $this->quotations->registerProposal($quotation, $supplier, $request->safe()->except(['supplier_id', 'prices']), $request->validated('prices'), $request->user());

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.proposal_saved'));
    }

    /** Nova revisão: o formulário vem preenchido com a proposta anterior. */
    public function edit(Quotation $quotation, SupplierProposal $proposal): View
    {
        $this->authorize('update', $quotation);

        return view('quotations.proposal-form', [
            'quotation' => $quotation->load('items.unit:id,symbol'),
            'proposal' => $proposal,
            'previous' => $proposal->load(['items', 'supplier']),
            'suppliers' => collect(),
        ]);
    }

    public function update(ProposalRequest $request, Quotation $quotation, SupplierProposal $proposal): RedirectResponse
    {
        $this->authorize('update', $quotation);
        $this->quotations->revise($proposal, $request->safe()->except('prices'), $request->validated('prices'), $request->user());

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.revision_saved'));
    }
}
