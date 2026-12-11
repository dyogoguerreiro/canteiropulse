<?php

namespace App\Http\Requests\Quotations;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Proposta do fornecedor (RF-090 a RF-093; RN-026, RN-030; CA-027).
 * Preços por item maiores ou iguais a zero; item em branco = o fornecedor não cotou.
 * Subtotais e total NÃO vêm do formulário: o servidor calcula (RN-031, RN-032).
 */
class ProposalRequest extends FormRequest
{
    use NormalizesDecimals, ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        $this->normalizeDecimals('freight', 'discount', 'prices.*');
    }

    public function rules(): array
    {
        $money = ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999.99'];
        $revising = $this->route('proposal') !== null;

        return [
            // RN-026: fornecedor ativo da mesma empresa (na revisão o fornecedor é o da proposta anterior)
            'supplier_id' => $revising ? ['prohibited'] : ['required', 'integer', $this->existsInOrganization('suppliers')->where('is_active', true)],
            'freight' => $money,
            'discount' => $money,
            'delivery_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'payment_terms' => ['nullable', 'string', 'max:120'],
            'valid_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'prices' => ['required', 'array'],
            'prices.*' => $money,
        ];
    }

    public function attributes(): array
    {
        return __('quotations.fields') + ['prices.*' => __('quotations.fields.unit_price')];
    }
}
