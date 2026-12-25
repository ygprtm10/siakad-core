<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Proposal Tugas Akhir (slug: repp-proposalskripsi).
 *
 * @property-read Schema $form
 */
class ThesisProposalListReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-proposalskripsi';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.thesis_proposal_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.thesis_proposal_list.title');
    }

    public function mount(): void
    {
        $service = app(ThesisProposalService::class);
        $unitOptions = $service->getUnitFilterOptions();
        $entryYearOptions = $service->getEntryYearOptions();
        $statusOptions = ThesisProposalService::proposalStatusOptions();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && $queryEntryYear !== '' && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : null;

        $queryStatus = request()->query('status');
        $status = is_string($queryStatus) && $queryStatus !== '' && array_key_exists($queryStatus, $statusOptions)
            ? $queryStatus
            : null;

        $this->form->fill([
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'status' => $status,
            'supervisor_status' => null,
            'format' => 'html',
            'use_kop' => true,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('unit')
                    ->label(__('academic.reports_final_level.thesis_proposal_list.fields.unit'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                Select::make('entry_year')
                    ->label(__('academic.reports_final_level.thesis_proposal_list.fields.entry_year'))
                    ->placeholder(__('academic.reports_final_level.thesis_proposal_list.placeholders.entry_year'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('status')
                    ->label(__('academic.reports_final_level.thesis_proposal_list.fields.status'))
                    ->placeholder(__('academic.reports_final_level.thesis_proposal_list.placeholders.status'))
                    ->options(static fn (): array => ThesisProposalService::proposalStatusOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('supervisor_status')
                    ->label(__('academic.reports_final_level.thesis_proposal_list.fields.supervisor_status'))
                    ->placeholder(__('academic.reports_final_level.thesis_proposal_list.placeholders.supervisor_status'))
                    ->options(static fn (): array => ThesisProposalService::supervisorFilterOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic.reports.common.fields.format'))
                    ->options(static fn (): array => AcademicClassReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic.reports.common.fields.use_kop'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'status' => $state['status'] ?? null,
            'supervisor_status' => $state['supervisor_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.thesis-proposal-list', $params);
    }
}
