<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicAdvisorService;
use App\Services\Academic\AcademicClassReportService;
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
 * Report filter page for SIM Akademik Laporan > Dosen > Dosen Pembimbing
 * (slug: repp-dpa, heading: Mahasiswa Bimbingan -> /academic/rep-dpa).
 *
 * Uses the locked $navigationParentItem ('academic.laporan.dosen') nested sidebar pattern.
 *
 * @property-read Schema $form
 */
class AdvisorStudentsReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-dpa';

    protected static ?int $navigationSort = 9;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.reports.advisor_students.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.reports.advisor_students.title');
    }

    public function mount(): void
    {
        $semesterService = app(SemesterStatusService::class);
        $periodOptions = $semesterService->getAcademicPeriodOptions();
        $unitOptions = $semesterService->getUnitFilterOptions();

        $queryPeriod = request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $semesterService->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $semesterService->resolveDefaultUnitKey();

        $this->form->fill([
            'guidance_type' => 'academic',
            'period_id' => $periodId,
            'unit' => $unitKey,
            'employee_id' => null,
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
                Select::make('guidance_type')
                    ->label(__('academic.reports.advisor_students.fields.guidance_type'))
                    ->options(static fn (): array => AcademicReportService::supervisorGuidanceTypeOptions())
                    ->default('academic')
                    ->native(false)
                    ->required(),

                Select::make('period_id')
                    ->label(__('academic.reports.advisor_students.fields.period'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('unit')
                    ->label(__('academic.reports.advisor_students.fields.unit'))
                    ->options(static fn (): array => app(SemesterStatusService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('employee_id')
                    ->label(__('academic.reports.advisor_students.fields.lecturer'))
                    ->options(static fn (): array => app(AcademicAdvisorService::class)->getActiveLecturerOptions())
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
            'guidance_type' => $state['guidance_type'] ?? 'academic',
            'academic_period_id' => $state['period_id'] ?? null,
            'period_id' => $state['period_id'] ?? null,
            'unit' => $state['unit'] ?? null,
            'unit_key' => $state['unit'] ?? null,
            'employee_id' => $state['employee_id'] ?? null,
            'lecturer_id' => $state['employee_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        return route('academic.reports.advisor-students', $params);
    }
}
