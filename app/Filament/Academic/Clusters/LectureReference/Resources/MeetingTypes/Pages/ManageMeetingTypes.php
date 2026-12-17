<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\MeetingTypes\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\MeetingTypes\MeetingTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for meeting types (Jenis Pertemuan).
 */
class ManageMeetingTypes extends ManageRecords
{
    protected static string $resource = MeetingTypeResource::class;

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
