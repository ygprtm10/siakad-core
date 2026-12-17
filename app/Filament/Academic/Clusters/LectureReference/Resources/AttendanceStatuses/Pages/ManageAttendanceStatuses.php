<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\AttendanceStatuses\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\AttendanceStatuses\AttendanceStatusResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for attendance statuses (Status Hadir).
 */
class ManageAttendanceStatuses extends ManageRecords
{
    protected static string $resource = AttendanceStatusResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(static function (array $data): array {
                    $data['is_system'] = false;

                    return $data;
                }),
        ];
    }
}
