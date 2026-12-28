<?php

namespace App\Filament\Academic\Resources\StudentActivityTypes\Pages;

use App\Filament\Academic\Resources\StudentActivityTypes\StudentActivityTypeResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Strictly read-only list page for Jenis Aktivitas dan Prestasi (ms-jenisaktivitasmhs).
 */
class ListStudentActivityTypes extends ListRecords
{
    protected static string $resource = StudentActivityTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.types.heading');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
