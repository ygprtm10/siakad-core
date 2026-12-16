<?php

namespace App\Filament\Academic\Resources\Departments\Pages;

use App\Filament\Academic\Resources\Departments\DepartmentResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for a faculty department (Detail Jurusan).
 */
class ViewDepartment extends ViewRecord
{
    protected static string $resource = DepartmentResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.departments.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
