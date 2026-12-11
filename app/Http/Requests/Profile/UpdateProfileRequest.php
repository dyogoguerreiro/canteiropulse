<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dados pessoais e idioma preferido do próprio usuário (RF-005, RF-136, RF-145, RNF-034). */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'locale' => $this->input('locale') ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9()+\-\s]+$/'],
            'locale' => ['nullable', Rule::in(array_keys(config('app.available_locales')))],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('auth_pages.name'),
            'phone' => __('profile.phone'),
            'locale' => __('profile.locale'),
        ];
    }
}
