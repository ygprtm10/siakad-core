<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Direction of a Neo Feeder synchronization operation.
 */
enum FeederSyncDirection: string implements HasColor, HasLabel
{
    case Pull = 'pull';
    case Push = 'push';

    /**
     * Get the localized label for this sync direction.
     */
    public function getLabel(): string
    {
        return __('feeder.directions.'.$this->value);
    }

    /**
     * Get the badge color for this sync direction.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pull => 'info',
            self::Push => 'primary',
        };
    }
}
