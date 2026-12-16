<?php

namespace App\Filament\Academic\Resources\Faculties\Pages;

use App\Filament\Academic\Resources\Faculties\FacultyResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for a faculty record.
 */
class ViewFaculty extends ViewRecord
{
    protected static string $resource = FacultyResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.faculties.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
