<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Page 1 (Create): Tambah Data Mata Kuliah under Perkuliahan > Manajemen Kurikulum > Mata Kuliah.
 */
class CreateCourse extends CreateRecord
{
    protected static string $resource = CourseResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.detail.titles.create');
    }

    /**
     * Header actions: Kembali ke Daftar, Simpan, Batal.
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
                ->action('create'),

            Action::make('cancelHeader')
                ->label(__('academic.curriculum_management.courses.detail.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(static fn (): string => CourseResource::getUrl('index')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['credits'] = round(
            (float) ($data['sks_face_to_face'] ?? 0)
            + (float) ($data['sks_practicum'] ?? 0)
            + (float) ($data['sks_field_practice'] ?? 0)
            + (float) ($data['sks_simulation'] ?? 0),
            2,
        );
        $data['is_active'] = true;
        $data['is_locked_in_curriculum'] = false;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return CourseResource::getUrl('view', ['record' => $this->record]);
    }
}
