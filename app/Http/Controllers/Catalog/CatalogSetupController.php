<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\CategoryRequest;
use App\Http\Requests\Catalog\UnitRequest;
use App\Models\Category;
use App\Models\Material;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;

/** Tabelas de apoio do catálogo: unidades personalizadas e categorias (Apêndice E, Quadro 41). */
class CatalogSetupController extends Controller
{
    public function storeUnit(UnitRequest $request): RedirectResponse
    {
        $this->authorize('create', Material::class);
        Unit::create($request->validated());

        return back()->with('success', __('catalog.unit_created'));
    }

    public function storeCategory(CategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Material::class);
        Category::create($request->validated());

        return back()->with('success', __('catalog.category_created'));
    }
}
