<?php

namespace App\Enums;

/**
 * Estados da cotação (TCC, Figura 6): nasce em elaboração, aguarda propostas quando os itens estão
 * definidos, entra em análise com a primeira proposta, é aprovada com a seleção e, por fim, encerrada.
 * Até a aprovação pode ser cancelada.
 */
enum QuotationStatus: string
{
    case Draft = 'draft';
    case AwaitingProposals = 'awaiting_proposals';
    case UnderAnalysis = 'under_analysis';
    case Approved = 'approved';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.quotation_status.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::AwaitingProposals => 'warning',
            self::UnderAnalysis => 'primary',
            self::Approved, self::Closed => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** Itens só mudam enquanto a cotação está em elaboração. */
    public function acceptsItems(): bool
    {
        return $this === self::Draft;
    }

    /** Propostas novas ou revisões: depois de enviada e antes de encerrada (RN-039). */
    public function acceptsProposals(): bool
    {
        return in_array($this, [self::AwaitingProposals, self::UnderAnalysis, self::Approved], true);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this, [self::Draft, self::AwaitingProposals, self::UnderAnalysis], true);
    }
}
