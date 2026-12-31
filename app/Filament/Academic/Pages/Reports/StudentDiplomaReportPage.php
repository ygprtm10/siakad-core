<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
use App\Services\Academic\YudisiumService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Ijazah Mahasiswa
 * (slug: repp-ijazah, upgraded in place to stream formal DomPDF diploma PDFs).
 *
 * @property-read Schema $form
 */
class StudentDiplomaReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-ijazah';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.diploma.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.diploma.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $yudisiumService = app(YudisiumService::class);

        $unitOptions = $service->getHierarchicalUnitOptions();
        $yudisiumOptions = $yudisiumService->getYudisiumPeriodOptions();

        $queryUnit = request()->query('unit') ?? request()->query('unit_key');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $queryPeriod = request()->query('yudisium_period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $yudisiumOptions)
            ? (int) $queryPeriod
            : null;

        $queryStudent = request()->query('student_id');
        $studentId = is_numeric($queryStudent) && (int) $queryStudent > 0 ? (int) $queryStudent : null;

        $this->form->fill([
            'student_id' => $studentId,
            'unit' => $unitKey,
            'yudisium_period_id' => $periodId,
            'entry_year' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('student_id')
                    ->label(__('academic_reports.diploma.fields.student'))
                    ->placeholder(__('academic_reports.diploma.placeholders.student'))
                    ->helperText(__('academic_reports.diploma.helpers.student_optional'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        filled($get('unit')) ? (string) $get('unit') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        filled($get('unit')) ? (string) $get('unit') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $student = Student::query()->withoutUnitScope()->find((int) $value);

                        return $student instanceof Student
                            ? app(AcademicReportService::class)->formatStudentOptionLabel($student)
                            : null;
                    })
                    ->nullable(),

                Select::make('unit')
                    ->label(__('academic_reports.diploma.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getHierarchicalUnitOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->required(),

                Select::make('yudisium_period_id')
                    ->label(__('academic_reports.diploma.fields.yudisium_period'))
                    ->placeholder(__('academic_reports.diploma.placeholders.yudisium_period'))
                    ->options(static fn (): array => app(YudisiumService::class)->getYudisiumPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('entry_year')
                    ->label(__('academic_reports.diploma.fields.entry_year'))
                    ->placeholder(__('academic_reports.diploma.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->nullable(),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'student_id' => $state['student_id'] ?? null,
            'unit_key' => $state['unit'] ?? null,
            'yudisium_period_id' => $state['yudisium_period_id'] ?? null,
            'entry_year' => $state['entry_year'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-diploma', $params);
    }
}
