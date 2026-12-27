<?php

namespace App\Filament\Academic\Resources\YudisiumPeriods\Pages;

use App\Filament\Academic\Resources\YudisiumPeriods\YudisiumPeriodResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Periode Yudisium
 * (slug: ms-periodewisuda).
 */
class ListYudisiumPeriods extends ListRecords
{
    protected static string $resource = YudisiumPeriodResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.periods.title');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('yudisium.periods.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumPeriodResource::canCreate()),
        ];
    }
}
