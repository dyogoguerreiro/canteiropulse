<?php

namespace App\Http\Requests\Budgets;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;

/** Cabeçalho do orçamento (RF-102, RN-041, RN-045; CA-035). A obra só é escolhida na criação. */
class BudgetRequest extends FormRequest
{
    use NormalizesDecimals, ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('bdi_percent');
    }

    public function rules(): array
    {
        $creating = $this->route('budget') === null;

        return [
            'project_id' => $creating ? ['required', 'integer', $this->existsInOrganization('projects')->whereNull('deleted_at')->whereNull('archived_at')] : ['prohibited'],
            'description' => ['required', 'string', 'max:255'],
            'bdi_percent' => ['required', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return __('budgets.fields');
    }
}
