<?php

namespace App\Filament\Academic\Resources\KmClasses\Pages;

use App\Filament\Academic\Resources\KmClasses\KmClassResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kampus Berdampak > Kelas Kuliah (list-kelaskm).
 */
class ListKmClasses extends ListRecords
{
    protected static string $resource = KmClassResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('kampus_berdampak.classes.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('kampus_berdampak.classes.list_subheading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('kampus_berdampak.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => KmClassResource::canCreate()),
        ];
    }
}
