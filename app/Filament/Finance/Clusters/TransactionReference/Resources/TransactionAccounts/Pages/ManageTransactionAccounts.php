<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionAccounts\Pages;

use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionAccounts\TransactionAccountResource;
use App\Models\Finance\FinTransactionAccount;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;

/**
 * Modal management page for finance transaction accounts (Akun Transaksi)
 * with header Neo Feeder fee type bulk action and bottom Neo Feeder info callout.
 */
class ManageTransactionAccounts extends ManageRecords
{
    protected static string $resource = TransactionAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('selectNeofeederFeeType')
                ->label(__('finance.transaction_references.transaction_accounts.actions.assign_neofeeder_fee_type'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('info')
                ->modalHeading(fn (): ?string => empty($this->selectedTableRecords)
                    ? null
                    : __('finance.transaction_references.transaction_accounts.actions.assign_neofeeder_fee_type_modal_heading'))
                ->modalSubmitActionLabel(__('finance.transaction_references.transaction_accounts.actions.assign_neofeeder_fee_type_submit'))
                ->schema(fn (): array => empty($this->selectedTableRecords)
                    ? []
                    : [
                        Select::make('neofeeder_fee_type')
                            ->label(__('finance.transaction_references.transaction_accounts.fields.neofeeder_fee_type'))
                            ->options(static fn (): array => FinTransactionAccount::neofeederFeeTypeOptions())
                            ->required(),
                    ])
                ->action(function (array $data): void {
                    $records = $this->getSelectedTableRecords();

                    if ($records->isEmpty()) {
                        Notification::make()
                            ->title(__('finance.transaction_references.transaction_accounts.notifications.select_records_first'))
                            ->warning()
                            ->send();

                        return;
                    }

                    FinTransactionAccount::query()
                        ->whereIn('id', $records->modelKeys())
                        ->update([
                            'neofeeder_fee_type' => $data['neofeeder_fee_type'],
                        ]);

                    $this->deselectAllTableRecords();

                    Notification::make()
                        ->title(__('finance.transaction_references.transaction_accounts.notifications.neofeeder_fee_type_updated', [
                            'count' => $records->count(),
                        ]))
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label(__('finance.transaction_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            Callout::make(__('finance.transaction_references.transaction_accounts.callout_heading'))
                ->info()
                ->description(__('finance.transaction_references.transaction_accounts.callout_description'))
                ->columnSpanFull(),
        ]);
    }
}
