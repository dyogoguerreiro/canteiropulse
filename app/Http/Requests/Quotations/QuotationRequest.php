<?php

namespace App\Http\Requests\Quotations;

use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;

/** Cabeçalho da cotação (RF-084 a RF-087, RN-027; CA-025). A obra só é escolhida na criação. */
class QuotationRequest extends FormRequest
{
    use ScopedToOrganization;

    public function rules(): array
    {
        $creating = $this->route('quotation') === null;

        return [
            'project_id' => $creating ? ['required', 'integer', $this->existsInOrganization('projects')->whereNull('deleted_at')->whereNull('archived_at')] : ['prohibited'],
            'description' => ['required', 'string', 'max:2000'],
            'quotation_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date', 'after_or_equal:quotation_date'],
        ];
    }

    public function attributes(): array
    {
        return __('quotations.fields');
    }
}
