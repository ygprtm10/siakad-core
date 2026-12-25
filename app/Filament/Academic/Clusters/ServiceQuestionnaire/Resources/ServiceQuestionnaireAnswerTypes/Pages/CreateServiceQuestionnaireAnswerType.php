<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\ServiceQuestionnaireAnswerTypeResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Setting > Kuesioner Layanan > Jenis Jawaban.
 */
class CreateServiceQuestionnaireAnswerType extends CreateRecord
{
    protected static string $resource = ServiceQuestionnaireAnswerTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.service_questionnaires.answer_types.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.service_questionnaires.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ServiceQuestionnaireAnswerTypeResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.service_questionnaires.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return ServiceQuestionnaireAnswerTypeResource::getUrl('view', ['record' => $this->record]);
    }
}
