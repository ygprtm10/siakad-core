<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Nilai > Distribusi Nilai (repp-distribusinilai).
 *
 * @property-read Schema $form
 */
class GradeDistributionReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-distribusinilai';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.grade_distribution.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.grade_distribution.title');
    }

    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $classService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $classService->resolveDefaultProdiFilterKey();

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecturer_id' => null,
            'filled_status' => '',
            'lock_status' => '',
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
                    ->label(__('academic.class_data.lecture_classes.filters.academic_period'))
                    ->options(static fn (): array => app(LectureClassService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live(),
                Select::make('unit')
                    ->label(__('academic.monitoring.lectures.filters.work_unit'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->live(),
                Select::make('lecturer_id')
                    ->label(__('academic.reports.grade_distribution.fields.lecturer'))
                    ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                    ->placeholder(__('academic.reports.grade_distribution.placeholders.lecturer'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('filled_status')
                    ->label(__('academic.reports.grade_distribution.fields.filled_status'))
                    ->options(static fn (): array => AcademicReportService::gradeFilledStatusOptions())
                    ->default('')
                    ->native(false),
                Select::make('lock_status')
                    ->label(__('academic.reports.grade_distribution.fields.lock_status'))
                    ->options(static fn (): array => AcademicReportService::gradeLockStatusOptions())
                    ->default('')
                    ->native(false),
                Select::make('format')
                    ->label(__('academic.reports.common.fields.format'))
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
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'filled_status' => $state['filled_status'] ?? null,
            'lock_status' => $state['lock_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.grade-distribution', $params);
    }
}
