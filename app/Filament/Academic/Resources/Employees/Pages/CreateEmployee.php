<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create a new SIM Akademik Portal > Pegawai record.
 */
class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.create');
    }

    /**
     * Unpack virtual homebase_key into canonical homebase_type, homebase_id, and homebase_program_id.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return EmployeeResource::extractHomebaseFormData($data);
    }
}
