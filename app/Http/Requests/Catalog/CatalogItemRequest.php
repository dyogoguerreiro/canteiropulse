<?php

namespace App\Http\Requests\Catalog;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;

/** Cadastro de material ou serviço (RF-059 a RF-073, RN-023, RN-024; CA-021, CA-022). */
class CatalogItemRequest extends FormRequest
{
    use NormalizesDecimals, ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('reference_price');
    }

    public function rules(): array
    {
        $item = $this->route('catalogItem');
        $table = $item?->getTable() ?? $this->route('kind');
        $categoryType = $table === 'services' ? 'service' : 'material';

        return [
            'code' => ['required', 'string', 'max:30', $this->uniqueInOrganization($table, 'code', $item?->id)],
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', $this->existsInOrganization('categories')->where('type', $categoryType)],
            'unit_id' => ['required', 'integer', $this->validUnit()], // CA-022
            'reference_price' => ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ];
    }

    public function attributes(): array
    {
        return __('catalog.fields');
    }
}
