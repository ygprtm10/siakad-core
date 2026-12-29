<?php

namespace App\Filament\Academic\Resources\KmStudents\Pages;

use App\Filament\Academic\Resources\KmStudents\KmStudentResource;
use App\Models\Academic\KmStudent;
use App\Services\Academic\KampusBerdampakService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Kampus Berdampak > Mahasiswa (list-mahasiswakm/tambah).
 */
class CreateKmStudent extends CreateRecord
{
    protected static string $resource = KmStudentResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.students.create_heading');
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
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return app(KampusBerdampakService::class)->enrichStudentRegionNames($data);
    }

    protected function afterCreate(): void
    {
        $record = $this->record;
        if ($record instanceof KmStudent && $record->entry_academic_period_id > 0) {
            app(KampusBerdampakService::class)->recalculateStudentSemesterHistory(
                $record,
                (int) $record->entry_academic_period_id,
            );
        }
    }

    protected function getRedirectUrl(): string
    {
        return KmStudentResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
