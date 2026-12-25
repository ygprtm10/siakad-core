<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\ServiceQuestionnaireAnswerTypeResource;
use App\Models\Academic\ServiceQuestionnaireAnswerType;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for SIM Akademik Setting > Kuesioner Layanan > Jenis Jawaban.
 */
class EditServiceQuestionnaireAnswerType extends EditRecord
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
                ->action('save'),
            Action::make('cancel')
                ->label(__('academic.service_questionnaires.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => ServiceQuestionnaireAnswerTypeResource::getUrl('view', ['record' => $this->record])),
            Action::make('delete')
                ->label(__('academic.service_questionnaires.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->visible(fn (): bool => ServiceQuestionnaireAnswerTypeResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var ServiceQuestionnaireAnswerType $record */
                    $record = $this->record;

                    if (ServiceQuestionnaireAnswerTypeResource::handleSingleDelete($record)) {
                        $this->redirect(ServiceQuestionnaireAnswerTypeResource::getUrl('index'));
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
        return ServiceQuestionnaireAnswerTypeResource::getUrl('view', ['record' => $this->record]);
    }
}
