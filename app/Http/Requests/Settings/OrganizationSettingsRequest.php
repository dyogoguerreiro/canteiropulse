<?php

namespace App\Http\Requests\Settings;

use App\Enums\PersonType;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dados da empresa e preferências (RF-008, RF-138, RF-145). */
class OrganizationSettingsRequest extends FormRequest
{
    /** Permissão conferida antes da validação: quem não pode alterar recebe 403, sem ver erros do formulário. */
    public function authorize(): bool
    {
        return $this->user()->can('manageSettings', app(CurrentOrganization::class)->get());
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'person_type' => ['required', Rule::enum(PersonType::class)],
            'document' => ['nullable', 'string', 'max:18'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:255'],
            'locale' => ['required', Rule::in(array_keys(config('app.available_locales')))],
            'currency' => ['required', Rule::in(['BRL', 'USD', 'EUR'])],
            'theme' => ['required', Rule::in(['dark', 'light'])],
            'logo' => ['nullable', 'file', 'max:2048', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
        ];
    }

    public function attributes(): array
    {
        return __('settings.fields');
    }
}
