<?php

namespace App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionGroups\Pages;

use App\Filament\Finance\Clusters\TransactionReference\Resources\TransactionGroups\TransactionGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for finance transaction groups (Kelompok).
 */
class ManageTransactionGroups extends ManageRecords
{
    protected static string $resource = TransactionGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('finance.transaction_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
