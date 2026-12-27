<?php

namespace App\Filament\Academic\Resources\YudisiumParticipants\Pages;

use App\Filament\Academic\Resources\YudisiumParticipants\YudisiumParticipantResource;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationHistory;
use App\Services\Academic\YudisiumParticipantService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Edit page for SIM Akademik Perkuliahan > Data Yudisium > Daftar Yudisium / Tambah Peserta:
 * Data Yudisium — Detail Mahasiswa Peserta Yudisium (slug: list-yudisium/{record}/edit).
 */
class EditYudisiumParticipant extends EditRecord
{
    protected static string $resource = YudisiumParticipantResource::class;

    private bool $didAutoGraduate = false;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.participants.create_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.participants.create_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.actions.edit');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('yudisium.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => YudisiumParticipantResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(fn (): bool => $this->record instanceof YudisiumApplication && YudisiumParticipantResource::canEdit($this->record))
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('yudisium.actions.cancel'))
                ->color('warning')
                ->icon(Heroicon::OutlinedXMark)
                ->url(fn (): string => YudisiumParticipantResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

            Action::make('delete')
                ->label(__('yudisium.actions.delete'))
                ->color('danger')
                ->icon(Heroicon::OutlinedTrash)
                ->visible(fn (): bool => $this->record instanceof YudisiumApplication && YudisiumParticipantResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalHeading(__('yudisium.participants.modals.delete.heading'))
                ->modalDescription(__('yudisium.participants.modals.delete.description'))
                ->modalCancelActionLabel(__('yudisium.actions.cancel'))
                ->action(function (): void {
                    abort_unless($this->record instanceof YudisiumApplication && YudisiumParticipantResource::canDelete($this->record), 403);

                    $this->record->delete();

                    Notification::make()
                        ->success()
                        ->title(__('yudisium.participants.notifications.deleted'))
                        ->send();

                    $this->redirect(YudisiumParticipantResource::getUrl('index', panel: 'academic'));
                }),

            Action::make('history')
                ->label(__('yudisium.participants.actions.change_history'))
                ->color('warning')
                ->icon(Heroicon::OutlinedClock)
                ->visible(fn (): bool => $this->record instanceof YudisiumApplication && YudisiumParticipantResource::canView($this->record))
                ->url(fn (): string => YudisiumParticipantResource::getUrl('history', ['record' => $this->record], panel: 'academic')),
        ];
    }

    /**
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Hydrate read-only academic metric displays alongside editable document fields.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var YudisiumApplication $record */
        $record = $this->record;
        $record->loadMissing(['student.studyProgram', 'student.semesterStatuses.academicPeriod']);

        $service = app(YudisiumParticipantService::class);
        $student = $record->student;
        $statusDisplay = $service->resolveStudentStatusDisplay($student);
        $metrics = $student instanceof Student
            ? $service->resolveStudentMetrics($student)
            : ['semester' => '-', 'credits' => '-', 'ipk_formatted' => '-'];

        $data['student_status_display'] = $statusDisplay['label'];
        $data['semester_display'] = (string) $metrics['semester'];
        $data['credits_display'] = (string) $metrics['credits'];
        $data['ipk_display'] = (string) $metrics['ipk_formatted'];
        $data['is_diploma_collected'] = (bool) $record->is_diploma_collected;

        return $data;
    }

    /**
     * Persist participant updates via YudisiumParticipantService::createOrUpdateParticipant()
     * so auto-graduation & yudisium_application_histories audit logging run atomically.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var YudisiumApplication $application */
        $application = $record;

        $data['application_id'] = (int) $application->getKey();
        $data['student_id'] = (int) $application->student_id;
        $data['is_diploma_collected'] = (bool) ($data['is_diploma_collected'] ?? false);

        if (! $data['is_diploma_collected']) {
            $data['diploma_collected_at'] = null;
        }

        $this->didAutoGraduate = filled($data['sk_number'] ?? null)
            && filled($data['sk_date'] ?? null)
            && filled($data['graduation_date'] ?? null);

        return app(YudisiumParticipantService::class)->createOrUpdateParticipant(
            $data,
            YudisiumApplicationHistory::ACTION_UPDATE,
        );
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->didAutoGraduate
            ? __('yudisium.participants.notifications.updated_graduated')
            : __('yudisium.participants.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return YudisiumParticipantResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
