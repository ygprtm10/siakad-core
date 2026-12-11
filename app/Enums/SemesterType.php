<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Represents the semester type within an academic period (Neo Feeder standard).
 */
enum SemesterType: int implements HasLabel
{
    case Odd = 1;
    case Even = 2;
    case Short = 3;

    /**
     * Get the localized label for this semester type.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::Odd => __('reference.semester_types.odd'),
            self::Even => __('reference.semester_types.even'),
            self::Short => __('reference.semester_types.short'),
        };
    }
}
