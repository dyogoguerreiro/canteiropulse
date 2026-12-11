<?php

namespace App\Enums;

/** Situação da proposta: recebida, escolhida ou substituída por uma revisão (RN-038, RN-039). */
enum ProposalStatus: string
{
    case Received = 'received';
    case Selected = 'selected';
    case Superseded = 'superseded';

    public function label(): string
    {
        return __('enums.proposal_status.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Received => 'primary',
            self::Selected => 'success',
            self::Superseded => 'secondary',
        };
    }
}
