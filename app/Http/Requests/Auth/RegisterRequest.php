<?php

namespace App\Http\Requests\Auth;

use App\Enums\PersonType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Cadastro do usuário junto com a sua empresa (RF-001, RF-011, RF-013). */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'organization_name' => ['required', 'string', 'max:150'],
            'person_type' => ['required', Rule::enum(PersonType::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('auth_pages.name'),
            'organization_name' => __('auth_pages.organization_name'),
            'person_type' => __('auth_pages.person_type'),
        ];
    }
}
