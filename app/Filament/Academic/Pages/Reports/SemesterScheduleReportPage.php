<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Jadwal Kuliah Semester Ini
 * (slug: repp-jadwalkuliah, heading: Jadwal Perkuliahan Semester Ini (Mahasiswa)).
 *
 * @property-read Schema $form
 */
class SemesterScheduleReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-jadwalkuliah';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.semester_schedule.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.semester_schedule.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $programOptions = $service->getFlatStudyProgramOptions();
        $systemOptions = $service->getLectureSystemOptions();

        $queryPeriod = request()->query('academic_period_id') ?? request()->query('period_id');
        $periodId = is_numeric($queryPeriod) && array_key_exists((int) $queryPeriod, $periodOptions)
            ? (int) $queryPeriod
            : $service->resolveDefaultAcademicPeriodId();

        $queryProgram = request()->query('study_program_id');
        $programId = is_numeric($queryProgram) && array_key_exists((int) $queryProgram, $programOptions)
            ? (int) $queryProgram
            : $service->resolveDefaultStudyProgramId();

        $querySystem = request()->query('study_system');
        $studySystem = is_numeric($querySystem) && array_key_exists((int) $querySystem, $systemOptions)
            ? (int) $querySystem
            : $service->resolveDefaultRegulerSystemId();

        $this->form->fill([
            'academic_period_id' => $periodId,
            'study_program_id' => $programId,
            'entry_year' => null,
            'study_system' => $studySystem,
            'lecture_class_id' => null,
            'student_id' => null,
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
                    ->label(__('academic_reports.semester_schedule.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->required(),

                Select::make('study_program_id')
                    ->label(__('academic_reports.semester_schedule.fields.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                        $set('student_id', null);
                    })
                    ->required(),

                Select::make('entry_year')
                    ->label(__('academic_reports.semester_schedule.fields.entry_year'))
                    ->placeholder(__('academic_reports.semester_schedule.placeholders.entry_year'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCohortYearOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('student_id', null);
                    })
                    ->nullable(),

                Select::make('study_system')
                    ->label(__('academic_reports.semester_schedule.fields.study_system'))
                    ->placeholder(__('academic_reports.semester_schedule.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->nullable(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.semester_schedule.fields.lecture_class'))
                    ->placeholder(__('academic_reports.semester_schedule.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null,
                        is_numeric($get('study_system')) ? (int) $get('study_system') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_id')
                    ->label(__('academic_reports.semester_schedule.fields.student'))
                    ->placeholder(__('academic_reports.semester_schedule.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        is_numeric($get('study_program_id')) ? (string) $get('study_program_id') : null,
                        filled($get('entry_year')) ? (string) $get('entry_year') : null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        is_numeric($get('study_program_id')) ? (string) $get('study_program_id') : null,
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

                Select::make('format')
                    ->label(__('academic_reports.semester_schedule.fields.format'))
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
            'entry_year' => $state['entry_year'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.semester-schedule', $params);
    }
}
