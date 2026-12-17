<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages;

use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\VoucherResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewVoucher extends ViewRecord
{
    use HasVoucherDetails;

    protected static string $resource = VoucherResource::class;

    protected function getDetailAction(): Action
    {
        return EditAction::make()->label(__('vouchers.actions.edit'));
    }
}
