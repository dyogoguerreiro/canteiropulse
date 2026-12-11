<?php

namespace App\Http\Requests\Issues;

use App\Enums\IssueStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Mudança de situação; a resolução é obrigatória ao resolver (RN-021 / CA-019). */
class IssueStatusRequest extends FormRequest
{
    protected $errorBag = 'status';

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(IssueStatus::class)],
            'resolution' => ['nullable', 'required_if:status,'.IssueStatus::Resolved->value, 'string', 'max:5000'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return __('issues.fields');
    }
}
