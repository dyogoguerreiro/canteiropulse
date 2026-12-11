<?php

namespace App\Http\Requests\Budgets;

use Illuminate\Foundation\Http\FormRequest;

/** Envio do orçamento em Excel (.xlsx ou .xlsm) e, opcionalmente, do arquivo de composições. Até 20 MB cada. */
class BudgetImportRequest extends FormRequest
{
    private const EXCEL = ['file', 'max:20480', 'extensions:xlsx,xlsm',
        'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel.sheet.macroEnabled.12,application/zip'];

    public function authorize(): bool
    {
        return $this->user()->can('import', [\App\Models\Budget::class, $this->route('project')]);
    }

    public function rules(): array
    {
        return [
            'budget_file' => ['required', ...self::EXCEL],
            'compositions_file' => ['nullable', ...self::EXCEL],
        ];
    }

    public function attributes(): array
    {
        return __('budgets.fields');
    }
}
