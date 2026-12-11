<?php

namespace App\Enums;

/** Situações da pendência (ERS 2.6). */
enum IssueStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.issue_status.'.$this->value);
    }

    public function tone(): string
    {
        return match ($this) {
            self::Open => 'warning',
            self::InProgress => 'primary',
            self::Resolved => 'success',
            self::Cancelled => 'secondary',
        };
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Resolved, self::Cancelled], true);
    }
}
