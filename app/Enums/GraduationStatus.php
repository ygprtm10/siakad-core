<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Approval workflow statuses for Judicium / graduation records.
 */
enum GraduationStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    /**
     * Get the localized label for this graduation status.
     */
    public function getLabel(): string
    {
        return __('academic.graduation_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this graduation status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
