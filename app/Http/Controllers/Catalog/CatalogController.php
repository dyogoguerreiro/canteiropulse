<?php

namespace App\Http\Controllers\Catalog;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CatalogItemRequest;
use App\Models\CatalogItem;
use App\Models\Category;
use App\Models\QuotationItem;
use App\Models\Unit;
use App\Services\Catalog\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Catálogo de materiais e serviços (RF-059 a RF-073). A mesma tela atende os dois:
 * {kind} é "materials" ou "services" e {item} já chega carregado do model certo (routes/web.php).
 */
class CatalogController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function index(Request $request, string $kind = 'materials'): View
    {
        $class = CatalogItem::classFor($kind);
        $this->authorize('viewAny', $class);

        $items = $class::query()
            ->search($request->query('q'))
            ->when($request->integer('category'), fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false), fn ($q) => $q->where('is_active', true))
            ->with(['unit:id,symbol', 'category:id,name'])
            ->orderBy('description')
            ->paginate(25)
            ->withQueryString();

        return view('catalog.index', [
            'kind' => $kind,
            'items' => $items,
            'categories' => Category::ofType($this->categoryType($kind))->get(['id', 'name']),
            'units' => Unit::query()->orderBy('symbol')->get(),
            'allCategories' => Category::query()->orderBy('type')->orderBy('name')->get(),
        ]);
    }

    public function create(string $kind): View
    {
        $class = CatalogItem::classFor($kind);
        $this->authorize('create', $class);

        return view('catalog.form', $this->formData($kind, new $class));
    }

    /** CA-021 / CA-022: com os campos obrigatórios e unidade válida, o item entra no catálogo. */
    public function store(CatalogItemRequest $request, string $kind): RedirectResponse
    {
        $class = CatalogItem::classFor($kind);
        $this->authorize('create', $class);
        $catalogItem = $this->catalog->create($class, $request->validated(), $request->user());

        return redirect()->route('catalog.show', [$kind, $catalogItem])->with('success', __('catalog.created'));
    }

    /** Detalhe com histórico de preços (RF-066) e as cotações em que o item aparece. */
    public function show(string $kind, CatalogItem $catalogItem): View
    {
        $this->authorize('view', $catalogItem);
        $catalogItem->load(['unit', 'category', 'priceHistories.author:id,name']);

        $quotations = QuotationItem::query()
            ->where('itemable_type', $catalogItem->kind())->where('itemable_id', $catalogItem->id)
            ->with(['quotation:id,code,project_id,status,quotation_date', 'quotation.project:id,code,name', 'unit:id,symbol'])
            ->latest('id')->limit(10)->get();

        return view('catalog.show', ['kind' => $kind, 'item' => $catalogItem, 'quotationItems' => $quotations]);
    }

    public function edit(string $kind, CatalogItem $catalogItem): View
    {
        $this->authorize('update', $catalogItem);

        return view('catalog.form', $this->formData($kind, $catalogItem));
    }

    public function update(CatalogItemRequest $request, string $kind, CatalogItem $catalogItem): RedirectResponse
    {
        $this->authorize('update', $catalogItem);
        $this->catalog->update($catalogItem, $request->validated(), $request->user());

        return redirect()->route('catalog.show', [$kind, $catalogItem])->with('success', __('catalog.updated'));
    }

    public function toggle(Request $request, string $kind, CatalogItem $catalogItem): RedirectResponse
    {
        $this->authorize('update', $catalogItem);
        $this->catalog->toggle($catalogItem, $request->user());

        return back()->with('success', __($catalogItem->is_active ? 'catalog.activated' : 'catalog.deactivated'));
    }

    private function formData(string $kind, CatalogItem $catalogItem): array
    {
        return [
            'kind' => $kind,
            'item' => $catalogItem,
            'units' => Unit::options(),
            'categories' => Category::ofType($this->categoryType($kind))->pluck('name', 'id'),
        ];
    }

    private function categoryType(string $kind): CategoryType
    {
        return $kind === 'services' ? CategoryType::Service : CategoryType::Material;
    }
}
