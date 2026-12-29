<?php

namespace App\Filament\Academic\Resources\GraduationPeriods\Pages;

use App\Filament\Academic\Resources\GraduationPeriods\GraduationPeriodResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Wisuda > Periode Wisuda (slug: list-wisuda).
 */
class ListGraduationPeriods extends ListRecords
{
    protected static string $resource = GraduationPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('graduation_period.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('graduation_period.subheading');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('graduation_period.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => GraduationPeriodResource::canCreate())
                ->url(static fn (): string => GraduationPeriodResource::getUrl('create', panel: 'academic')),
        ];
    }
}
