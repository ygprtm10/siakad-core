<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Defines supported admission entry tracks (Regular, Scholarship, KIP-K).
 */
enum AdmissionTrackType: string implements HasColor, HasLabel
{
    case Regular = 'regular';
    case Scholarship = 'scholarship';
    case KipK = 'kip_k';

    /**
     * Get the localized label for this admission track type.
     */
    public function getLabel(): string
    {
        return __('admission.track_types.'.$this->value);
    }

    /**
     * Get the badge color for this admission track type.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Regular => 'info',
            self::Scholarship => 'warning',
            self::KipK => 'success',
        };
    }
}
