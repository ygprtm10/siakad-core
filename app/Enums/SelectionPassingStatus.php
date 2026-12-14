<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Passing evaluation status for an individual applicant selection stage.
 */
enum SelectionPassingStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';

    /**
     * Get the localized display label for this passing status.
     */
    public function getLabel(): string
    {
        return __('spmb.selection.passing_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this passing status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Passed => 'success',
            self::Failed => 'danger',
        };
    }
}
