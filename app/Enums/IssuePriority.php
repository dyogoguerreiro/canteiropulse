<?php

namespace App\Enums;

/** Prioridade da pendência (ERS 2.6), da mais baixa à crítica. */
enum IssuePriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return __('enums.issue_priority.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Low => 'secondary',
            self::Medium => 'primary',
            self::High => 'warning',
            self::Critical => 'danger',
        };
    }
}
