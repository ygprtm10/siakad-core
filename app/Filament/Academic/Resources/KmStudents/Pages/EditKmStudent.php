<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Services\Academic\KampusBerdampakService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit Biodata page for KmStudentResource.
 */
class EditKmStudent extends EditRecord
{
    protected static string $resource = KmStudentResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.edit_heading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('kampus_berdampak.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => KmStudentResource::getUrl('index', panel: 'academic')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        return app(KampusBerdampakService::class)->enrichStudentRegionNames($data);
    }

    protected function getRedirectUrl(): string
    {
        return KmStudentResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
