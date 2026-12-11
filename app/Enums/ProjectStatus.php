<?php

namespace App\Enums;

/** Situações da obra (ERS 2.3). */
enum ProjectStatus: string
{
    case Planning = 'planning';
    case InProgress = 'in_progress';
    case Paused = 'paused';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.project_status.'.$this->value);
    }

    /** Cor do selo na tela. */
    public function tone(): string
    {
        return match ($this) {
            self::Planning => 'primary',
            self::InProgress => 'warning',
            self::Paused => 'secondary',
            self::Completed => 'success',
            self::Cancelled => 'danger',
        };
    }

    /** RN-010: só obras concluídas ou canceladas podem ser arquivadas. */
    public function canBeArchived(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }
}
