<?php

namespace App\Enums;

/** Situação da versão do orçamento: rascunho, aprovada ou substituída por versão mais nova (RN-047). */
enum BudgetStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Superseded = 'superseded';

    public function label(): string
    {
        return __('enums.budget_status.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Approved => 'success',
            self::Superseded => 'secondary',
        };
    }
}
