<?php

namespace App\Filament\Finance\Clusters\TariffReference\Resources\UktGroups\Pages;

use App\Filament\Finance\Clusters\TariffReference\Resources\UktGroups\UktGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * List tuition groups and manage them through modal actions.
 */
class ManageUktGroups extends ManageRecords
{
    protected static string $resource = UktGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
