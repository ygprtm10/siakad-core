<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Hierarchy levels for institutional work units synchronized from Campus Identity, Faculties, and Study Programs.
 */
enum WorkUnitLevel: string implements HasLabel
{
    case University = 'university';
    case Faculty = 'faculty';
    case StudyProgram = 'study_program';

    /**
     * Get the localized label for this work unit level.
     */
    public function getLabel(): string
    {
        return __('gate.work_units.levels.'.$this->value);
    }

    /**
     * Determine whether this level represents a parent container node in the hierarchy tree.
     */
    public function isParentNode(): bool
    {
        return in_array($this, [self::University, self::Faculty], true);
    }

    /**
     * Get the zero-based indentation depth for this hierarchy level.
     */
    public function depth(): int
    {
        return match ($this) {
            self::University => 0,
            self::Faculty => 1,
            self::StudyProgram => 2,
        };
    }
}
