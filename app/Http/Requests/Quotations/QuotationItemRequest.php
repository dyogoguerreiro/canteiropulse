<?php

namespace App\Http\Requests\Quotations;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;

/** Item da cotação: material ou serviço ativo do catálogo e quantidade maior que zero (RN-029; CA-026). */
class QuotationItemRequest extends FormRequest
{
    use NormalizesDecimals, ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('quantity');
    }

    public function rules(): array
    {
        $table = $this->input('kind') === 'service' ? 'services' : 'materials';

        return [
            'kind' => ['required', 'in:material,service'],
            'catalog_id' => ['required', 'integer', $this->existsInOrganization($table)->where('is_active', true)],
            'quantity' => ['required', 'decimal:0,4', 'gt:0', 'max:9999999999.9999'],
        ];
    }

    public function attributes(): array
    {
        return __('quotations.fields');
    }
}
