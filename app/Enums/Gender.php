<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Represents student and applicant biological gender values compatible with Neo Feeder.
 */
enum Gender: string implements HasLabel
{
    case Male = 'M';
    case Female = 'F';

    /**
     * Get the localized label for this gender.
     */
    public function getLabel(): string
    {
        return __('admission.genders.'.$this->value);
    }
}
