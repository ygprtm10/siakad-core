<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\LearningSystemReferences\Pages;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\LearningSystemReferences\LearningSystemReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Learning System references (Sistem Kuliah).
 */
class ManageLearningSystemReferences extends ManageRecords
{
    protected static string $resource = LearningSystemReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.registration_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
