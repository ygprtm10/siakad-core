<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Pages;

use App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\VoucherResource;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

trait HasVoucherDetails
{
    public function getTitle(): string
    {
        return __('vouchers.details');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('vouchers.actions.back'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(VoucherResource::getUrl()),
            $this->getDetailAction(),
        ];
    }

    abstract protected function getDetailAction(): Action;

    protected function getFormActions(): array
    {
        return [];
    }
}
