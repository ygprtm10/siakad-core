<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\SpecialNeeds\Pages;

use App\Filament\Academic\Clusters\StudentReference\Resources\SpecialNeeds\SpecialNeedResource;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;

/**
 * Strictly read-only listing page for PDDikti / Neo Feeder special needs (Kebutuhan Khusus)
 * with a native Filament 5 informational callout banner above the table.
 */
class ManageSpecialNeeds extends ManageRecords
{
    protected static string $resource = SpecialNeedResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(__('academic.student_references.special_needs.info_callout_heading'))
                ->info()
                ->description(__('academic.student_references.special_needs.info_callout_description'))
                ->columnSpanFull(),
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
