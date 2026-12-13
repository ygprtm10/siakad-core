<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Per-recipient delivery statuses for SPMB broadcast messages.
 */
enum BroadcastDeliveryStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Failed = 'failed';

    /**
     * Get the localized label for this delivery status.
     */
    public function getLabel(): string
    {
        return __('spmb.broadcasts.delivery_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this delivery status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Sent => 'success',
            self::Failed => 'danger',
        };
    }
}
