<?php

namespace App\Filament\Academic\Resources\YudisiumDecrees\Pages;

use App\Filament\Academic\Resources\YudisiumDecrees\YudisiumDecreeResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Penetapan Yudisium
 * (slug: list-penetapanyudisium).
 */
class ListYudisiumDecrees extends ListRecords
{
    protected static string $resource = YudisiumDecreeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.decree.list_title');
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
                ->label(__('yudisium.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumDecreeResource::canCreate())
                ->url(static fn (): string => YudisiumDecreeResource::getUrl('create', panel: 'academic')),
        ];
    }
}
