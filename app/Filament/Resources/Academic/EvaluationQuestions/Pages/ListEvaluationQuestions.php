<?php

namespace App\Filament\Resources\Academic\EvaluationQuestions\Pages;

use App\Filament\Resources\Academic\EvaluationQuestions\EvaluationQuestionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListEvaluationQuestions extends ListRecords
{
    protected static string $resource = EvaluationQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
