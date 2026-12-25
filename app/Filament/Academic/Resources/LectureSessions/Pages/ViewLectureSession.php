<?php

namespace App\Filament\Academic\Resources\LectureSessions\Pages;

use App\Filament\Academic\Resources\LectureSessions\LectureSessionResource;
use App\Models\Academic\LectureClassSession;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail View page (Detail Data — Jadwal / Jadwal Perkuliahan) for SIM Akademik
 * Perkuliahan > Data Kelas > Jadwal & Presensi.
 */
class ViewLectureSession extends ViewRecord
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
        return __('academic.class_data.lecture_sessions.breadcrumbs.view');
    }

    /**
     * Eager-load all relationships required by the View infolist and attendance tables.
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

            Action::make('edit')
                ->label(__('academic.class_data.lecture_sessions.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => LectureSessionResource::canEdit($this->record))
                ->url(fn (): string => LectureSessionResource::getUrl('edit', ['record' => $this->record])),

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
}
