<?php

namespace App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\Pages;

use App\Filament\Finance\Clusters\PaymentReference\Resources\PaymentChannels\PaymentChannelResource;
use App\Models\Finance\FinPaymentChannel;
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
 * Tabbed modal management page for Payment Channels (Channel Pembayaran)
 * splitting Midtrans SNAP checkout channels and Internal offline/bank channels.
 */
class ManagePaymentChannels extends ManageRecords
{
    protected static string $resource = PaymentChannelResource::class;

    /**
     * Define the 2 native Filament 5 tabs filtering fin_payment_channels by provider.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            FinPaymentChannel::PROVIDER_MIDTRANS => Tab::make(__('finance.payment_references.payment_channels.tabs.midtrans'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('provider', FinPaymentChannel::PROVIDER_MIDTRANS))
                ->badge(static fn (): int => FinPaymentChannel::query()
                    ->where('provider', FinPaymentChannel::PROVIDER_MIDTRANS)
                    ->count()),
            FinPaymentChannel::PROVIDER_INTERNAL => Tab::make(__('finance.payment_references.payment_channels.tabs.internal'))
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->where('provider', FinPaymentChannel::PROVIDER_INTERNAL))
                ->badge(static fn (): int => FinPaymentChannel::query()
                    ->where('provider', FinPaymentChannel::PROVIDER_INTERNAL)
                    ->count()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('finance.payment_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->after(static function (FinPaymentChannel $record): void {
                    if ($record->is_default) {
                        app(PaymentChannelService::class)->setDefaultChannel($record);
                    }
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getTabsContentComponent(),
            Callout::make(__('finance.payment_references.payment_channels.midtrans_callout_heading'))
                ->info()
                ->visible(fn (): bool => $this->isMidtransTabActive())
                ->description(__('finance.payment_references.payment_channels.midtrans_callout_description'))
                ->footerActions([
                    Action::make('openMidtransSettings')
                        ->label(__('finance.payment_references.actions.open_midtrans_settings'))
                        ->icon(Heroicon::OutlinedCog6Tooth)
                        ->color('gray')
                        ->url(url('/admin/ms-setting')),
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
        return blank($this->activeTab) || $this->activeTab === FinPaymentChannel::PROVIDER_MIDTRANS;
    }
}
