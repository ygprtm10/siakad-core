<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\VoucherRules\Pages;

use App\Filament\Finance\Clusters\VoucherReference\Resources\VoucherRules\VoucherRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageVoucherRules extends ManageRecords
{
    protected static string $resource = VoucherRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('vouchers.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(fn (): array => [
                    'fin_voucher_id' => $this->getTableFilterState('fin_voucher_id')['value'] ?? null,
                ]),
        ];
    }
}
