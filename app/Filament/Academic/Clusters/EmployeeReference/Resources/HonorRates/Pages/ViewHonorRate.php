<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\HonorRateResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for an honorarium rate schedule (Detail Tarif Honor).
 */
class ViewHonorRate extends ViewRecord
{
    protected static string $resource = HonorRateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.employee_references.honor_rates.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.employee_references.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => HonorRateResource::getUrl('index')),
            EditAction::make()
                ->label(__('academic.employee_references.actions.edit')),
            DeleteAction::make(),
        ];
    }
}
