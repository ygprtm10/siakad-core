<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Services\Academic\CourseCatalogService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Page 1 (Read-only): Data Mata Kuliah inside CourseResource left record sub-navigation.
 */
class ViewCourse extends ViewRecord
{
    protected static string $resource = CourseResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.course_data');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.detail.titles.view');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.sub_navigation.course_data');
    }

    protected function resolveRecord(int|string $key): Model
    {
        $record = parent::resolveRecord($key);

        if ($record instanceof Course) {
            $record->loadMissing([
                'studyProgram',
                'courseType',
                'courseGroup',
                'coordinator',
                'rpsDevelopers.employee',
                'courseLecturers.employee',
            ]);
        }

        return $record;
    }

    /**
     * Header actions: Kembali ke Daftar, + Tambah Baru, Edit, Hapus.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.courses.detail.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => CourseResource::getUrl('index')),

            Action::make('createNew')
                ->label(__('academic.curriculum_management.courses.detail.actions.add_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => CourseResource::canCreate())
                ->url(static fn (): string => CourseResource::getUrl('create')),

            EditAction::make()
                ->label(__('academic.curriculum_management.courses.detail.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning'),

            DeleteAction::make()
                ->label(__('academic.curriculum_management.courses.detail.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->action(function (): void {
                    /** @var Course $course */
                    $course = $this->record;
                    $result = app(CourseCatalogService::class)->deleteCourseSafely($course);

                    $notification = Notification::make()->title($result['message']);

                    if ($result['deleted']) {
                        $notification->success()->send();
                        $this->redirect(CourseResource::getUrl('index'));

                        return;
                    }

                    $notification->warning()->send();
                }),
        ];
    }
}
