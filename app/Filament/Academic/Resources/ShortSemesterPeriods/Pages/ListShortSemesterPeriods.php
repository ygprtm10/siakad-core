<?php

namespace App\Filament\Academic\Resources\ShortSemesterPeriods\Pages;

use App\Filament\Academic\Resources\ShortSemesterPeriods\ShortSemesterPeriodResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Semester Pendek > Periode Semester Pendek
 * (slug: list-semesterpendek).
 */
class ListShortSemesterPeriods extends ListRecords
{
    protected static string $resource = ShortSemesterPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.periods.list_title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('short_semester.periods.list_subheading');
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, \Filament\Actions\Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('short_semester.periods.actions.add_period'))
                ->color('success')
                ->icon(Heroicon::OutlinedPlus)
                ->visible(static fn (): bool => ShortSemesterPeriodResource::canCreate())
                ->url(static fn (): string => ShortSemesterPeriodResource::getUrl('create', panel: 'academic')),
        ];
    }
}
