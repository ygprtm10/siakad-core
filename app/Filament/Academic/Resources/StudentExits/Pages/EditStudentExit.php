<?php

namespace App\Filament\Academic\Resources\StudentExits\Pages;

use App\Filament\Academic\Resources\StudentExits\StudentExitResource;
use App\Models\Academic\StudentExit;
use App\Services\Academic\StudentExitService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Dedicated edit page for Mahasiswa Keluar (/academic/list-mhskeluar/{record}/edit).
 */
class EditStudentExit extends EditRecord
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

            Action::make('save')
                ->label(__('academic.administrasi.student_exit.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('academic.administrasi.student_exit.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => StudentExitResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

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

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Persist exit edits transactionally via StudentExitService so student & AKM stay in sync.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var StudentExit $record */
        return app(StudentExitService::class)->updateExit($record, $data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('academic.administrasi.student_exit.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return StudentExitResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
