<?php

namespace App\Http\Controllers\Quotations;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Quotations\QuotationItemRequest;
use App\Http\Requests\Quotations\QuotationRequest;
use App\Http\Requests\Quotations\SelectProposalRequest;
use App\Models\CatalogItem;
use App\Models\Material;
use App\Models\Project;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Service;
use App\Models\SupplierProposal;
use App\Services\Quotations\QuotationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Cotações: cadastro, itens, envio, comparação, escolha e relatório (RF-084 a RF-101, UC-017 a UC-021). */
class QuotationController extends Controller
{
    public function __construct(private readonly QuotationService $quotations) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Quotation::class);
        $user = $request->user();
        $status = QuotationStatus::tryFrom((string) $request->query('status'));

        $quotations = Quotation::query()
            ->visibleTo($user)
            ->when($request->integer('project'), fn ($q, $id) => $q->where('project_id', $id))
            ->when($status, fn ($q) => $q->where('status', $status->value))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->whereLike('code', '%'.addcslashes($term, '%_\\').'%')
                ->orWhereLike('description', '%'.addcslashes($term, '%_\\').'%')))
            ->with(['project:id,code,name', 'selectedProposal:id,total,supplier_id', 'selectedProposal.supplier:id,name,trade_name'])
            ->withCount(['items', 'currentProposals'])
            ->latest('quotation_date')->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('quotations.index', [
            'quotations' => $quotations,
            'status' => $status,
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Quotation::class);

        return view('quotations.form', [
            'quotation' => new Quotation(['quotation_date' => now(), 'project_id' => $request->integer('project') ?: null]),
            'projects' => Project::visibleTo($request->user())->whereNull('archived_at')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(QuotationRequest $request): RedirectResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));
        $this->authorize('view', $project);
        $this->authorize('create', [Quotation::class, $project]);
        $quotation = $this->quotations->create($project, $request->safe()->except('project_id'), $request->user());

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.created'));
    }

    public function show(Quotation $quotation): View
    {
        $this->authorize('view', $quotation);
        $quotation->load(['project:id,code,name,archived_at', 'creator:id,name', 'selector:id,name', 'items.unit:id,symbol',
            'proposals.supplier:id,name,trade_name', 'selectedProposal.supplier:id,name,trade_name']);

        $canEdit = auth()->user()->can('update', $quotation);

        return view('quotations.show', [
            'quotation' => $quotation,
            'canEdit' => $canEdit,
            'catalog' => $canEdit && $quotation->status->acceptsItems() ? $this->catalogOptions() : [],
        ]);
    }

    public function edit(Quotation $quotation): View
    {
        $this->authorize('update', $quotation);

        return view('quotations.form', ['quotation' => $quotation, 'projects' => collect()]);
    }

    public function update(QuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);
        $this->quotations->update($quotation, $request->validated());

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.updated'));
    }

    /** CA-026. */
    public function storeItem(QuotationItemRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);
        $catalogItem = CatalogItem::classFor($request->validated('kind'))::findOrFail($request->validated('catalog_id'));
        $this->quotations->addItem($quotation, $catalogItem, $request->validated('quantity'));

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.item_added'));
    }

    public function destroyItem(Quotation $quotation, QuotationItem $item): RedirectResponse
    {
        $this->authorize('update', $quotation);
        $this->quotations->removeItem($item);

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.item_removed'));
    }

    /** Mudanças de situação: enviar aos fornecedores, encerrar ou cancelar (Figura 6). */
    public function transition(Request $request, Quotation $quotation, string $action): RedirectResponse
    {
        $this->authorize('update', $quotation);
        match ($action) {
            'send' => $this->quotations->send($quotation, $request->user()),
            'close' => $this->quotations->close($quotation, $request->user()),
            'cancel' => $this->quotations->cancel($quotation, $request->user()),
        };

        return redirect()->route('quotations.show', $quotation)->with('success', __('quotations.status_saved'));
    }

    /** CA-030: itens nas linhas, fornecedores nas colunas, totais e a menor proposta destacada. */
    public function compare(Quotation $quotation): View
    {
        $this->authorize('view', $quotation);
        $quotation->load(['project:id,code,name,archived_at', 'selector:id,name']);

        return view('quotations.compare', ['quotation' => $quotation, ...$this->quotations->comparison($quotation)]);
    }

    /** CA-031 / CA-032: escolha registrada com autor e data; justificativa se não for a menor. */
    public function select(SelectProposalRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);
        $proposal = SupplierProposal::where('quotation_id', $quotation->id)->findOrFail($request->validated('proposal_id'));
        $this->quotations->select($quotation, $proposal, $request->validated('justification'), $request->user());

        return redirect()->route('quotations.compare', $quotation)->with('success', __('quotations.selected'));
    }

    /** CA-034: relatório em PDF com itens, fornecedores, valores e condições comerciais. */
    public function pdf(Quotation $quotation): Response
    {
        $this->authorize('view', $quotation);
        $quotation->load(['project:id,code,name,city,state', 'organization', 'selector:id,name']);
        $data = ['quotation' => $quotation, ...$this->quotations->comparison($quotation)];

        return Pdf::loadView('quotations.pdf', $data)->setPaper('a4', 'landscape')
            ->download($quotation->code.'.pdf');
    }

    /** Materiais e serviços ativos para o campo "adicionar item", agrupados por tipo. */
    private function catalogOptions(): array
    {
        $format = fn ($item) => [$item->id => trim($item->code.' – '.$item->description.' ('.$item->unit->symbol.')')];

        return [
            'material' => Material::active()->with('unit:id,symbol')->orderBy('description')->get()->mapWithKeys($format)->all(),
            'service' => Service::active()->with('unit:id,symbol')->orderBy('description')->get()->mapWithKeys($format)->all(),
        ];
    }
}
