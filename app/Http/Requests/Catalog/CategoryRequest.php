<?php

namespace App\Http\Requests\Catalog;

use App\Enums\CategoryType;
use App\Http\Requests\Concerns\ScopedToOrganization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Categoria de material, serviço ou fornecedor (Apêndice E, Quadro 41). */
class CategoryRequest extends FormRequest
{
    use ScopedToOrganization;

    protected $errorBag = 'category';

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(CategoryType::class)],
            'name' => ['required', 'string', 'max:80', $this->uniqueInOrganization('categories', 'name')->where('type', (string) $this->input('type'))],
        ];
    }

    public function attributes(): array
    {
        return __('catalog.fields');
    }
}
