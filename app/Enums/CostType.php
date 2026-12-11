<?php

namespace App\Enums;

/** Classificação dos custos do orçamento e das despesas (RN-044). */
enum CostType: string
{
    case Material = 'material';
    case Service = 'service';
    case Labor = 'labor';
    case Equipment = 'equipment';
    case Additional = 'additional';

    public function label(): string
    {
        return __('enums.cost_type.'.$this->value);
    }

    /** @return array<string, string> valor => rótulo, para listas de opções */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
