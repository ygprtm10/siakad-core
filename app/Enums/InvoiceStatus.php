<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Lifecycle statuses for student and applicant invoices.
 */
enum InvoiceStatus: string implements HasColor, HasLabel
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Waived = 'waived';
    case Split = 'split';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * Get the localized label for this invoice status.
     */
    public function getLabel(): string
    {
        return __('admission.invoice_statuses.'.$this->value);
    }

    /**
     * Get the badge color for this invoice status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::Paid => 'success',
            self::Waived => 'info',
            self::Split => 'primary',
            self::Expired, self::Cancelled => 'danger',
        };
    }

    /**
     * Determine whether this invoice status satisfies payment clearance requirements.
     */
    public function isSettled(): bool
    {
        return in_array($this, [self::Paid, self::Waived], true);
    }
}
