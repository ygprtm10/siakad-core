<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Defines scholarship discount calculation methods.
 */
enum DiscountType: string implements HasLabel
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';

    /**
     * Get the localized label for this discount type.
     */
    public function getLabel(): string
    {
        return __('admission.discount_types.'.$this->value);
    }
}
