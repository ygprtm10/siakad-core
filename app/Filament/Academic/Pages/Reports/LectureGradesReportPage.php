<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\LectureClassService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for Laporan > Nilai > Cetak Nilai Perkuliahan (repp-nilaikuliah).
 *
 * @property-read Schema $form
 */
class LectureGradesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-nilaikuliah';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecture_grades.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecture_grades.title');
    }

    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();
        $studentClassOptions = $classService->getStudentClassOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $classService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $classService->resolveDefaultProdiFilterKey();

        $queryStudentClass = request()->query('student_class_id');
        $studentClassId = is_numeric($queryStudentClass) && array_key_exists((int) $queryStudentClass, $studentClassOptions)
            ? (int) $queryStudentClass
            : null;

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecture_class_id' => null,
            'lecturer_id' => null,
            'student_class_id' => $studentClassId,
            'grade_status' => 'all',
            'pass_status' => 'all',
            'orientation' => 'portrait',
            'use_signature' => false,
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
                Select::make('lecture_class_id')
                    ->label(__('academic.reports.lecture_grades.fields.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLectureClassSelectOptions(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                    ))
                    ->placeholder(__('academic.reports.common.placeholders.search_class'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('lecturer_id')
                    ->label(__('academic.reports.grade_distribution.fields.lecturer'))
                    ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                    ->placeholder(__('academic.reports.grade_distribution.placeholders.lecturer'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('student_class_id')
                    ->label(__('academic.class_data.lecture_classes.filters.student_class'))
                    ->options(static fn (): array => app(LectureClassService::class)->getStudentClassOptions())
                    ->placeholder(__('academic.reports.lecture_grades.placeholders.student_class'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('grade_status')
                    ->label(__('academic.reports.lecture_grades.fields.grade_status'))
                    ->options(static fn (): array => AcademicClassReportService::gradeStatusOptions())
                    ->default('all')
                    ->native(false),
                Select::make('pass_status')
                    ->label(__('academic.reports.lecture_grades.fields.pass_status'))
                    ->options(static fn (): array => AcademicClassReportService::passStatusOptions())
                    ->default('all')
                    ->native(false),
                Select::make('orientation')
                    ->label(__('academic.reports.common.fields.orientation'))
                    ->options(static fn (): array => AcademicReportService::orientationOptions())
                    ->default('portrait')
                    ->native(false)
                    ->required(),
                Checkbox::make('use_signature')
                    ->label(__('academic.reports.lecture_grades.fields.use_signature'))
                    ->default(false),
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
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'student_class_id' => $state['student_class_id'] ?? null,
            'grade_status' => $state['grade_status'] ?? 'all',
            'pass_status' => $state['pass_status'] ?? 'all',
            'orientation' => $state['orientation'] ?? 'portrait',
            'use_signature' => ! empty($state['use_signature']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.lecture-grades', $params);
    }
}
