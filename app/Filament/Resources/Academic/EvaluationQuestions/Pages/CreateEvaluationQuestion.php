<?php

namespace App\Filament\Resources\Academic\EvaluationQuestions\Pages;

use App\Filament\Resources\Academic\EvaluationQuestions\EvaluationQuestionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEvaluationQuestion extends CreateRecord
{
    protected static string $resource = EvaluationQuestionResource::class;
}
