<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Employee;
use App\Models\Academic\StudyProgramCurriculumCourse;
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
 * Report filter page for SIM Akademik Laporan > Administrasi > Jadwal Mingguan Prodi
 * (slug: repp-jadwalmingguanprodi, sort: 10, heading: Jadwal Mingguan Prodi -> /academic/rep-jadwalmingguanprodi).
 *
 * @property-read Schema $form
 */
class WeeklyProgramScheduleReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-jadwalmingguanprodi';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.administrasi';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.weekly_program_schedule.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.weekly_program_schedule.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $programOptions = $service->getFlatStudyProgramOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryProgram = request()->query('study_program_id');
        $programId = is_numeric($queryProgram) && array_key_exists((int) $queryProgram, $programOptions)
            ? (int) $queryProgram
            : null;

        $this->form->fill([
            'academic_period_id' => $periodId,
            'study_program_id' => $programId,
            'lecturer_id' => null,
            'curriculum_year' => null,
            'semester' => null,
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
                    ->label(__('academic_reports.weekly_program_schedule.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('study_program_id')
                    ->label(__('academic_reports.weekly_program_schedule.fields.study_program'))
                    ->placeholder(__('academic_reports.weekly_program_schedule.placeholders.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.weekly_program_schedule.fields.lecturer'))
                    ->placeholder(__('academic_reports.weekly_program_schedule.placeholders.lecturer'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (): array => app(AcademicReportService::class)->searchLecturerOptions('', 50))
                    ->getSearchResultsUsing(static fn (string $search): array => app(AcademicReportService::class)->searchLecturerOptions($search, 50))
                    ->getOptionLabelUsing(static function (mixed $value): ?string {
                        if (! is_numeric($value)) {
                            return null;
                        }
                        $employee = Employee::query()->withoutUnitScope()->find((int) $value);

                        return $employee instanceof Employee
                            ? app(AcademicReportService::class)->formatLecturerOptionLabel($employee)
                            : null;
                    })
                    ->nullable(),

                Select::make('curriculum_year')
                    ->label(__('academic_reports.weekly_program_schedule.fields.curriculum_year'))
                    ->placeholder(__('academic_reports.weekly_program_schedule.placeholders.curriculum_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('semester')
                    ->label(__('academic_reports.weekly_program_schedule.fields.semester'))
                    ->placeholder(__('academic_reports.weekly_program_schedule.placeholders.semester'))
                    ->options(static fn (): array => StudyProgramCurriculumCourse::semesterSelectOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.weekly_program_schedule.fields.format'))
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
            'study_program_id' => $state['study_program_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'curriculum_year' => $state['curriculum_year'] ?? null,
            'semester' => $state['semester'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.weekly-program-schedule', $params);
    }
}
