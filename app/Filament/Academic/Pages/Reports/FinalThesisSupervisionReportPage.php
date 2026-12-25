<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\FinalThesisService;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik
 * Laporan > Tingkat Akhir > Bimbingan TA (slug: repp-bimbinganta).
 *
 * @property-read Schema $form
 */
class FinalThesisSupervisionReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-bimbinganta';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.tingkat_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports_final_level.final_thesis_supervisions.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports_final_level.final_thesis_supervisions.title');
    }

    public function mount(): void
    {
        $service = app(FinalThesisService::class);
        $programOptions = $service->getStudyProgramOptions();
        $entryYearOptions = $service->getEntryYearOptions();

        $studyProgramId = null;
        $queryUnit = request()->query('unit');
        if (is_string($queryUnit) && str_starts_with($queryUnit, 'study_program:')) {
            $candidateId = (int) substr($queryUnit, strlen('study_program:'));
            if (array_key_exists($candidateId, $programOptions)) {
                $studyProgramId = $candidateId;
            }
        }

        $queryEntryPeriod = request()->query('entry_period');
        $entryYear = null;
        if (is_string($queryEntryPeriod) && preg_match('/^(\d{4})/', $queryEntryPeriod, $matches) === 1 && array_key_exists($matches[1], $entryYearOptions)) {
            $entryYear = $matches[1];
        }

        $this->form->fill([
            'study_program_id' => $studyProgramId,
            'entry_year' => $entryYear,
            'report_type' => 'proposal',
            'status' => null,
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
                Select::make('study_program_id')
                    ->label(__('academic.reports_final_level.final_thesis_supervisions.fields.study_program'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_supervisions.placeholders.select_program'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic.reports_final_level.final_thesis_supervisions.fields.entry_year'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_supervisions.placeholders.all_entry_years'))
                    ->options(static fn (): array => app(FinalThesisService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('report_type')
                    ->label(__('academic.reports_final_level.final_thesis_supervisions.fields.report_type'))
                    ->options(static fn (): array => FinalThesisService::supervisionReportTypeOptions())
                    ->default('proposal')
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('status')
                    ->label(__('academic.reports_final_level.final_thesis_supervisions.fields.status'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_supervisions.placeholders.all_statuses'))
                    ->options(static fn (Get $get): array => ($get('report_type') === 'thesis')
                        ? FinalThesisService::statusOptions()
                        : ThesisProposalService::proposalStatusOptions())
                    ->native(false)
                    ->nullable(),

                TextInput::make('student_query')
                    ->label(__('academic.reports_final_level.final_thesis_supervisions.fields.student'))
                    ->placeholder(__('academic.reports_final_level.final_thesis_supervisions.placeholders.search_student'))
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
            'study_program_id' => $state['study_program_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'report_type' => $state['report_type'] ?? 'proposal',
            'status' => $state['status'] ?? null,
            'student_query' => is_string($state['student_query'] ?? null) ? trim($state['student_query']) : null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.final-thesis-supervisions', $params);
    }
}
