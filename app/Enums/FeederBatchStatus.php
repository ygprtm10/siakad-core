<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Execution status of a Neo Feeder synchronization batch.
 */
enum FeederBatchStatus: string implements HasColor, HasLabel
{
    case PreFlightFailed = 'preflight_failed';
    case Queued = 'queued';
    case Running = 'running';
    case Completed = 'completed';
    case CompletedWithErrors = 'completed_with_errors';
    case Failed = 'failed';

    /**
     * Get the localized label for this batch status.
     */
    public function getLabel(): string
    {
        return __('feeder.batch_statuses.'.$this->value);
    }

    /**
     * Get the badge color for this batch status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::PreFlightFailed => 'warning',
            self::Queued => 'gray',
            self::Running => 'info',
            self::Completed => 'success',
            self::CompletedWithErrors => 'warning',
            self::Failed => 'danger',
        };
    }
}
