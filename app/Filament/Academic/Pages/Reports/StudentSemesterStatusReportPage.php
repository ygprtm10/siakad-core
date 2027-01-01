<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\SemesterStatusService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Upgraded report filter page for Laporan > Administrasi > Status Semester Mahasiswa
 * (slug: repp-statussemester, sort: 3 -> /academic/rep-statussemester).
 *
 * @property-read Schema $form
 */
class StudentSemesterStatusReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-statussemester';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.student_semester_status.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.student_semester_status.title');
    }

    public function mount(): void
    {
        $reportService = app(AcademicReportService::class);
        $periodOptions = $reportService->getAcademicPeriodOptions();
        $unitOptions = $reportService->getHierarchicalUnitOptions();
        $entryYearOptions = $reportService->getCohortYearOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $reportService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $reportService->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && $queryEntryYear !== '' && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : null;

        $this->form->fill([
            'unit_key' => $unitKey,
            'academic_period_id' => $periodId,
            'entry_year' => $entryYear,
            'semester_status' => null,
            'krs_status' => null,
            'study_system' => null,
            'per_page' => '25',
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
                Select::make('unit_key')
                    ->label(__('academic_reports.student_semester_status.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('academic_period_id')
                    ->label(__('academic_reports.student_semester_status.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.student_semester_status.fields.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->placeholder(__('academic_reports.student_semester_status.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('semester_status')
                    ->label(__('academic_reports.student_semester_status.fields.semester_status'))
                    ->options(static fn (): array => SemesterStatusService::semesterStatusOptions())
                    ->placeholder(__('academic_reports.student_semester_status.placeholders.semester_status'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('krs_status')
                    ->label(__('academic_reports.student_semester_status.fields.krs_status'))
                    ->options(static fn (): array => AcademicReportService::studentSemesterKrsStatusOptions())
                    ->placeholder(__('academic_reports.student_semester_status.placeholders.krs_status'))
                    ->native(false)
                    ->nullable(),

                Select::make('study_system')
                    ->label(__('academic_reports.student_semester_status.fields.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic_reports.student_semester_status.placeholders.study_system'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('per_page')
                    ->label(__('academic_reports.student_semester_status.fields.per_page'))
                    ->options(static fn (): array => AcademicReportService::studentSemesterPerPageOptions())
                    ->default('25')
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.student_semester_status.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'unit_key' => $state['unit_key'] ?? null,
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'semester_status' => $state['semester_status'] ?? null,
            'krs_status' => $state['krs_status'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'per_page' => $state['per_page'] ?? '25',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.student-semester-status', $params);
    }
}
