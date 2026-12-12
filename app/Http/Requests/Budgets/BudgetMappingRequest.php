<?php

namespace App\Http\Requests\Budgets;

use App\Http\Requests\Concerns\ScopedToOrganization;
use App\Models\Budget;
use App\Services\Budgets\Import\BudgetWorkbookReader;
use App\Services\Budgets\Import\WorkbookLoader;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Etapa 9: colunas indicadas para uma planilha própria. A aba precisa estar entre as da conferência
 * (o controller passa a lista em "sheets"); descrição e total são obrigatórios; nome repetido é recusado.
 */
class BudgetMappingRequest extends FormRequest
{
    use ScopedToOrganization;

    public function authorize(): bool
    {
        return $this->user()->can('import', [Budget::class, $this->route('project')]);
    }

    public function rules(): array
    {
        $column = ['integer', 'between:0,'.(WorkbookLoader::MAX_COLUMNS - 1)];

        return [
            'sheet' => ['required', 'string', 'max:120'],
            'header_row' => ['required', 'integer', 'between:1,'.WorkbookLoader::MAX_ROWS],
            'columns' => ['required', 'array:'.implode(',', BudgetWorkbookReader::FIELDS)],
            'columns.description' => ['required', ...$column],
            'columns.total' => ['required', ...$column],
            'columns.*' => ['nullable', ...$column],
            // Não sobrescreve o mapeamento de outro usuário da empresa
            'save_as' => ['nullable', 'string', 'max:80', $this->uniqueInOrganization('budget_import_mappings', 'name')],
        ];
    }

    public function attributes(): array
    {
        return __('budgets.mapping.fields');
    }

    /** @return array{sheet: string, header_row: int, columns: array<string, int>} */
    public function mapping(): array
    {
        return [
            'sheet' => $this->validated('sheet'), 'header_row' => (int) $this->validated('header_row'),
            'columns' => array_map('intval', array_filter($this->validated('columns'), fn ($v) => $v !== null && $v !== '')),
        ];
    }
}
