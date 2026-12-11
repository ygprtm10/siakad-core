<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Outcome status of an individual Neo Feeder sync log entry.
 */
enum FeederLogStatus: string implements HasColor, HasLabel
{
    case Success = 'success';
    case Failed = 'failed';
    case Skipped = 'skipped';

    /**
     * Get the localized label for this log status.
     */
    public function getLabel(): string
    {
        return __('feeder.log_statuses.'.$this->value);
    }

    /**
     * Get the badge color for this log status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Success => 'success',
            self::Failed => 'danger',
            self::Skipped => 'gray',
        };
    }
}
