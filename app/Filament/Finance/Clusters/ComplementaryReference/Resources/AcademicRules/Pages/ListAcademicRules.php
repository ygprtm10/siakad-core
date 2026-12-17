<?php

namespace App\Filament\Finance\Clusters\ComplementaryReference\Resources\AcademicRules\Pages;

use App\Filament\Finance\Clusters\ComplementaryReference\Resources\AcademicRules\AcademicRuleResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Displays the academic activities used by finance.
 */
class ListAcademicRules extends ListRecords
{
    protected static string $resource = AcademicRuleResource::class;

    public function getTitle(): string
    {
        return __('finance.complementary_references.academic_rules.title');
    }
}
