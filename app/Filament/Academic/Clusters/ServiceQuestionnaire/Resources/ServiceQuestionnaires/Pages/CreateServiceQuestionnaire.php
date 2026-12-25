<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\ServiceQuestionnaireResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Setting > Kuesioner Layanan > Daftar Kuesioner Layanan.
 */
class CreateServiceQuestionnaire extends CreateRecord
{
    protected static string $resource = ServiceQuestionnaireResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.service_questionnaires.questionnaires.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.service_questionnaires.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => ServiceQuestionnaireResource::getUrl('index')),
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
        return ServiceQuestionnaireResource::getUrl('view', ['record' => $this->record]);
    }
}
