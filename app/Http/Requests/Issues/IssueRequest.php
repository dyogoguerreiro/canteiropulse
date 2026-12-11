<?php

namespace App\Http\Requests\Issues;

use App\Enums\IssuePriority;
use App\Http\Requests\Concerns\ValidatesOrganizationMember;
use App\Services\Attachments\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cadastro e edição de pendência (RF-048 a RF-054, RN-018 a RN-020). */
class IssueRequest extends FormRequest
{
    use ValidatesOrganizationMember;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', 'max:60'],
            'priority' => ['required', Rule::enum(IssuePriority::class)], // CA-018
            'responsible_id' => ['nullable', 'integer', $this->activeMember()],
            'due_date' => ['nullable', 'date'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => AttachmentService::RULES,
        ];
    }

    public function attributes(): array
    {
        return __('issues.fields');
    }
}
