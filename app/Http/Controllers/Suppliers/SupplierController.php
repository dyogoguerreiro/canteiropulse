<?php

namespace App\Http\Controllers\Suppliers;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Suppliers\SupplierContactRequest;
use App\Http\Requests\Suppliers\SupplierRequest;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\SupplierContact;
use App\Services\Suppliers\SupplierService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Fornecedores e contatos (RF-074 a RF-083; CA-023, CA-024). */
class SupplierController extends Controller
{
    public function __construct(private readonly SupplierService $suppliers) {}

    /** RF-082: busca por nome, nome fantasia ou documento, e filtro por categoria. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Supplier::class);

        $suppliers = Supplier::query()
            ->search($request->query('q'))
            ->when($request->integer('category'), fn ($q, $id) => $q->whereHas('categories', fn ($c) => $c->whereKey($id)))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false), fn ($q) => $q->where('is_active', true))
            ->with('categories:id,name')
            ->withCount('proposals')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('suppliers.index', ['suppliers' => $suppliers, 'categories' => $this->categories()]);
    }

    public function create(): View
    {
        $this->authorize('create', Supplier::class);

        return view('suppliers.form', ['supplier' => new Supplier, 'categories' => $this->categories()]);
    }

    /** CA-023: fornecedor com os dados obrigatórios fica disponível para as cotações. */
    public function store(SupplierRequest $request): RedirectResponse
    {
        $this->authorize('create', Supplier::class);
        $supplier = $this->suppliers->create($request->safe()->except('categories'), $request->validated('categories', []), $request->user());

        return redirect()->route('suppliers.show', $supplier)->with('success', __('suppliers.created'));
    }

    public function show(Supplier $supplier): View
    {
        $this->authorize('view', $supplier);
        $supplier->load(['contacts', 'categories:id,name']);
        $proposals = $supplier->proposals()
            ->with(['quotation:id,code,project_id,status', 'quotation.project:id,code,name'])
            ->latest()->limit(15)->get();

        return view('suppliers.show', ['supplier' => $supplier, 'proposals' => $proposals]);
    }

    public function edit(Supplier $supplier): View
    {
        $this->authorize('update', $supplier);

        return view('suppliers.form', ['supplier' => $supplier->load('categories:id'), 'categories' => $this->categories()]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);
        $this->suppliers->update($supplier, $request->safe()->except('categories'), $request->validated('categories', []), $request->user());

        return redirect()->route('suppliers.show', $supplier)->with('success', __('suppliers.updated'));
    }

    public function toggle(Request $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);
        $this->suppliers->toggle($supplier, $request->user());

        return back()->with('success', __($supplier->is_active ? 'suppliers.activated' : 'suppliers.deactivated'));
    }

    public function storeContact(SupplierContactRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->authorize('update', $supplier);
        $supplier->contacts()->create($request->validated());

        return back()->with('success', __('suppliers.contact_added'));
    }

    public function destroyContact(Supplier $supplier, SupplierContact $contact): RedirectResponse
    {
        $this->authorize('update', $supplier);
        $contact->delete();

        return back()->with('success', __('suppliers.contact_removed'));
    }

    private function categories()
    {
        return Category::ofType(CategoryType::Supplier)->get(['id', 'name']);
    }
}
