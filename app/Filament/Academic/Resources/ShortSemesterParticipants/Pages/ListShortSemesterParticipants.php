<?php

namespace App\Filament\Academic\Resources\ShortSemesterParticipants\Pages;

use App\Filament\Academic\Resources\ShortSemesterParticipants\ShortSemesterParticipantResource;
use App\Models\Academic\ShortSemesterPeriod;
use App\Services\Academic\ShortSemesterParticipantService;
use App\Services\Academic\ShortSemesterPeriodService;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Schema as DbSchema;

/**
 * List page for SIM Akademik Perkuliahan > Semester Pendek > Generate Peserta Kelas Semester Pendek
 * (slug: list-pesertapendek).
 *
 * Renders the 5 live KPI summary cards above the native Filament 5 Table, recomputed
 * dynamically from the active top filters, and exposes active-period guard helpers.
 */
class ListShortSemesterParticipants extends ListRecords
{
    protected static string $resource = ShortSemesterParticipantResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('short_semester.participants.list_title');
    }

    /**
     * Compose page content with 5 live KPI cards directly above the native Filament 5 Table.
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
                SchemaView::make('filament.academic.components.short-semester-participant-kpi-cards')
                    ->viewData(fn (): array => [
                        'stats' => $this->getKpiStats(),
                    ]),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
            ]);
    }

    /**
     * Resolve currently selected ShortSemesterPeriod ID from table filters, falling back to default.
     */
    public function resolveSelectedPeriodId(): ?int
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];
        $val = $filters['short_semester_period_id']['value'] ?? null;

        if (is_numeric($val) && (int) $val > 0) {
            return (int) $val;
        }

        return app(ShortSemesterPeriodService::class)->resolveDefaultPeriodId();
    }

    /**
     * Check whether the currently selected ShortSemesterPeriod is active (used for toolbar BulkAction guard).
     */
    public function isSelectedPeriodActive(): bool
    {
        if (! DbSchema::hasTable('short_semester_periods')) {
            return false;
        }

        $periodId = $this->resolveSelectedPeriodId();

        if ($periodId === null) {
            return false;
        }

        return (bool) ShortSemesterPeriod::query()
            ->whereKey($periodId)
            ->value('is_active');
    }

    /**
     * Computed property returning the active ShortSemesterPeriod label for disabled tooltips.
     */
    public function getActivePeriodLabelProperty(): string
    {
        return app(ShortSemesterParticipantService::class)->resolveActivePeriodLabel();
    }

    /**
     * Extract active table filters into a clean array for live KPI calculation.
     *
     * @return array<string, mixed>
     */
    public function activeFilterValues(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];

        return [
            'short_semester_period_id' => $this->resolveSelectedPeriodId(),
            'unit_key' => is_string($filters['unit_key']['value'] ?? null)
                ? trim($filters['unit_key']['value'])
                : null,
            'entry_period_id' => is_numeric($filters['entry_period_id']['value'] ?? null)
                ? (int) $filters['entry_period_id']['value']
                : null,
            'krs_status' => is_string($filters['krs_status']['value'] ?? null)
                ? trim($filters['krs_status']['value'])
                : null,
            'payment_status' => is_string($filters['payment_status']['value'] ?? null)
                ? trim($filters['payment_status']['value'])
                : null,
        ];
    }

    /**
     * Recompute the 5 live KPI card counts dynamically from active table filters.
     *
     * @return array{
     *     period_name: string,
     *     total_registered: int,
     *     not_filled_krs: int,
     *     krs_submitted_followup: int,
     *     needs_krs_validation: int,
     *     active_students: int
     * }
     */
    public function getKpiStats(): array
    {
        return app(ShortSemesterParticipantService::class)->buildKpiStats($this->activeFilterValues());
    }
}
