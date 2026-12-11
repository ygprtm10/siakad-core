<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Student semester activity (AKM) status aligned with Neo Feeder reporting.
 */
enum StudentActivityStatus: string implements HasColor, HasLabel
{
    case Active = 'active';
    case Leave = 'leave';
    case Inactive = 'inactive';

    public function getLabel(): string
    {
        return __('academic.activity_statuses.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Active => 'success',
            self::Leave => 'warning',
            self::Inactive => 'gray',
        };
    }
}
