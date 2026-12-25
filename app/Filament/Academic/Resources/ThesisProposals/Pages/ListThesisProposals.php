<?php

namespace App\Filament\Academic\Resources\ThesisProposals\Pages;

use App\Filament\Academic\Pages\Reports\ThesisProposalListReportPage;
use App\Filament\Academic\Pages\Reports\ThesisProposalMinutesReportPage;
use App\Filament\Academic\Resources\ThesisProposals\ThesisProposalResource;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Proposal Tugas Akhir > Daftar Proposal
 * (slug: list-pengajuanta).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green + Tambah (-> CreateThesisProposal)
 * 2. Cyan Cetak dropdown forwarding active filters in a new tab to the 2 Laporan > Tingkat Akhir pages
 */
class ListThesisProposals extends ListRecords
{
    protected static string $resource = ThesisProposalResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.thesis_proposals.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.thesis_proposals.subheading');
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label(__('academic.thesis_proposals.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => ThesisProposalResource::canCreate())
                ->url(static fn (): string => ThesisProposalResource::getUrl('create', panel: 'academic')),

            ActionGroup::make([
                Action::make('printMinutes')
                    ->label(__('academic.thesis_proposals.actions.print_minutes'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => ThesisProposalMinutesReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),

                Action::make('printList')
                    ->label(__('academic.thesis_proposals.actions.print_list'))
                    ->icon(Heroicon::OutlinedTableCells)
                    ->url(fn (): string => ThesisProposalListReportPage::getUrl($this->activeFilterQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.thesis_proposals.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Extract active table filter values to forward cleanly to Laporan > Tingkat Akhir filter pages.
     *
     * @return array<string, string>
     */
    public function activeFilterQueryParams(): array
    {
        $filters = is_array($this->tableFilters) ? $this->tableFilters : [];

        return array_filter([
            'thesis_type' => is_string($filters['thesis_type']['value'] ?? null) ? trim($filters['thesis_type']['value']) : null,
            'status' => is_string($filters['status']['value'] ?? null) ? trim($filters['status']['value']) : null,
            'unit' => is_string($filters['unit']['value'] ?? null) ? trim($filters['unit']['value']) : null,
            'entry_year' => is_string($filters['entry_year']['value'] ?? null) ? trim($filters['entry_year']['value']) : null,
        ], static fn (mixed $value): bool => is_string($value) && $value !== '');
    }
}
