<?php

namespace App\Http\Requests\DailyLogs;

use App\Models\DailyLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Diário de obra (etapa 7). Fotos: JPG, PNG ou WEBP até 10 MB cada (o EXIF é removido ao gravar). */
class DailyLogRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'log_date' => ['required', 'date', 'before_or_equal:today'],
            'weather_morning' => ['required', Rule::in(DailyLog::WEATHER)],
            'weather_afternoon' => ['required', Rule::in(DailyLog::WEATHER)],
            'workable' => ['boolean'],
            'workforce' => ['nullable', 'array', 'max:40'],
            'workforce.*.role' => ['nullable', 'string', 'max:60'],
            'workforce.*.count' => ['nullable', 'integer', 'between:0,999'],
            'equipment' => ['nullable', 'array', 'max:40'],
            'equipment.*.name' => ['nullable', 'string', 'max:80'],
            'equipment.*.count' => ['nullable', 'integer', 'between:0,999'],
            'services_done' => ['required', 'string', 'max:10000'],
            'occurrences' => ['nullable', 'string', 'max:10000'],
            'client_uuid' => ['nullable', 'uuid'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['file', 'max:10240', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['workable' => $this->boolean('workable')]);
    }

    public function attributes(): array
    {
        return __('daily_logs.fields');
    }
}
