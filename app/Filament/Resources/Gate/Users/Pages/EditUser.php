<?php

namespace App\Filament\Resources\Gate\Users\Pages;

use App\Filament\Resources\Gate\Users\UserResource;
use App\Models\User;
use App\Services\Gate\UnitScopeService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use STS\FilamentImpersonate\Actions\Impersonate;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Impersonate::make()
                ->record($this->getRecord())
                ->label(__('gate.users.actions.impersonate'))
                ->redirectTo(static fn (User $record): string => $record->getPrimaryPanelPath())
                ->backTo(static fn (): string => UserResource::getUrl('index')),
            DeleteAction::make(),
        ];
    }

    /**
     * Populate the study program unit scope multi-select with the user's assigned scopes.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->record;
        $data['study_program_ids'] = $record->assignedStudyProgramIds();

        return $data;
    }

    protected function afterSave(): void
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
