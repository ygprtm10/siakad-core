<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Services\Academic\StudentManagementService;
use Filament\Resources\Pages\CreateRecord;

/**
 * Create a new student master record and automatically provision their Student user account.
 */
class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    public function getTitle(): string
    {
        return __('academic.students.create_title');
    }

    /**
     * Provision a student User account before inserting the Student record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['user_id'])) {
            $user = app(StudentManagementService::class)->provisionUserForStudent($data);
            $data['user_id'] = $user->getKey();

            if (blank($data['campus_email'] ?? null)) {
                $data['campus_email'] = $user->email;
            }
        }

        return $data;
    }
}
