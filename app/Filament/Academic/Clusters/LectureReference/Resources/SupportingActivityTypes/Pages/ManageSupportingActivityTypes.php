<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\SupportingActivityTypes\Pages;

use App\Filament\Academic\Clusters\LectureReference\Resources\SupportingActivityTypes\SupportingActivityTypeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;

/**
 * Modal management page for supporting activity types (Jenis Kegiatan Pendukung)
 * displaying the native Filament 5 system prefix-A information banner above the table.
 */
class ManageSupportingActivityTypes extends ManageRecords
{
    protected static string $resource = SupportingActivityTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.lecture_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('academic.lecture_references.supporting_activity_types.info_callout_heading'))
                ->info()
                ->description(__('academic.lecture_references.supporting_activity_types.info_callout_description'))
                ->columnSpanFull(),
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
