<?php

namespace App\Filament\Academic\Resources\Faculties\Pages;

use App\Filament\Academic\Resources\Faculties\FacultyResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for a faculty record.
 */
class EditFaculty extends EditRecord
{
    protected static string $resource = FacultyResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.faculties.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
