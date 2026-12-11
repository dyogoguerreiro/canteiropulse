<?php

namespace App\Http\Requests\Projects;

use App\Http\Requests\Concerns\ValidatesOrganizationMember;
use Illuminate\Foundation\Http\FormRequest;

/** Inclusão de pessoa na equipe da obra (RF-033, RN-011). */
class ProjectMemberRequest extends FormRequest
{
    use ValidatesOrganizationMember;

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', $this->activeMember()],
            'role_in_project' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return __('projects.fields');
    }
}
