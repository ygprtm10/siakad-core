<?php

namespace App\Filament\Finance\Resources\Discounts\Pages;

use Filament\Actions\Action;

/**
 * Keep the discount and its rules in one transaction with header controls.
 */
trait HasDiscountDetails
{
    public function hasDatabaseTransactions(): bool
    {
        return true;
    }

    public function getTitle(): string
    {
        return __('discounts.details');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('discounts.actions.back'))
                ->color('gray')
                ->url(static::getResource()::getUrl()),
            $this->getSubmitFormAction()->formId('form')->label(__('discounts.actions.save')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl();
    }
}
