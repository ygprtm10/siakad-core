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
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Presentase Kehadiran Mahasiswa
 * (slug: repp-prosentaseabs, heading: Persentase Presensi Mhs.).
 *
 * @property-read Schema $form
 */
class AttendancePercentageReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-prosentaseabs';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.attendance_percentage.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.attendance_percentage.title');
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
            'lecture_class_id' => null,
            'spread_study_program_id' => null,
            'min_absent' => null,
            'max_absent' => null,
            'show_contact' => false,
            'format' => 'html',
            'use_kop' => true,
            'repeat_kop' => true,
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
                    ->label(__('academic_reports.attendance_percentage.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    }),

                Select::make('study_program_id')
                    ->label(__('academic_reports.attendance_percentage.fields.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->required(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.attendance_percentage.fields.lecture_class'))
                    ->placeholder(__('academic_reports.attendance_percentage.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null,
                        null,
                        is_numeric($get('spread_study_program_id')) ? (int) $get('spread_study_program_id') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('spread_study_program_id')
                    ->label(__('academic_reports.attendance_percentage.fields.spread_study_program'))
                    ->placeholder(__('academic_reports.attendance_percentage.placeholders.spread_study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                    })
                    ->nullable(),

                Select::make('min_absent')
                    ->label(__('academic_reports.attendance_percentage.fields.min_absent'))
                    ->placeholder(__('academic_reports.attendance_percentage.placeholders.min_absent'))
                    ->options(static fn (): array => AcademicReportService::meetingNumberOptions())
                    ->native(false)
                    ->nullable(),

                Select::make('max_absent')
                    ->label(__('academic_reports.attendance_percentage.fields.max_absent'))
                    ->placeholder(__('academic_reports.attendance_percentage.placeholders.max_absent'))
                    ->options(static fn (): array => AcademicReportService::meetingNumberOptions())
                    ->native(false)
                    ->nullable(),

                Checkbox::make('show_contact')
                    ->label(__('academic_reports.attendance_percentage.fields.show_contact'))
                    ->default(false),

                Select::make('format')
                    ->label(__('academic_reports.attendance_percentage.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(true),

                Checkbox::make('repeat_kop')
                    ->label(__('academic_reports.attendance_percentage.fields.repeat_kop'))
                    ->default(true),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'academic_period_id' => $state['academic_period_id'] ?? null,
            'study_program_id' => $state['study_program_id'] ?? null,
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'spread_study_program_id' => $state['spread_study_program_id'] ?? null,
            'min_absent' => $state['min_absent'] ?? null,
            'max_absent' => $state['max_absent'] ?? null,
            'show_contact' => ! empty($state['show_contact']) ? '1' : '0',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
            'repeat_kop' => ! empty($state['repeat_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.attendance-percentage', $params);
    }
}
