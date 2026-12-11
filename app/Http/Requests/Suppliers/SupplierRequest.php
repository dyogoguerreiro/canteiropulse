<?php

namespace App\Http\Requests\Suppliers;

use App\Enums\PersonType;
use App\Http\Requests\Concerns\ScopedToOrganization;
use App\Rules\CpfCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cadastro de fornecedor (RF-074 a RF-080; CA-023). CPF/CNPJ válido e único na empresa. */
class SupplierRequest extends FormRequest
{
    use ScopedToOrganization;

    protected function prepareForValidation(): void
    {
        // O documento é conferido e gravado só com dígitos
        if (filled($this->input('document'))) {
            $this->merge(['document' => preg_replace('/\D/', '', (string) $this->input('document'))]);
        }
    }

    public function rules(): array
    {
        $digits = $this->input('person_type') === PersonType::PF->value ? 11 : 14;

        return [
            'name' => ['required', 'string', 'max:150'],
            'trade_name' => ['nullable', 'string', 'max:150'],
            'person_type' => ['required', Rule::enum(PersonType::class)],
            'document' => ['nullable', 'string', "size:$digits", new CpfCnpj, $this->uniqueInOrganization('suppliers', 'document', $this->route('supplier')?->id)],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'size:2', 'alpha'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', $this->existsInOrganization('categories')->where('type', 'supplier')],
        ];
    }

    public function attributes(): array
    {
        return __('suppliers.fields');
    }
}
