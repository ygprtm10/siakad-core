<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Recommendation status for an applicant's individual study program choice (PIL 1, 2, 3).
 */
enum ProgramRecommendationStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Reserve = 'reserve';

    public function getLabel(): string
    {
        return __('spmb.graduation.recommendation_statuses.'.$this->value);
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Accepted => 'success',
            self::Rejected => 'danger',
            self::Reserve => 'warning',
        };
    }
}
