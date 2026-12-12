<?php

namespace App\Http\Requests\Budgets;

use App\Http\Requests\Concerns\NormalizesDecimals;
use App\Models\Budget;
use App\Services\Budgets\CompositionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Etapa 9: insumos de uma composição montada ou ajustada. Linhas sem descrição são ignoradas, mantendo o índice
 * do formulário (o erro aparece na linha certa). Números aceitam 1.234,56 e 1,234.56.
 */
class CompositionLinesRequest extends FormRequest
{
    use NormalizesDecimals;

    public function authorize(): bool
    {
        return $this->user()->can('import', [Budget::class, $this->route('project')]);
    }

    protected function prepareForValidation(): void
    {
        $blank = fn ($v) => $v === null || (is_string($v) && trim($v) === '');
        $number = fn ($v) => is_string($v) || is_numeric($v) ? self::decimal($v) : $v;
        $this->merge(['lines' => collect($this->input('lines', []))
            ->filter(fn ($l) => is_array($l) && ! $blank($l['description'] ?? null))
            ->map(fn ($l) => [...$l, 'coefficient' => $number($l['coefficient'] ?? null), 'unit_price' => $number($l['unit_price'] ?? null)])
            ->all()]);
    }

    public function rules(): array
    {
        return [
            'lines' => ['required', 'array', 'max:60'],
            'lines.*.category' => ['required', Rule::in(array_keys(CompositionService::CATEGORIES))],
            'lines.*.code' => ['nullable', 'string', 'max:40'],
            'lines.*.description' => ['required', 'string', 'max:500'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
            'lines.*.coefficient' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'lines.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
        ];
    }

    public function attributes(): array
    {
        return __('budgets.compositions.fields');
    }

    /** @return list<array{category: string, code: ?string, description: string, unit: ?string, coefficient: string, unit_price: ?string}> */
    public function lines(): array
    {
        return array_values(array_map(fn ($l) => [
            'category' => $l['category'], 'code' => $l['code'] ?? null, 'description' => $l['description'], 'unit' => $l['unit'] ?? null,
            'coefficient' => (string) $l['coefficient'], 'unit_price' => isset($l['unit_price']) ? (string) $l['unit_price'] : null,
        ], $this->validated('lines')));
    }
}
