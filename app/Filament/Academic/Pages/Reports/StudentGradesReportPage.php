<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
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
 * Report filter page for SIM Akademik Laporan > Nilai > Nilai Mahasiswa
 * (slug: repp-nilaimhs, sort: 6, heading: Laporan Nilai Mahasiswa -> /academic/rep-nilaimhs).
 *
 * @property-read Schema $form
 */
class StudentGradesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-nilaimhs';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_grade_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_grade_list.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $unitOptions = $service->getHierarchicalUnitOptions();
        $systemOptions = $service->getLectureSystemOptions();

        $queryPeriod = request()->query('academic_period_id', request()->query('period_id'));
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit_key', request()->query('unit'));
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $querySystem = request()->query('study_system', request()->query('lecture_system_id'));
        $systemId = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : null;

        $this->form->fill([
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'study_system' => $systemId,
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
                Select::make('academic_period_id')
                    ->label(__('academic_reports.student_grade_list.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('unit_key')
                    ->label(__('academic_reports.student_grade_list.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('study_system')
                    ->label(__('academic_reports.student_grade_list.fields.study_system'))
                    ->placeholder(__('academic_reports.student_grade_list.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.student_grade_list.fields.lecture_class'))
                    ->placeholder(__('academic_reports.student_grade_list.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        filled($get('unit_key')) ? (string) $get('unit_key') : null,
                        is_numeric($get('study_system')) ? (int) $get('study_system') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.student_grade_list.fields.lecturer'))
                    ->placeholder(__('academic_reports.student_grade_list.placeholders.lecturer'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLecturerOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.student_grade_list.fields.format'))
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
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-grade-list', $params);
    }
}
