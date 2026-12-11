<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Represents administrative hierarchy levels aligned with Neo Feeder GetWilayah.
 */
enum RegionLevel: string implements HasLabel
{
    case Province = 'province';
    case Regency = 'regency';
    case District = 'district';

    /**
     * Get the localized label for this region level.
     */
    public function getLabel(): string
    {
        return __('reference.region_levels.'.$this->value);
    }
}
