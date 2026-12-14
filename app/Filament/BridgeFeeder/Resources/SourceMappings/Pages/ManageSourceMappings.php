<?php

namespace App\Filament\BridgeFeeder\Resources\SourceMappings\Pages;

use App\Filament\BridgeFeeder\Resources\SourceMappings\SourceMappingResource;
use App\Services\BridgeFeeder\BridgefeederMappingService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Manage page for Pengaturan > Pemetaan Sumber with Download dari Neo Feeder action.
 */
class ManageSourceMappings extends ManageRecords
{
    protected static string $resource = SourceMappingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadFromFeeder')
                ->label(__('bridgefeeder.settings.source_mappings.actions.download_from_feeder'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (): void {
                    $activeCategory = $this->tableFilters['category']['value'] ?? null;
                    $category = filled($activeCategory) ? (string) $activeCategory : null;

                    $count = app(BridgefeederMappingService::class)->downloadSourceMappingsFromFeeder($category);
                    $this->resetTable();

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.sources_downloaded', ['count' => $count]))
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
