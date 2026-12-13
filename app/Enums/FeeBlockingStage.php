<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Defines lifecycle stages that can be blocked by unpaid invoices.
 */
enum FeeBlockingStage: string implements HasColor, HasLabel
{
    case AdmissionForm = 'admission_form';
    case Reregistration = 'reregistration';
    case StudyPlan = 'study_plan';
    case MidtermExam = 'midterm_exam';
    case FinalExam = 'final_exam';
    case Graduation = 'graduation';
    case None = 'none';

    /**
     * Get the localized label for this blocking stage.
     */
    public function getLabel(): string
    {
        return __('admission.blocking_stages.'.$this->value);
    }

    /**
     * Get the Filament semantic badge color for this blocking stage.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::AdmissionForm, self::Reregistration => 'info',
            self::StudyPlan => 'danger',
            self::MidtermExam, self::FinalExam => 'warning',
            self::Graduation => 'primary',
            self::None => 'gray',
        };
    }
}
