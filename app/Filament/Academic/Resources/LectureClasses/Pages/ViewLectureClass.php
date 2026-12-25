<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail View page (Detail Kelas) for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah.
 */
class ViewLectureClass extends ViewRecord
{
    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.lecture_classes.sub_navigation.detail');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_classes.titles.detail');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.lecture_classes.sub_navigation.detail');
    }

    /**
     * Eager-load all relationships required by the Detail Kelas infolist and tabs.
     */
    protected function resolveRecord(int|string $key): LectureClass
    {
        /** @var LectureClass $record */
        $record = parent::resolveRecord($key);

        return $record->load([
            'academicPeriod',
            'studyProgram',
            'course',
            'lectureSystem',
            'studentClass',
            'lecturers.employee',
            'lecturers.lectureClass.course',
            'weeklySchedules.meetingType',
            'weeklySchedules.room',
            'distributedStudyPrograms.faculty',
            'distributedLectureSystems',
            'distributedStudentClasses',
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
                ->label(__('academic.class_data.lecture_classes.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('createNew')
                ->label(__('academic.class_data.lecture_classes.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => LectureClassResource::canCreate())
                ->url(static fn (): string => LectureClassResource::getUrl('create')),

            Action::make('edit')
                ->label(__('academic.class_data.lecture_classes.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => LectureClassResource::canEdit($this->record))
                ->url(fn (): string => LectureClassResource::getUrl('edit', ['record' => $this->record])),

            Action::make('delete')
                ->label(__('academic.class_data.lecture_classes.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.class_data.lecture_classes.modals.delete_heading'))
                ->modalDescription(__('academic.class_data.lecture_classes.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.class_data.lecture_classes.actions.delete'))
                ->visible(fn (): bool => LectureClassResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var LectureClass $record */
                    $record = $this->record;

                    if (LectureClassResource::handleSingleDelete($record)) {
                        $this->redirect(LectureClassResource::getUrl('index'));
                    }
                }),
        ];
    }
}
