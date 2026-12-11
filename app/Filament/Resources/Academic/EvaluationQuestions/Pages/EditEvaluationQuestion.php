<?php

namespace App\Filament\Resources\Academic\EvaluationQuestions\Pages;

use App\Filament\Resources\Academic\EvaluationQuestions\EvaluationQuestionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEvaluationQuestion extends EditRecord
{
    protected static string $resource = EvaluationQuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
