<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Student attendance statuses recorded during a class meeting.
 */
enum AttendanceStatus: string implements HasColor, HasLabel
{
    case Present = 'present';
    case Excused = 'excused';
    case Sick = 'sick';
    case Absent = 'absent';

    public function getLabel(): string
    {
        return __('academic.attendance_statuses.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Present => 'success',
            self::Excused => 'info',
            self::Sick => 'warning',
            self::Absent => 'danger',
        };
    }
}
