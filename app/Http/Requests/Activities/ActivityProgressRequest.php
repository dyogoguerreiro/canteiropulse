<?php

namespace App\Http\Requests\Activities;

use App\Enums\ActivityStatus;
use App\Services\Attachments\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Atualização de avanço com comentário e fotos (RF-041, RF-043, RF-047). */
class ActivityProgressRequest extends FormRequest
{
    protected $errorBag = 'progress';

    protected function prepareForValidation(): void
    {
        $this->merge(['progress' => str_replace(',', '.', trim((string) $this->input('progress')))]);
    }

    public function rules(): array
    {
        return [
            'progress' => ['required', 'decimal:0,2', 'between:0,100'],
            'status' => ['required', Rule::enum(ActivityStatus::class)],
            'comment' => ['nullable', 'string', 'max:2000'],
            'photos' => ['nullable', 'array', 'max:5'],
            'photos.*' => AttachmentService::RULES,
        ];
    }

    public function attributes(): array
    {
        return __('activities.fields');
    }
}
