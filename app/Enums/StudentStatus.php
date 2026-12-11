<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Academic status values for enrolled students.
 */
enum StudentStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Leave = 'leave';
    case Inactive = 'inactive';
    case Graduated = 'graduated';
    case DroppedOut = 'dropped_out';
    case Withdrawn = 'withdrawn';

    /**
     * Get the localized label for this student status.
     */
    public function getLabel(): string
    {
        return __('admission.student_statuses.'.$this->value);
    }

    /**
     * Get the badge color for this student status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Active => 'success',
            self::Leave => 'warning',
            self::Inactive => 'gray',
            self::Graduated => 'info',
            self::DroppedOut, self::Withdrawn => 'danger',
        };
    }
}
