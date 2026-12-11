<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Policy governing which grade is selected on cumulative transcript when a student repeats a course.
 */
enum RepeatCourseGradePolicy: string implements HasLabel
{
    case Best = 'best';
    case Latest = 'latest';

    public function getLabel(): string
    {
        return __('academic.repeat_policies.'.$this->value);
    }
}
