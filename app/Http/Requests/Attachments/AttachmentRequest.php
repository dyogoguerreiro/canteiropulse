<?php

namespace App\Http\Requests\Attachments;

use App\Services\Attachments\AttachmentService;
use Illuminate\Foundation\Http\FormRequest;

/** Envio de anexos: até 5 arquivos por vez, JPG/PNG/WEBP/PDF de até 10 MB (RN-053). */
class AttachmentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:5'],
            'files.*' => AttachmentService::RULES,
        ];
    }

    public function attributes(): array
    {
        return ['files' => __('attachments.files'), 'files.*' => __('attachments.file')];
    }
}
