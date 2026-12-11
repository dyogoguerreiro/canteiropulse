<?php

namespace App\Http\Requests\Suppliers;

use Illuminate\Foundation\Http\FormRequest;

/** Contato comercial do fornecedor (RF-076). */
class SupplierContactRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'role' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
        ];
    }

    public function attributes(): array
    {
        return __('suppliers.contact_fields');
    }
}
