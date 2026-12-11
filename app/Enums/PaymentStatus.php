<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Verification statuses for payment transactions.
 */
enum PaymentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Failed = 'failed';

    /**
     * Get the localized label for this payment status.
     */
    public function getLabel(): string
    {
        return __('admission.payment_statuses.'.$this->value);
    }

    /**
     * Get the badge color for this payment status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Verified => 'success',
            self::Rejected, self::Expired, self::Failed => 'danger',
        };
    }
}
