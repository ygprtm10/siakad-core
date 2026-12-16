<?php

namespace App\Filament\Academic\Resources\Departments\Pages;

use App\Filament\Academic\Resources\Departments\DepartmentResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for a faculty department (Detail Jurusan).
 */
class CreateDepartment extends CreateRecord
{
    protected static string $resource = DepartmentResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.departments.detail_title');
    }
}
