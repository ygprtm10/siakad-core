<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages;

use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\VoucherResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListVouchers extends ListRecords
{
    protected static string $resource = VoucherResource::class;

    public function getTitle(): string
    {
        return __('vouchers.list');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('vouchers.actions.add'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
