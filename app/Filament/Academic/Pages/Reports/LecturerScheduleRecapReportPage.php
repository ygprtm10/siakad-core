<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Employee;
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
 * Report filter page for SIM Akademik Laporan > Dosen > Rekap Jadwal Mengajar Dosen
 * (slug: repp-rekapmengajar, sort: 6, heading: Rekap Jadwal Mengajar Dosen -> /academic/rep-rekapmengajar).
 *
 * @property-read Schema $form
 */
class LecturerScheduleRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapmengajar';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.dosen';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.lecturer_schedule_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.lecturer_schedule_recap.title');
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
            : $service->resolveDefaultStudyProgramId();

        $this->form->fill([
            'academic_period_id' => $periodId,
            'study_program_id' => $programId,
            'curriculum_year' => null,
            'study_system' => null,
            'lecture_class_id' => null,
            'lecturer_id' => null,
            'show_total_sks' => false,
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
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->required(),

                Select::make('study_program_id')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.study_program'))
                    ->placeholder(__('academic_reports.lecturer_schedule_recap.placeholders.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->required(),

                Select::make('curriculum_year')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.curriculum'))
                    ->placeholder(__('academic_reports.lecturer_schedule_recap.placeholders.curriculum'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getCurriculumYearOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('study_system')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.study_system'))
                    ->placeholder(__('academic_reports.lecturer_schedule_recap.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->nullable(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.lecture_class'))
                    ->placeholder(__('academic_reports.lecturer_schedule_recap.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null,
                        is_numeric($get('study_system')) ? (int) $get('study_system') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.lecturer'))
                    ->placeholder(__('academic_reports.lecturer_schedule_recap.placeholders.lecturer'))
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

                Checkbox::make('show_total_sks')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.show_total_sks'))
                    ->default(false),

                Select::make('format')
                    ->label(__('academic_reports.lecturer_schedule_recap.fields.format'))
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
            'curriculum_year' => $state['curriculum_year'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'show_total_sks' => ! empty($state['show_total_sks']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.lecturer-schedule-recap', $params);
    }
}
