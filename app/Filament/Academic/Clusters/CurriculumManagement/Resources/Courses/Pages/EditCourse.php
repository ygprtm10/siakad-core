<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Models\Academic\Course;
use App\Services\Academic\CourseCatalogService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Page 1 (Edit): Edit Data Mata Kuliah enforcing server-side curriculum lock immutability
 * and reactive SKS summation.
 */
class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.detail.titles.edit');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.courses.detail.actions.edit');
    }

    /**
     * Header actions: Kembali ke Daftar, Simpan, Batal, Hapus.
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

            Action::make('saveHeader')
                ->label(__('academic.curriculum_management.courses.detail.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelHeader')
                ->label(__('academic.curriculum_management.courses.detail.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(fn (): string => CourseResource::getUrl('view', ['record' => $this->record])),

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

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Course $course */
        $course = $this->record;

        if ($course->is_locked_in_curriculum) {
            $data['curriculum_year'] = $course->curriculum_year;
            $data['code'] = $course->code;
            $data['name'] = $course->name;
            $data['sks_face_to_face'] = $course->sks_face_to_face;
            $data['sks_practicum'] = $course->sks_practicum;
            $data['sks_field_practice'] = $course->sks_field_practice;
            $data['sks_simulation'] = $course->sks_simulation;
            $data['credits'] = $course->credits;

            return $data;
        }

        $data['credits'] = round(
            (float) ($data['sks_face_to_face'] ?? 0)
            + (float) ($data['sks_practicum'] ?? 0)
            + (float) ($data['sks_field_practice'] ?? 0)
            + (float) ($data['sks_simulation'] ?? 0),
            2,
        );

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return CourseResource::getUrl('view', ['record' => $this->record]);
    }
}
