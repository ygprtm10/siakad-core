<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Primary Period Data (Data Periode) sub-navigation page displaying the 2-column summary
 * and 3 native Filament Tabs (Pelengkap, Pengaturan, Keterangan).
 */
class EditRegistrationPeriod extends EditRecord
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.period_data');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.period_data'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
