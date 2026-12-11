<?php

namespace App\Enums;

/** Tipo de pessoa da organização (RF-013, RF-014). */
enum PersonType: string
{
    case PF = 'PF';
    case PJ = 'PJ';

    public function label(): string
    {
        return __('enums.person_type.'.$this->value);
    }
}
