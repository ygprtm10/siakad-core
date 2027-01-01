<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\ThesisProposal;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Berita Acara Proposal TA (slug: repp-beritaacaraajuta).
 *
 * @property-read Schema $form
 */
class ThesisProposalMinutesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-beritaacaraajuta';

    protected static ?int $navigationSort = 12;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.thesis_proposal_minutes.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.thesis_proposal_minutes.title');
    }

    public function mount(): void
    {
        $service = app(ThesisProposalService::class);
        $unitOptions = $service->getUnitFilterOptions();
        $entryYearOptions = $service->getEntryYearOptions();
        $typeOptions = ThesisProposalService::thesisTypeOptions();
        $statusOptions = ThesisProposalService::proposalStatusOptions();

        $queryType = request()->query('thesis_type');
        $thesisType = is_string($queryType) && array_key_exists($queryType, $typeOptions)
            ? $queryType
            : ThesisProposal::TYPE_SKRIPSI;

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
            'thesis_type' => $thesisType,
            'unit' => $unitKey,
            'entry_year' => $entryYear,
            'status' => $status,
            'exam_date' => null,
            'student_query' => null,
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
                Select::make('thesis_type')
                    ->label(__('academic.reports_final_level.thesis_proposal_minutes.fields.thesis_type'))
                    ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                    ->default(ThesisProposal::TYPE_SKRIPSI)
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('academic.reports_final_level.thesis_proposal_minutes.fields.unit'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false),

                Select::make('entry_year')
                    ->label(__('academic.reports_final_level.thesis_proposal_minutes.fields.entry_year'))
                    ->placeholder(__('academic.reports_final_level.thesis_proposal_minutes.placeholders.all_entry_years'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('status')
                    ->label(__('academic.reports_final_level.thesis_proposal_minutes.fields.status'))
                    ->placeholder(__('academic.reports_final_level.thesis_proposal_minutes.placeholders.select_status'))
                    ->options(static fn (): array => ThesisProposalService::proposalStatusOptions())
                    ->native(false)
                    ->nullable(),

                DatePicker::make('exam_date')
                    ->label(__('academic.reports_final_level.thesis_proposal_minutes.fields.exam_date'))
                    ->displayFormat('d-m-Y')
                    ->native(false)
                    ->nullable(),

                TextInput::make('student_query')
                    ->label(__('academic.reports_final_level.thesis_proposal_minutes.fields.student'))
                    ->placeholder(__('academic.reports_final_level.thesis_proposal_minutes.placeholders.search_student'))
                    ->maxLength(150)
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
            'thesis_type' => $state['thesis_type'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'status' => $state['status'] ?? null,
            'exam_date' => $state['exam_date'] ?? null,
            'student_query' => is_string($state['student_query'] ?? null) ? trim($state['student_query']) : null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.proposal-defense-minutes', $params);
    }
}
