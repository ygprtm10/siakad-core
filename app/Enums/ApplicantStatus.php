<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * State machine enum for admission applicant lifecycle transitions.
 */
enum ApplicantStatus: string implements HasColor, HasLabel
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Passed = 'passed';
    case Failed = 'failed';
    case Enrolled = 'enrolled';

    /**
     * Get the localized label for this status.
     */
    public function getLabel(): string
    {
        return __('admission.applicant_statuses.'.$this->value);
    }

    /**
     * Get the Filament badge color for this status.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Verified => 'primary',
            self::Passed => 'success',
            self::Failed => 'danger',
            self::Enrolled => 'warning',
        };
    }

    /**
     * Determine whether transitioning from the current status to the target status is allowed.
     */
    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Draft => $target === self::Submitted,
            self::Submitted => in_array($target, [self::Verified, self::Draft], true),
            self::Verified => in_array($target, [self::Passed, self::Failed], true),
            self::Passed => $target === self::Enrolled,
            self::Enrolled => $target === self::Passed,
            self::Failed => false,
        };
    }
}
