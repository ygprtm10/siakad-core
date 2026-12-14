<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Verification statuses for per-applicant selection requirements (Syarat Seleksi).
 */
enum RequirementVerificationStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Revision = 'revision';

    /**
     * Get the localized display label for this verification status.
     */
    public function getLabel(): string
    {
        return __('spmb.selection.requirement_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this verification status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Revision => 'warning',
        };
    }
}
