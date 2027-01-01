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
 * Report filter page for SIM Akademik Laporan > Nilai > Nilai MK per Periode
 * (slug: repp-nilaimk, sort: 8, heading: Nilai MK per Periode -> /academic/rep-nilaimk).
 *
 * @property-read Schema $form
 */
class CoursePeriodGradesReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-nilaimk';

    protected static ?int $navigationSort = 8;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.course_period_grades.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.course_period_grades.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getHierarchicalUnitOptions();

        $queryUnit = request()->query('unit_key', request()->query('unit'));
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'course_id' => is_numeric(request()->query('course_id')) ? (int) request()->query('course_id') : null,
            'academic_period_id' => is_numeric(request()->query('academic_period_id')) ? (int) request()->query('academic_period_id') : null,
            'unit_key' => $unitKey,
            'lecturer_id' => is_numeric(request()->query('lecturer_id')) ? (int) request()->query('lecturer_id') : null,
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
                Select::make('course_id')
                    ->label(__('academic_reports.course_period_grades.fields.course'))
                    ->placeholder(__('academic_reports.course_period_grades.placeholders.course'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCourseOptionsForPeriodGrades())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('academic_period_id')
                    ->label(__('academic_reports.course_period_grades.fields.academic_period'))
                    ->placeholder(__('academic_reports.course_period_grades.placeholders.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('unit_key')
                    ->label(__('academic_reports.course_period_grades.fields.unit_key'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.course_period_grades.fields.lecturer'))
                    ->placeholder(__('academic_reports.course_period_grades.placeholders.lecturer'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLecturerOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.course_period_grades.fields.format'))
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
            'course_id' => $state['course_id'] ?? null,
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'unit_key' => $state['unit_key'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.course-period-grades', $params);
    }
}
