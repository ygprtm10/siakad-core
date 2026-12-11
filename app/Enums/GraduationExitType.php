<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Exit classifications for Judicium (graduation, drop-out, and withdrawal) reporting.
 */
enum GraduationExitType: string implements HasColor, HasLabel
{
    case Graduated = 'graduated';
    case DroppedOut = 'dropped_out';
    case Withdrawn = 'withdrawn';

    /**
     * Get the localized label for this graduation exit type.
     */
    public function getLabel(): string
    {
        return __('academic.graduation_exit_types.'.$this->value);
    }

    /**
     * Get the Filament badge color for this graduation exit type.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Graduated => 'success',
            self::DroppedOut, self::Withdrawn => 'danger',
        };
    }

    /**
     * Map this exit classification to the corresponding StudentStatus enum value.
     */
    public function toStudentStatus(): StudentStatus
    {
        return match ($this) {
            self::Graduated => StudentStatus::Graduated,
            self::DroppedOut => StudentStatus::DroppedOut,
            self::Withdrawn => StudentStatus::Withdrawn,
        };
    }
}
