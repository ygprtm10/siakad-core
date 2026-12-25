<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\ServiceQuestionnaireResource;
use App\Models\Academic\ServiceQuestionnaire;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Setting > Kuesioner Layanan > Daftar Kuesioner Layanan.
 */
class EditServiceQuestionnaire extends EditRecord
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
                ->action('save'),
            Action::make('cancel')
                ->label(__('academic.service_questionnaires.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => ServiceQuestionnaireResource::getUrl('view', ['record' => $this->record])),
            Action::make('delete')
                ->label(__('academic.service_questionnaires.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->visible(fn (): bool => ServiceQuestionnaireResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var ServiceQuestionnaire $record */
                    $record = $this->record;

                    if (ServiceQuestionnaireResource::handleSingleDelete($record)) {
                        $this->redirect(ServiceQuestionnaireResource::getUrl('index'));
                    }
                }),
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
