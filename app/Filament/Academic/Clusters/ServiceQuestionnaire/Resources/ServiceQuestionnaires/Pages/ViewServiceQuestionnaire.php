<?php

namespace App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\Pages;

use App\Filament\Academic\Clusters\ServiceQuestionnaire\Resources\ServiceQuestionnaires\ServiceQuestionnaireResource;
use App\Models\Academic\ServiceQuestionnaire;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Read-only detail view page for SIM Akademik Setting > Kuesioner Layanan > Daftar Kuesioner Layanan.
 */
class ViewServiceQuestionnaire extends ViewRecord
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
            Action::make('createNew')
                ->label(__('academic.service_questionnaires.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ServiceQuestionnaireResource::canCreate())
                ->url(static fn (): string => ServiceQuestionnaireResource::getUrl('create')),
            Action::make('edit')
                ->label(__('academic.service_questionnaires.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ServiceQuestionnaireResource::canEdit($this->record))
                ->url(fn (): string => ServiceQuestionnaireResource::getUrl('edit', ['record' => $this->record])),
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
}
