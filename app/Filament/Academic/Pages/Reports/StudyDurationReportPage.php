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
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Masa Studi
 * (slug: repp-masastudi, heading: Masa Studi).
 *
 * @property-read Schema $form
 */
class StudyDurationReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-masastudi';

    protected static ?int $navigationSort = 16;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.study_duration.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.study_duration.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'entry_year' => null,
            'student_status' => null,
            'semester_status' => null,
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
                Select::make('period_id')
                    ->label(__('academic_reports.study_duration.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('academic_reports.study_duration.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.study_duration.fields.entry_year'))
                    ->placeholder(__('academic_reports.study_duration.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_status')
                    ->label(__('academic_reports.study_duration.fields.student_status'))
                    ->placeholder(__('academic_reports.study_duration.placeholders.student_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudentStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('semester_status')
                    ->label(__('academic_reports.study_duration.fields.semester_status'))
                    ->placeholder(__('academic_reports.study_duration.placeholders.semester_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getSemesterStatusOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.study_duration.fields.format'))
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
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
            'student_status' => $state['student_status'] ?? null,
            'semester_status' => $state['semester_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.study-duration', $params);
    }
}
