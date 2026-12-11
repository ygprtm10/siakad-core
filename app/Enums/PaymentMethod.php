<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Supported payment settlement methods for invoices.
 */
enum PaymentMethod: string implements HasLabel
{
    case MidtransSnap = 'midtrans_snap';
    case ManualTransfer = 'manual_transfer';
    case Waiver = 'waiver';

    /**
     * Get the localized label for this payment method.
     */
    public function getLabel(): string
    {
        return __('admission.payment_methods.'.$this->value);
    }
}
