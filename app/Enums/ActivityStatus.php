<?php

namespace App\Enums;

/** Situações da atividade (ERS 2.5). O atraso não é uma situação: é calculado (RN-016). */
enum ActivityStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.activity_status.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::NotStarted => 'secondary',
            self::InProgress => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** Situações encerradas não contam como atraso (RN-016). */
    public function isClosed(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }
}
