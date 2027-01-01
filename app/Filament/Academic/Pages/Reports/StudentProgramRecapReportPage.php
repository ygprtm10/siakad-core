<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Upgraded report filter page for SIM Akademik Laporan > Administrasi > Rekap Mahasiswa
 * (slug: repp-rekapmhsprodi, sort: 11 -> /academic/rep-rekapmhsprodi).
 *
 * @property-read Schema $form
 */
class StudentProgramRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapmhsprodi';

    protected static ?int $navigationSort = 11;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_recap_by_program.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_recap_by_program.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();
        $entryYearOptions = $service->getCohortYearOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key') ?? request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryEntryYear = request()->query('entry_year');
        $entryYear = is_string($queryEntryYear) && $queryEntryYear !== '' && array_key_exists($queryEntryYear, $entryYearOptions)
            ? $queryEntryYear
            : null;

        $this->form->fill([
            'unit_key' => $unitKey,
            'academic_period_id' => $periodId,
            'entry_year' => $entryYear,
            'admission_wave' => null,
            'admission_path' => null,
            'study_system' => null,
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
                    ->label(__('academic_reports.student_recap_by_program.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),
                Select::make('academic_period_id')
                    ->label(__('academic_reports.student_recap_by_program.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),
                Select::make('entry_year')
                    ->label(__('academic_reports.student_recap_by_program.fields.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->placeholder(__('academic_reports.student_recap_by_program.placeholders.entry_year'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('admission_wave')
                    ->label(__('academic_reports.student_recap_by_program.fields.admission_wave'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionWaveOptions())
                    ->placeholder(__('academic_reports.student_recap_by_program.placeholders.admission_wave'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('admission_path')
                    ->label(__('academic_reports.student_recap_by_program.fields.admission_path'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionTrackOptions())
                    ->placeholder(__('academic_reports.student_recap_by_program.placeholders.admission_path'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('study_system')
                    ->label(__('academic_reports.student_recap_by_program.fields.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic_reports.student_recap_by_program.placeholders.study_system'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('format')
                    ->label(__('academic_reports.student_recap_by_program.fields.format'))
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
            'admission_wave' => $state['admission_wave'] ?? null,
            'admission_path' => $state['admission_path'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.student-recap-by-program', $params);
    }
}
