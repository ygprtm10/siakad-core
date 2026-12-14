<?php

namespace App\Filament\BridgeFeeder\Resources\ProgramMappings\Pages;

use App\Filament\BridgeFeeder\Resources\ProgramMappings\ProgramMappingResource;
use App\Services\BridgeFeeder\BridgefeederMappingService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Manage page for Pengaturan > Program Studi with Download Prodi and Sambungkan Prodi actions.
 */
class ManageProgramMappings extends ManageRecords
{
    protected static string $resource = ProgramMappingResource::class;

    public function mount(): void
    {
        app(BridgefeederMappingService::class)->ensureProgramMappings();

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadProdi')
                ->label(__('bridgefeeder.settings.program_mappings.actions.download_prodi'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (): void {
                    $count = app(BridgefeederMappingService::class)->downloadStudyProgramsFromFeeder();
                    $this->resetTable();

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.programs_downloaded', ['count' => $count]))
                        ->success()
                        ->send();
                }),

            Action::make('connectProdi')
                ->label(__('bridgefeeder.settings.program_mappings.actions.connect_prodi'))
                ->icon(Heroicon::OutlinedLink)
                ->color('success')
                ->action(function (): void {
                    $count = app(BridgefeederMappingService::class)->autoConnectStudyPrograms();
                    $this->resetTable();

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.programs_connected', ['count' => $count]))
                        ->success()
                        ->send();
                }),
        ];
    }
}
