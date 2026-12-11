<?php

namespace App\Http\Requests\Quotations;

use Illuminate\Foundation\Http\FormRequest;

/** Escolha da proposta (RN-036, RN-037). A obrigação da justificativa é conferida no QuotationService. */
class SelectProposalRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'proposal_id' => ['required', 'integer'],
            'justification' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return __('quotations.fields');
    }
}
