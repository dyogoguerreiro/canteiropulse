<?php

namespace App\Http\Requests\Budgets;

use App\Enums\CostType;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Item do orçamento (RN-042 a RN-044; CA-036). O vínculo com o catálogo é opcional e serve para a
 * comparação item a item com a cotação (RN-048). O total é calculado no servidor.
 */
class BudgetItemRequest extends FormRequest
{
    use NormalizesDecimals, ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('quantity', 'unit_cost');
        // O formulário envia o item do catálogo como "material:12" ou "service:3"
        if (filled($catalog = $this->input('catalog'))) {
            [$type, $id] = array_pad(explode(':', (string) $catalog, 2), 2, null);
            $this->merge(['itemable_type' => $type, 'itemable_id' => $id]);
        }
    }

    public function rules(): array
    {
        $table = $this->input('itemable_type') === 'service' ? 'services' : 'materials';

        return [
            'budget_stage_id' => ['required', 'integer'], // a etapa é conferida no BudgetService
            'cost_type' => ['required', Rule::enum(CostType::class)],
            'itemable_type' => ['nullable', 'in:material,service'],
            'itemable_id' => ['nullable', 'required_with:itemable_type', 'integer', $this->existsInOrganization($table)],
            'description' => ['required', 'string', 'max:255'],
            'unit_id' => ['required', 'integer', $this->validUnit()],
            'quantity' => ['required', 'decimal:0,4', 'gt:0', 'max:9999999999.9999'],
            'unit_cost' => ['required', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
        ];
    }

    public function attributes(): array
    {
        return __('budgets.fields');
    }
}
