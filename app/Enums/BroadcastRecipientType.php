<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Supported recipient source categories for SPMB broadcasts.
 */
enum BroadcastRecipientType: string implements HasLabel
{
    case Applicant = 'applicant';
    case Interest = 'interest';

    /**
     * Get the localized label for this recipient category.
     */
    public function getLabel(): string
    {
        return __('spmb.broadcasts.recipient_types.'.$this->value);
    }
}
