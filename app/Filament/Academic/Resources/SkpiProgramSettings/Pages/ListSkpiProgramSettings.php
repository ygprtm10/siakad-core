<?php

namespace App\Filament\Academic\Resources\SkpiProgramSettings\Pages;

use App\Filament\Academic\Resources\SkpiProgramSettings\SkpiProgramSettingResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kemahasiswaan > SKPI > Setting Informasi Prodi
 * (slug: list-settingskpiprodi).
 */
class ListSkpiProgramSettings extends ListRecords
{
    protected static string $resource = SkpiProgramSettingResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('skpi.program_settings.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('skpi.program_settings.list_subheading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('skpi.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => SkpiProgramSettingResource::canCreate()),
        ];
    }
}
