<?php

namespace App\Filament\Academic\Resources\Broadcasts\Pages;

use App\Filament\Academic\Resources\Broadcasts\BroadcastResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Portal > Broadcast (Daftar Broadcast / list-broadcast).
 */
class ListBroadcasts extends ListRecords
{
    protected static string $resource = BroadcastResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.broadcasts.titles.list');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.broadcasts.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),
        ];
    }
}
