<?php

namespace App\Filament\Spmb\Resources\BroadcastResource\Pages;

use App\Filament\Spmb\Resources\BroadcastResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

/**
 * List page for SPMB Broadcast campaigns under Referensi -> Broadcast.
 */
class ListBroadcasts extends ListRecords
{
    protected static string $resource = BroadcastResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('spmb.broadcasts.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
