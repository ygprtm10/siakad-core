<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\ServiceQuestionnaireAnswerTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Setting > Kuesioner Layanan > Jenis Jawaban (list-jenisjawabanangket).
 */
class ListServiceQuestionnaireAnswerTypes extends ListRecords
{
    protected static string $resource = ServiceQuestionnaireAnswerTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.service_questionnaires.answer_types.titles.list');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.service_questionnaires.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),
        ];
    }
}
