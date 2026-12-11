<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Compact lifecycle statuses for student thesis / final project administration.
 */
enum FinalProjectStatus: string implements HasColor, HasLabel
{
    case Proposed = 'proposed';
    case Approved = 'approved';
    case InProgress = 'in_progress';
    case Defended = 'defended';
    case Passed = 'passed';
    case Failed = 'failed';
    case Rejected = 'rejected';

    /**
     * Get the localized label for this thesis status.
     */
    public function getLabel(): string
    {
        return __('academic.final_project_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this thesis status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Proposed => 'warning',
            self::Approved, self::InProgress => 'info',
            self::Defended => 'primary',
            self::Passed => 'success',
            self::Failed, self::Rejected => 'danger',
        };
    }
}
