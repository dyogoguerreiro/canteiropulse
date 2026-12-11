<?php

namespace App\Http\Requests\Activities;

use App\Enums\ActivityStatus;
use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Http\Requests\Concerns\ValidatesOrganizationMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cadastro e edição de atividade (RF-037 a RF-042, RN-012 a RN-015). */
class ActivityRequest extends FormRequest
{
    use NormalizesDecimals, ValidatesOrganizationMember;

    protected function prepareForValidation(): void
    {
        $this->merge(['progress' => str_replace(',', '.', trim((string) $this->input('progress', '0')))]);
        $this->normalizeDecimals('planned_value');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'stage' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'responsible_id' => ['nullable', 'integer', $this->activeMember()],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'progress' => ['required', 'decimal:0,2', 'between:0,100'], // RN-013 / CA-014
            'status' => ['required', Rule::enum(ActivityStatus::class)],
            // Etapa 4: cronograma
            'wbs' => ['nullable', 'string', 'max:30'],
            'duration_days' => ['nullable', 'integer', 'between:1,3650'],
            'planned_value' => ['nullable', 'decimal:0,2', 'gte:0', 'max:999999999999.99'],
            'predecessors' => ['nullable', 'array', 'max:50'],
            'predecessors.*' => ['integer', Rule::exists('activities', 'id')->where('project_id', $this->projectId())],
            'lag_days' => ['nullable', 'integer', 'between:-365,365'],
        ];
    }

    private function projectId(): int
    {
        return (int) ($this->route('project')?->id ?? $this->route('activity')?->project_id);
    }

    public function attributes(): array
    {
        return __('activities.fields');
    }
}
