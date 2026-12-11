<?php

namespace App\Http\Requests\Catalog;

use App\Http\Requests\Concerns\ScopedToOrganization;
use App\Models\Unit;
use Illuminate\Foundation\Http\FormRequest;

/** Unidade de medida personalizada da empresa (Apêndice E, Quadro 41). */
class UnitRequest extends FormRequest
{
    use ScopedToOrganization;

    protected $errorBag = 'unit'; // o formulário divide a tela com o de categorias

    public function rules(): array
    {
        return [
            'symbol' => ['required', 'string', 'max:10', function ($attribute, $value, $fail) {
                // Não repete o símbolo das unidades padrão nem das da própria empresa
                if (Unit::query()->whereRaw('lower(symbol) = ?', [mb_strtolower($value)])->exists()) {
                    $fail(__('catalog.unit_exists'));
                }
            }],
            'name' => ['required', 'string', 'max:60'],
        ];
    }

    public function attributes(): array
    {
        return __('catalog.fields');
    }
}
