<?php

namespace App\Filament\Academic\Resources\LectureSessions\Pages;

use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Models\Academic\LectureClassSession;
use App\Services\Academic\LectureSessionService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Edit page (Ubah Data — Jadwal / Jadwal Perkuliahan) for SIM Akademik
 * Perkuliahan > Data Kelas > Jadwal & Presensi.
 */
class EditLectureSession extends EditRecord
{
    protected static string $resource = LectureSessionResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_sessions.detail_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.lecture_sessions.detail_subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.lecture_sessions.breadcrumbs.edit');
    }

    /**
     * Eager-load summary strip, RPS plans, lecturers, and attendance rows before filling form state.
     */
    protected function resolveRecord(int|string $key): LectureClassSession
    {
        /** @var LectureClassSession $record */
        $record = parent::resolveRecord($key);

        return $record->load([
            'lectureClass.academicPeriod',
            'lectureClass.studyProgram',
            'lectureClass.course.learningPlans',
            'lectureClass.lectureSystem',
            'meetingType',
            'room',
            'sessionLecturers.employee',
            'studentAttendances.student',
            'topicFilledByEmployee',
            'topicFilledByUser',
        ]);
    }

    /**
     * Hydrate virtual lecturers, attendance tables, credits fallback, and RPS topic default.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var LectureClassSession $record */
        $record = $this->record;

        return array_merge(
            $data,
            app(LectureSessionService::class)->extractFormStateFromRecord($record),
        );
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.lecture_sessions.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureSessionResource::getUrl('index')),

            Action::make('save')
                ->label(__('academic.class_data.lecture_sessions.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancel')
                ->label(__('academic.class_data.lecture_sessions.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => LectureSessionResource::getUrl('view', ['record' => $this->record])),

            Action::make('delete')
                ->label(__('academic.class_data.lecture_sessions.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.class_data.lecture_sessions.modals.delete_heading'))
                ->modalDescription(__('academic.class_data.lecture_sessions.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.class_data.lecture_sessions.actions.delete'))
                ->visible(fn (): bool => LectureSessionResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var LectureClassSession $record */
                    $record = $this->record;

                    if (LectureSessionResource::handleSingleDelete($record)) {
                        $this->redirect(LectureSessionResource::getUrl('index'));
                    }
                }),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Atomically update the session, track Pengisi Materi on first actual_topic entry,
     * sync lecturers and attendance rows, and update Monitoring Perkuliahan flags.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var LectureClassSession $record */
        return app(LectureSessionService::class)->updateSessionFromForm(
            $record,
            $data,
            Auth::user(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return LectureSessionResource::getUrl('view', ['record' => $this->record]);
    }
}
