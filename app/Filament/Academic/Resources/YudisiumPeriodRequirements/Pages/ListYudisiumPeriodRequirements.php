<?php

namespace App\Filament\Academic\Resources\YudisiumPeriodRequirements\Pages;

use App\Filament\Academic\Resources\YudisiumPeriodRequirements\YudisiumPeriodRequirementResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Syarat Yudisium Per Prodi
 * (slug: list-syaratperiodeyudisium).
 */
class ListYudisiumPeriodRequirements extends ListRecords
{
    protected static string $resource = YudisiumPeriodRequirementResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.period_requirements.title');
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
                ->label(__('yudisium.period_requirements.actions.add_setting'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumPeriodRequirementResource::canCreate()),
        ];
    }
}
