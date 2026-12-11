<?php

namespace App\Http\Requests\Users;

use App\Enums\OrganizationRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Convite (criação) e troca de papel de usuários da empresa (RF-011 a RF-015). */
class UserRequest extends FormRequest
{
    /** Permissão conferida antes da validação (403 em vez de erros do formulário). */
    public function authorize(): bool
    {
        $member = $this->route('user');

        return $member ? $this->user()->can('update', $member) : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $creating = $this->route('user') === null;

        return [
            'name' => [Rule::requiredIf($creating), 'string', 'max:150'],
            'email' => [Rule::requiredIf($creating), 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::enum(OrganizationRole::class)],
        ];
    }

    public function attributes(): array
    {
        return __('users.fields');
    }
}
