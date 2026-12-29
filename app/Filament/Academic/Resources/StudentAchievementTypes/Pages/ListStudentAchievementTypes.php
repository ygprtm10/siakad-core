<?php

namespace App\Filament\Academic\Resources\StudentAchievementTypes\Pages;

use App\Filament\Academic\Resources\StudentAchievementTypes\StudentAchievementTypeResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Strictly read-only list page for Jenis Prestasi (ms-jenisprestasimhs).
 */
class ListStudentAchievementTypes extends ListRecords
{
    protected static string $resource = StudentAchievementTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.achievement_types.heading');
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
