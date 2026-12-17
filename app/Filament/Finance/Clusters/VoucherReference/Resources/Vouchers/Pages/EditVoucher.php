<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages;

use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\VoucherResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditVoucher extends EditRecord
{
    use HasVoucherDetails;

    protected static string $resource = VoucherResource::class;

    protected function getDetailAction(): Action
    {
        return $this->getSaveFormAction()
            ->formId('form')
            ->label(__('vouchers.actions.save'))
            ->color('success');
    }
}
