<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * ISO-8601 day of week enumeration (1 = Monday through 7 = Sunday) for course class schedules.
 */
enum DayOfWeek: int implements HasLabel
{
    case Monday = 1;
    case Tuesday = 2;
    case Wednesday = 3;
    case Thursday = 4;
    case Friday = 5;
    case Saturday = 6;
    case Sunday = 7;

    public function getLabel(): string
    {
        return __('academic.days.'.$this->value);
    }
}
