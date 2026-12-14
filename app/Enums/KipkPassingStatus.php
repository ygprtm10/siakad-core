<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Eligibility / passing status for KIP-Kuliah (Bidikmisi) selection.
 */
enum KipkPassingStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Passed = 'passed';
    case Failed = 'failed';

    /**
     * Get the localized display label for this KIP-Kuliah status.
     */
    public function getLabel(): string
    {
        return __('spmb.selection.kipk_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this KIP-Kuliah status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Passed => 'success',
            self::Failed => 'danger',
        };
    }
}
