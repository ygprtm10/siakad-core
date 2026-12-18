<?php

namespace App\Filament\Academic\Resources\Employees\Pages;

use App\Filament\Academic\Resources\Employees\EmployeeResource;
use App\Models\Reference\RefEmployeeActiveStatus;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Daftar Pegawai list page with native Filament 5 filters, bulk actions,
 * and a dynamic status code legend footer loaded from ref_employee_active_statuses.
 */
class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.employees.titles.list');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.employees.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $statusLegend = RefEmployeeActiveStatus::query()
            ->orderBy('code')
            ->get(['code', 'name'])
            ->map(static fn (RefEmployeeActiveStatus $status): array => [
                'code' => (string) $status->code,
                'name' => (string) $status->name,
            ])
            ->all();

        return $schema->components([
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            SchemaView::make('filament.academic.components.employee-status-legend')
                ->viewData([
                    'heading' => __('academic.employees.legend_heading'),
                    'statuses' => $statusLegend,
                ])
                ->columnSpanFull(),
        ]);
    }
}
