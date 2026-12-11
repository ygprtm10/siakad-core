<?php

namespace App\Filament\Resources\Gate\Users\Pages;

use App\Filament\Resources\Gate\Users\UserResource;
use App\Models\User;
use App\Services\Gate\UnitScopeService;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function afterCreate(): void
    {
        /** @var User $record */
        $record = $this->record;
        $studyProgramIds = $this->data['study_program_ids'] ?? [];

        app(UnitScopeService::class)->syncStudyPrograms(
            $record,
            is_array($studyProgramIds) ? $studyProgramIds : [],
        );
    }
}
