<?php

namespace App\Filament\Academic\Resources\StudentExits\Pages;

use App\Filament\Academic\Resources\StudentExits\StudentExitResource;
use App\Models\Academic\StudentExit;
use App\Services\Academic\StudentExitService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated detail view page for Mahasiswa Keluar (/academic/list-mhskeluar/{record}).
 */
class ViewStudentExit extends ViewRecord
{
    protected static string $resource = StudentExitResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.student_exit.titles.data');
    }

    /**
     * Register all header actions unconditionally; visibility is controlled via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.administrasi.student_exit.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentExitResource::getUrl('index', panel: 'academic')),

            Action::make('createNew')
                ->label(__('academic.administrasi.student_exit.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentExitResource::canManage())
                ->url(static fn (): string => StudentExitResource::getUrl('create', panel: 'academic')),

            Action::make('edit')
                ->label(__('academic.administrasi.student_exit.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => StudentExitResource::canEdit($this->record))
                ->url(fn (): string => StudentExitResource::getUrl('edit', ['record' => $this->record], panel: 'academic')),

            Action::make('cancelExit')
                ->label(__('academic.administrasi.student_exit.actions.cancel_exit'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('danger')
                ->visible(fn (): bool => StudentExitResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedXCircle)
                ->modalHeading(__('academic.administrasi.student_exit.modals.cancel_exit.heading'))
                ->modalDescription(__('academic.administrasi.student_exit.modals.cancel_exit.description'))
                ->modalSubmitActionLabel(__('academic.administrasi.student_exit.modals.cancel_exit.confirm_button'))
                ->modalCancelActionLabel(__('academic.administrasi.student_exit.actions.cancel'))
                ->action(function (): void {
                    /** @var StudentExit $record */
                    $record = $this->record;

                    app(StudentExitService::class)->cancelExit($record);

                    Notification::make()
                        ->success()
                        ->title(__('academic.administrasi.student_exit.notifications.cancelled'))
                        ->send();

                    $this->redirect(StudentExitResource::getUrl('index', panel: 'academic'));
                }),
        ];
    }
}
