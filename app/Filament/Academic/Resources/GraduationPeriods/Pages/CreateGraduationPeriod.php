<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Create page for SIM Akademik Perkuliahan > Data Wisuda > Periode Wisuda (list-wisuda/tambah).
 */
class CreateGraduationPeriod extends CreateRecord
{
    protected static string $resource = GraduationPeriodResource::class;

    protected static bool $canCreateAnother = false;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.create_title');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('graduation_period.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => GraduationPeriodResource::getUrl('index', panel: 'academic')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return GraduationPeriodResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return __('graduation_period.notifications.created');
    }
}
