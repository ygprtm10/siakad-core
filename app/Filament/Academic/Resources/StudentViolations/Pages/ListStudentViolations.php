<?php

namespace App\Filament\Academic\Resources\StudentViolations\Pages;

use App\Filament\Academic\Resources\StudentViolations\StudentViolationResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kemahasiswaan > Pelanggaran > Daftar Pelanggaran
 * (slug: list-pelanggaranmhs, heading: Pelanggaran Mahasiswa).
 */
class ListStudentViolations extends ListRecords
{
    protected static string $resource = StudentViolationResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_violation.violations.heading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('student_violation.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentViolationResource::canCreate()),
        ];
    }
}
