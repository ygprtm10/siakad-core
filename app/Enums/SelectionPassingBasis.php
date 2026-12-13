<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Passing evaluation basis for SPMB selection types (Nilai vs Kelengkapan).
 */
enum SelectionPassingBasis: string implements HasLabel
{
    case Score = 'score';
    case Completeness = 'completeness';

    /**
     * Get the localized display label for this passing basis.
     */
    public function getLabel(): string
    {
        return __('spmb.selection_references.selection_types.passing_bases.'.$this->value);
    }
}
