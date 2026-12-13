<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\ReportCardAssessments\Pages;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\ReportCardAssessments\ReportCardAssessmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Report Card Assessment references (Penilaian Rapor).
 */
class ManageReportCardAssessments extends ManageRecords
{
    protected static string $resource = ReportCardAssessmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.selection_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
