<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Supported answer input modes for master SPMB questionnaire questions.
 */
enum QuestionnaireAnswerType: string implements HasColor, HasLabel
{
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case Essay = 'essay';

    /**
     * Get the localized display label for this questionnaire answer type.
     */
    public function getLabel(): string
    {
        return __('spmb.complementary_references.questionnaire_questions.answer_types.'.$this->value);
    }

    /**
     * Get the Filament badge color for this questionnaire answer type.
     */
    public function getColor(): string
    {
        return match ($this) {
            self::SingleChoice => 'info',
            self::MultipleChoice => 'primary',
            self::Essay => 'warning',
        };
    }
}
