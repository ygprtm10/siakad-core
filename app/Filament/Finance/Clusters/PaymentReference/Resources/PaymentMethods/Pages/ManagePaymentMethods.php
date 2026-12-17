<?php

namespace App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentMethods\Pages;

use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\PaymentChannelResource;
use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentMethods\PaymentMethodResource;
use App\Models\Finance\FinPaymentMethod;
use App\Services\Finance\PaymentChannelService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tabbed modal management page for Payment Method Settings (Pengaturan Metode Pembayaran)
 * splitting Midtrans gateway configuration and Internal (offline/H2H/deposit) methods.
 */
class ManagePaymentMethods extends ManageRecords
{
    protected static string $resource = PaymentMethodResource::class;

    /**
     * Define the 2 native Filament 5 tabs filtering fin_payment_methods by provider.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            FinPaymentMethod::PROVIDER_MIDTRANS => Tab::make(__('finance.payment_references.payment_methods.tabs.midtrans'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('provider', FinPaymentMethod::PROVIDER_MIDTRANS))
                ->badge(static fn (): int => FinPaymentMethod::query()
                    ->where('provider', FinPaymentMethod::PROVIDER_MIDTRANS)
                    ->count()),
            FinPaymentMethod::PROVIDER_INTERNAL => Tab::make(__('finance.payment_references.payment_methods.tabs.internal'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('provider', FinPaymentMethod::PROVIDER_INTERNAL))
                ->badge(static fn (): int => FinPaymentMethod::query()
                    ->where('provider', FinPaymentMethod::PROVIDER_INTERNAL)
                    ->count()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageMidtransChannels')
                ->label(__('finance.payment_references.actions.manage_midtrans_channels'))
                ->icon(Heroicon::OutlinedSquares2x2)
                ->color('info')
                ->visible(fn (): bool => $this->isMidtransTabActive())
                ->url(static fn (): string => PaymentChannelResource::getUrl('index')),
            CreateAction::make()
                ->label(__('finance.payment_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->visible(fn (): bool => $this->activeTab === FinPaymentMethod::PROVIDER_INTERNAL)
                ->mutateDataUsing(static function (array $data): array {
                    $data['provider'] = FinPaymentMethod::PROVIDER_INTERNAL;
                    $data['is_system'] = false;

                    return $data;
                })
                ->after(static function (FinPaymentMethod $record): void {
                    if ($record->is_default) {
                        app(PaymentChannelService::class)->setDefaultMethod($record);
                    }
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getTabsContentComponent(),
            Callout::make(__('finance.payment_references.payment_methods.midtrans_callout_heading'))
                ->info()
                ->visible(fn (): bool => $this->isMidtransTabActive())
                ->description(fn (): string => $this->buildMidtransStatusDescription())
                ->footerActions([
                    Action::make('openMidtransSettings')
                        ->label(__('finance.payment_references.actions.open_midtrans_settings'))
                        ->icon(Heroicon::OutlinedCog6Tooth)
                        ->color('gray')
                        ->url(url('/admin/ms-setting')),
                    Action::make('openMidtransChannels')
                        ->label(__('finance.payment_references.actions.manage_midtrans_channels'))
                        ->icon(Heroicon::OutlinedSquares2x2)
                        ->color('info')
                        ->url(static fn (): string => PaymentChannelResource::getUrl('index')),
                ])
                ->columnSpanFull(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * Determine whether the Midtrans tab is currently selected.
     */
    private function isMidtransTabActive(): bool
    {
        return blank($this->activeTab) || $this->activeTab === FinPaymentMethod::PROVIDER_MIDTRANS;
    }

    /**
     * Build the read-only Midtrans status summary from SystemSettingService.
     */
    private function buildMidtransStatusDescription(): string
    {
        $service = app(PaymentChannelService::class);

        $environment = $service->isMidtransProduction()
            ? __('finance.payment_references.status.production')
            : __('finance.payment_references.status.sandbox');

        $passOnFee = $service->isMidtransPassOnFeeEnabled()
            ? __('finance.payment_references.status.active')
            : __('finance.payment_references.status.inactive');

        $credentials = $service->isMidtransConfigured()
            ? __('finance.payment_references.status.configured')
            : __('finance.payment_references.status.not_configured');

        return __('finance.payment_references.payment_methods.midtrans_callout_description', [
            'environment' => $environment,
            'pass_on_fee' => $passOnFee,
            'credentials' => $credentials,
        ]);
    }
}
