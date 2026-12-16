<?php

namespace App\Filament\Academic\Resources\UniversityEducationLevels\Pages;

use App\Filament\Academic\Resources\UniversityEducationLevels\UniversityEducationLevelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;

/**
 * Modal management page for university education levels (Tingkat Pendidikan Universitas)
 * with native Filament 5 RPL 70% regulatory callout banner.
 */
class ManageUniversityEducationLevels extends ManageRecords
{
    protected static string $resource = UniversityEducationLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.higher_education.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('academic.higher_education.education_levels.info_callout_heading'))
                ->info()
                ->description(__('academic.higher_education.education_levels.info_callout_description'))
                ->columnSpanFull(),
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
