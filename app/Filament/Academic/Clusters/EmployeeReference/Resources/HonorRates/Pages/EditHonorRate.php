<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\HonorRates\HonorRateResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Edit page for an honorarium rate schedule (Detail Tarif Honor).
 */
class EditHonorRate extends EditRecord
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
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            $this->getSaveFormAction()
                ->label(__('academic.employee_references.actions.save')),
            $this->getCancelFormAction(),
        ];
    }
}
