<?php

namespace App\Filament\BridgeFeeder\Pages\Settings;

use App\Models\BridgeFeeder\BridgefeederConnection;
use App\Services\BridgeFeeder\BridgefeederSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;

/**
 * Pengaturan > Unduh Data Awal page implementing SEVIMA's performance test,
 * full initial data pull, process summary modal, and maintenance actions.
 */
class InitialDataSetupPage extends Page
{
    protected static ?string $slug = 'pengaturan/unduh-data-awal';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.bridgefeeder.pages.initial-data-setup-page';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('bridgefeeder.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('bridgefeeder.navigation.items.initial_setup');
    }

    public function getTitle(): string|Htmlable
    {
        return __('bridgefeeder.settings.initial_setup.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('bridgefeeder.settings.initial_setup.subheading');
    }

    /**
     * Get live connection telemetry for the summary header card.
     *
     * @return array{endpoint_url: string, mode: string, last_tested_at: string, latency_label: string}
     */
    #[Computed]
    public function connectionTelemetry(): array
    {
        $connection = BridgefeederConnection::resolveActive();

        return [
            'endpoint_url' => $connection->endpoint_url,
            'mode' => $connection->mode,
            'last_tested_at' => $connection->last_tested_at?->format('d M Y H:i:s') ?? __('bridgefeeder.dashboard.not_tested'),
            'latency_label' => $connection->last_latency_ms !== null
                ? __('bridgefeeder.dashboard.latency_label', ['ms' => $connection->last_latency_ms])
                : __('bridgefeeder.dashboard.not_tested'),
        ];
    }

    /**
     * Get global 4-box reporting counts.
     *
     * @return array{synced: int, ready: int, invalid: int, siakad_total: int, feeder_only: int}
     */
    #[Computed]
    public function globalCounts(): array
    {
        return app(BridgefeederSyncService::class)->getGlobalSummaryCounts();
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('testPerformance')
                ->label(__('bridgefeeder.settings.initial_setup.actions.test_performance'))
                ->icon(Heroicon::OutlinedBolt)
                ->color('info')
                ->action(function (): void {
                    $result = app(BridgefeederSyncService::class)->testConnection();
                    unset($this->connectionTelemetry);

                    Notification::make()
                        ->title($result['message'])
                        ->status($result['success'] ? 'success' : 'danger')
                        ->send();
                }),

            Action::make('downloadInitialData')
                ->label(__('bridgefeeder.settings.initial_setup.actions.download_initial'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('primary')
                ->action(function (): void {
                    $result = app(BridgefeederSyncService::class)->runInitialPull();
                    unset($this->globalCounts);

                    Notification::make()
                        ->title(__('bridgefeeder.notifications.initial_pull_done', [
                            'entities' => $result['entities_processed'],
                            'downloaded' => $result['total_downloaded'],
                            'ready' => $result['total_ready'],
                            'invalid' => $result['total_invalid'],
                        ]))
                        ->success()
                        ->send();
                }),

            Action::make('showProcess')
                ->label(__('bridgefeeder.settings.initial_setup.actions.show_process'))
                ->icon(Heroicon::OutlinedClipboardDocumentList)
                ->color('gray')
                ->modalHeading(__('bridgefeeder.settings.initial_setup.process_modal_heading'))
                ->modalContent(static fn (): View => view('filament.bridgefeeder.modals.process-summary', [
                    'matrix' => app(BridgefeederSyncService::class)->getEntityProgressMatrix(),
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('bridgefeeder.actions.close')),

            ActionGroup::make([
                Action::make('resetBridgefeederData')
                    ->label(__('bridgefeeder.settings.initial_setup.actions.reset_data'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('bridgefeeder.settings.initial_setup.reset_confirm_heading'))
                    ->modalDescription(__('bridgefeeder.settings.initial_setup.reset_confirm_description'))
                    ->action(function (): void {
                        $deleted = app(BridgefeederSyncService::class)->resetBridgefeederData();
                        unset($this->globalCounts);

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.reset_done', ['count' => $deleted]))
                            ->warning()
                            ->send();
                    }),

                Action::make('recalculateData')
                    ->label(__('bridgefeeder.settings.initial_setup.actions.recalculate_data'))
                    ->icon(Heroicon::OutlinedCalculator)
                    ->color('warning')
                    ->action(function (): void {
                        $result = app(BridgefeederSyncService::class)->recalculateAllData();
                        unset($this->globalCounts);

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.recalculated', $result))
                            ->info()
                            ->send();
                    }),

                Action::make('validateAcademicData')
                    ->label(__('bridgefeeder.settings.initial_setup.actions.validate_academic'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->color('success')
                    ->action(function (): void {
                        $result = app(BridgefeederSyncService::class)->recalculateAllData();
                        unset($this->globalCounts);

                        Notification::make()
                            ->title(__('bridgefeeder.notifications.validated', $result))
                            ->info()
                            ->send();
                    }),

                Action::make('compareAcademicData')
                    ->label(__('bridgefeeder.settings.initial_setup.actions.compare_academic'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->color('info')
                    ->modalHeading(__('bridgefeeder.settings.initial_setup.compare_modal_heading'))
                    ->modalContent(static fn (): View => view('filament.bridgefeeder.modals.global-comparison', [
                        'comparison' => app(BridgefeederSyncService::class)->compareAllAcademicData(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('bridgefeeder.actions.close')),
            ])
                ->label(__('bridgefeeder.settings.initial_setup.actions.more_actions'))
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }
}
