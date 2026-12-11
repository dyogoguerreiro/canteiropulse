<?php

namespace App\Http\Requests\Budgets;

use App\Enums\BudgetStatus;
use App\Enums\CostType;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ScopedToOrganization;
use App\Models\BudgetItem;
use App\Services\Attachments\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Despesa realizada (RF-111, RN-046). Valor maior que zero; comprovante opcional (JPG, PNG, WEBP ou PDF). */
class ExpenseRequest extends FormRequest
{
    use NormalizesDecimals, ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('amount');
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'cost_type' => ['required', Rule::enum(CostType::class)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'decimal:0,2', 'gt:0', 'max:999999999999.99'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'document_number' => ['nullable', 'string', 'max:60'],
            'supplier_id' => ['nullable', 'integer', $this->existsInOrganization('suppliers')],
            // Só itens de versão aprovada do orçamento DESTA obra
            'budget_item_id' => ['nullable', 'integer', function ($attribute, $value, $fail) use ($project) {
                $valid = BudgetItem::whereKey($value)->whereHas('budget', fn ($b) => $b
                    ->where('project_id', $project?->id)->where('status', BudgetStatus::Approved->value))->exists();
                if (! $valid) {
                    $fail(__('validation.exists', ['attribute' => __('budgets.fields.budget_item_id')]));
                }
            }],
            'receipt' => ['nullable', ...AttachmentService::RULES],
        ];
    }

    public function attributes(): array
    {
        return __('budgets.fields');
    }
}
