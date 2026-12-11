<?php

namespace App\Enums;

/** Para que serve a categoria: materiais, serviços ou fornecedores (Apêndice E, Quadro 41). */
enum CategoryType: string
{
    case Material = 'material';
    case Service = 'service';
    case Supplier = 'supplier';

    public function label(): string
    {
        return __('enums.category_type.'.$this->value);
    }
}
