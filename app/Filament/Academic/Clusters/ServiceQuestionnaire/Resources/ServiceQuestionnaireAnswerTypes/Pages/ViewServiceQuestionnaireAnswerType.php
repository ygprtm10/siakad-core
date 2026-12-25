<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaireAnswerTypes\ServiceQuestionnaireAnswerTypeResource;
use App\Models\Academic\ServiceQuestionnaireAnswerType;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only detail view page for SIM Akademik Setting > Kuesioner Layanan > Jenis Jawaban.
 */
class ViewServiceQuestionnaireAnswerType extends ViewRecord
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
            Action::make('createNew')
                ->label(__('academic.service_questionnaires.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ServiceQuestionnaireAnswerTypeResource::canCreate())
                ->url(static fn (): string => ServiceQuestionnaireAnswerTypeResource::getUrl('create')),
            Action::make('edit')
                ->label(__('academic.service_questionnaires.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ServiceQuestionnaireAnswerTypeResource::canEdit($this->record))
                ->url(fn (): string => ServiceQuestionnaireAnswerTypeResource::getUrl('edit', ['record' => $this->record])),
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
}
