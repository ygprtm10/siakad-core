<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle statuses for SPMB broadcast campaigns.
 */
enum AdmissionBroadcastStatus: string implements HasColor, HasLabel
{
    case InProgress = 'in_progress';
    case Completed = 'completed';

    /**
     * Get the localized display label for this broadcast status.
     */
    public function getLabel(): string
    {
        return __('spmb.broadcasts.statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this broadcast status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::InProgress => 'warning',
            self::Completed => 'success',
        };
    }
}
