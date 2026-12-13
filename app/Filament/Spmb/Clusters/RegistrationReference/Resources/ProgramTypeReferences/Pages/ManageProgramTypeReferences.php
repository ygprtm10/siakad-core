<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\ProgramTypeReferences\Pages;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\ProgramTypeReferences\ProgramTypeReferenceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Program Type references (Jenis Program).
 */
class ManageProgramTypeReferences extends ManageRecords
{
    protected static string $resource = ProgramTypeReferenceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.registration_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
