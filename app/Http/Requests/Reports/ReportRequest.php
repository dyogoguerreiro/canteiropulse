<?php

namespace App\Http\Requests\Reports;

use App\Http\Requests\Concerns\ScopedToOrganization;
use App\Services\Reports\ReportService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filtros dos relatórios: tipo, obra e período (RF-127 a RF-133; CA-043). */
class ReportRequest extends FormRequest
{
    use ScopedToOrganization;

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(array_keys(ReportService::TYPES))],
            'project_id' => ['nullable', 'integer', $this->existsInOrganization('projects')->whereNull('deleted_at')],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function attributes(): array
    {
        return __('reports.fields');
    }

    /** @return array{project_id: ?int, from: ?string, to: ?string} */
    public function filters(): array
    {
        return [
            'project_id' => $this->validated('project_id') ? (int) $this->validated('project_id') : null,
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
        ];
    }
}
