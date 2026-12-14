<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\QuestionnaireQuestions\Pages;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\QuestionnaireQuestions\QuestionnaireQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB master Questionnaire Questions (Pertanyaan Kuesioner).
 */
class ManageQuestionnaireQuestions extends ManageRecords
{
    protected static string $resource = QuestionnaireQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.complementary_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->modalWidth('4xl'),
        ];
    }
}
