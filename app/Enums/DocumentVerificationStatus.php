<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Verification statuses for uploaded applicant documents.
 */
enum DocumentVerificationStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';

    /**
     * Get the localized label for this verification status.
     */
    public function getLabel(): string
    {
        return __('admission.document_statuses.'.$this->value);
    }

    /**
     * Get the badge color for this verification status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }
}
