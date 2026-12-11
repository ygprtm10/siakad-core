<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Classification of an academic course within a curriculum.
 */
enum CourseType: string implements HasColor, HasLabel
{
    case Mandatory = 'mandatory';
    case Elective = 'elective';
    case FinalProject = 'final_project';

    public function getLabel(): string
    {
        return __('academic.course_types.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Mandatory => 'primary',
            self::Elective => 'info',
            self::FinalProject => 'warning',
        };
    }
}
