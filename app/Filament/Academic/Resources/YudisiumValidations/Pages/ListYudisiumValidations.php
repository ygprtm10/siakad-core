<?php

namespace App\Filament\Academic\Resources\YudisiumValidations\Pages;

use App\Filament\Academic\Resources\YudisiumEligibilities\YudisiumEligibilityResource;
use App\Filament\Academic\Resources\YudisiumValidations\YudisiumValidationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Validasi Pengajuan Yudisium
 * (slug: list-validasiyudisium).
 */
class ListYudisiumValidations extends ListRecords
{
    protected static string $resource = YudisiumValidationResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.validation.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.validation.subheading');
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('addApplication')
                ->label(__('yudisium.validation.actions.add_application'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => YudisiumEligibilityResource::canViewAny())
                ->url(static fn (): string => YudisiumEligibilityResource::getUrl('index', panel: 'academic')),
        ];
    }
}
