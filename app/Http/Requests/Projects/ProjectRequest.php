<?php

namespace App\Http\Requests\Projects;

use App\Enums\ProjectStatus;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ValidatesOrganizationMember;
use App\Models\Project;
use App\Services\Organizations\CurrentOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cadastro e edição de obra (RF-019 a RF-028, RN-006 a RN-009). A Policy é conferida no controller. */
class ProjectRequest extends FormRequest
{
    use NormalizesDecimals, ValidatesOrganizationMember;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => mb_strtoupper(trim((string) $this->input('code'))),
            'state' => mb_strtoupper(trim((string) $this->input('state'))),
            // Aceita "1.234,56" (pt-BR) e "1234.56"
            'estimated_value' => self::decimal($this->input('estimated_value')),
        ]);
    }

    public function rules(): array
    {
        /** @var Project|null $project */
        $project = $this->route('project');

        return [
            // RN-006: código único dentro da empresa (outras empresas podem repetir)
            'code' => ['required', 'string', 'max:30', Rule::unique('projects', 'code')
                ->where('organization_id', app(CurrentOrganization::class)->id())
                ->ignore($project?->id)],
            'name' => ['required', 'string', 'max:150'],
            'client_name' => ['nullable', 'string', 'max:150'],
            'client_document' => ['nullable', 'string', 'max:18'],
            'client_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'size:2', 'alpha'],
            'technical_manager_id' => ['nullable', 'integer', $this->activeMember()],
            'start_date' => ['required', 'date'],
            'expected_end_date' => ['required', 'date', 'after_or_equal:start_date'], // RN-009 / CA-011
            'estimated_value' => ['nullable', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return __('projects.fields');
    }
}
