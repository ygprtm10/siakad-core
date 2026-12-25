<?php

namespace App\Filament\Academic\Resources\AcademicPeriods\Pages;

use App\Filament\Academic\Resources\AcademicPeriods\AcademicPeriodResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Setting > Periode Akademik.
 */
class CreateAcademicPeriod extends CreateRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.academic_periods.titles.create');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.academic_periods.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => AcademicPeriodResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.academic_periods.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Ensure newly created periods start inactive until explicitly activated via Set Aktif.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_active'] = false;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return AcademicPeriodResource::getUrl('view', ['record' => $this->record]);
    }
}
