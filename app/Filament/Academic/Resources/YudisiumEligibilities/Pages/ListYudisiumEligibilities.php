<?php

namespace App\Filament\Academic\Resources\YudisiumEligibilities\Pages;

use App\Filament\Academic\Resources\YudisiumEligibilities\YudisiumEligibilityResource;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

/**
 * List page for SIM Akademik Perkuliahan > Data Yudisium > Eligible / Pengajuan Yudisium
 * (slug: list-eligibleyudisium).
 *
 * Registers ALL header actions unconditionally:
 * 1. Cyan Tampilkan Rekapitulasi -> native Filament 5 modal with neutral fi-ta-* table
 * 2. Primary Cetak -> opens /academic/rep-eligibleyudisium in a new tab forwarding active filters
 */
class ListYudisiumEligibilities extends ListRecords
{
    protected static string $resource = YudisiumEligibilityResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.eligibility.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('yudisium.eligibility.subheading');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('showRecap')
                ->label(__('yudisium.eligibility.actions.show_recap'))
                ->icon(Heroicon::OutlinedEye)
                ->color('info')
                ->modalHeading(__('yudisium.eligibility.recap_modal.heading'))
                ->modalWidth('2xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel(__('yudisium.actions.close'))
                ->modalContent(fn (): View => view(
                    'filament.academic.components.yudisium-eligibility-recap-modal',
                    [
                        'recap' => app(YudisiumService::class)->buildEligibilityRecapitulation(
                            $this->activeFilterQueryParams(),
                        ),
                    ],
                )),

            Action::make('printEligible')
                ->label(__('yudisium.eligibility.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->url(fn (): string => route('academic.yudisium.eligible.print', $this->activeFilterQueryParams()))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * Extract active table filter and search values for forwarding to recap modal & A4 print route.
     *
     * @return array<string, string>
     */
    public function activeFilterQueryParams(): array
    {
        $filters = is_array($this->tableFilters) ? $this->tableFilters : [];

        return array_filter([
            'academic_period_id' => filled($filters['academic_period_id']['value'] ?? null)
                ? trim((string) $filters['academic_period_id']['value'])
                : null,
            'unit' => is_string($filters['unit']['value'] ?? null) ? trim($filters['unit']['value']) : null,
            'entry_period' => is_string($filters['entry_period']['value'] ?? null) ? trim($filters['entry_period']['value']) : null,
            'eligibility_status' => is_string($filters['eligibility_status']['value'] ?? null) ? trim($filters['eligibility_status']['value']) : null,
            'participant_status' => is_string($filters['participant_status']['value'] ?? null) ? trim($filters['participant_status']['value']) : null,
            'search' => is_string($this->tableSearch ?? null) && trim($this->tableSearch) !== ''
                ? trim($this->tableSearch)
                : null,
        ], static fn (mixed $value): bool => is_string($value) && $value !== '');
    }
}
