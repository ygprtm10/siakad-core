<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicClassReportService;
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
 * Report filter page for Laporan > Nilai > Nilai Mahasiswa (repp-nilaimhs).
 *
 * @property-read Schema $form
 */
class StudentGradesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-nilaimhs';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.student_grades.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.student_grades.title');
    }

    public function mount(): void
    {
        $classService = app(LectureClassService::class);
        $periodOptions = $classService->getAcademicPeriodOptions();
        $unitOptions = $classService->getProdiFilterOptions();
        $systemOptions = $classService->getLectureSystemOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $classService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $classService->resolveDefaultProdiFilterKey();

        $querySystem = request()->query('lecture_system_id');
        $systemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : $classService->resolveDefaultLectureSystemId();

        $this->form->fill([
            'period_id' => $periodId,
            'unit' => $unitKey,
            'lecture_system_id' => $systemId,
            'lecture_class_id' => null,
            'lecturer_id' => null,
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
                    ->label(__('academic.reports.student_grades.fields.unit'))
                    ->options(static fn (): array => app(LectureClassService::class)->getProdiFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->live(),
                Select::make('lecture_system_id')
                    ->label(__('academic.class_data.lecture_classes.filters.lecture_system'))
                    ->options(static fn (): array => app(LectureClassService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic.class_data.lecture_classes.placeholders.all_lecture_systems'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),
                Select::make('lecture_class_id')
                    ->label(__('academic.reports.student_grades.fields.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLectureClassSelectOptions(
                        is_numeric($get('period_id')) ? (int) $get('period_id') : null,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        null,
                        is_numeric($get('lecture_system_id')) ? (int) $get('lecture_system_id') : null,
                    ))
                    ->placeholder(__('academic.reports.common.placeholders.search_class'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),
                Select::make('lecturer_id')
                    ->label(__('academic.reports.student_grades.fields.lecturer'))
                    ->options(static fn (): array => app(LectureClassService::class)->getEmployeeOptions())
                    ->placeholder(__('academic.reports.common.placeholders.search_lecturer'))
                    ->searchable()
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
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'lecture_system_id' => $state['lecture_system_id'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.student-grades', $params);
    }
}
