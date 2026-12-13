<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Assessment categories for SPMB report card evaluations (Penilaian Rapor).
 */
enum ReportCardAssessmentCategory: string implements HasLabel
{
    case AverageScore = 'average_score';
    case SchoolAccreditation = 'school_accreditation';
    case SchoolRegion = 'school_region';
    case Achievement = 'achievement';

    /**
     * Get the localized display label for this report card assessment category.
     */
    public function getLabel(): string
    {
        return __('spmb.selection_references.report_card_assessments.categories.'.$this->value);
    }
}
