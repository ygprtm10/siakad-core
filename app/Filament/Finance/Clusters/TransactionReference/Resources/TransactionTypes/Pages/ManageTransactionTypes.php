<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionTypes\Pages;

use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionTypes\TransactionTypeResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

/**
 * Read-only management page for finance transaction types (Jenis Transaksi)
 * with native Filament 5 bottom numbering format callout.
 */
class ManageTransactionTypes extends ManageRecords
{
    protected static string $resource = TransactionTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            Callout::make(__('finance.transaction_references.transaction_types.callout_heading'))
                ->info()
                ->description(new HtmlString(
                    e(__('finance.transaction_references.transaction_types.callout_sequence_label'))
                    .'<br>'
                    .e(__('finance.transaction_references.transaction_types.callout_period_label'))
                ))
                ->columnSpanFull(),
        ]);
    }
}
