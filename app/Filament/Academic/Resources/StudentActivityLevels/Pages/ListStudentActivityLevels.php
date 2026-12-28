<?php

namespace App\Filament\Academic\Resources\StudentActivityLevels\Pages;

use App\Filament\Academic\Resources\StudentActivityLevels\StudentActivityLevelResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Strictly read-only list page for Tingkat Prestasi (ms-tingkatprestasimhs).
 */
class ListStudentActivityLevels extends ListRecords
{
    protected static string $resource = StudentActivityLevelResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.levels.heading');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
