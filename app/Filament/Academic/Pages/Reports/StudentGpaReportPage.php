<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Services\Academic\AcademicReportService;
use BackedEnum;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Report filter page for SIM Akademik Laporan > Nilai > IPK Mahasiswa
 * (slug: repp-ipk, sort: 1, heading: Laporan IPK -> /academic/rep-ipk).
 *
 * @property-read Schema $form
 */
class StudentGpaReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-ipk';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.reports.class-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.nilai';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_gpa.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_gpa.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $periodOptions = $service->getAcademicPeriodOptions();
        $programOptions = $service->getFlatStudyProgramOptions();

        $queryPeriod = request()->query('academic_period_id', request()->query('period_id'));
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
            'entry_period_id' => null,
            'admission_path' => null,
            'admission_wave' => null,
            'study_system' => null,
            'min_gpa' => null,
            'max_gpa' => null,
            'target' => 'student',
            'student_status' => null,
            'semester_status' => null,
            'gpa_type' => 'ipk_lulus',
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
                    ->label(__('academic_reports.student_gpa.fields.academic_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('study_program_id')
                    ->label(__('academic_reports.student_gpa.fields.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('entry_period_id')
                    ->label(__('academic_reports.student_gpa.fields.entry_period'))
                    ->placeholder(__('academic_reports.student_gpa.placeholders.entry_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('admission_path')
                    ->label(__('academic_reports.student_gpa.fields.admission_path'))
                    ->placeholder(__('academic_reports.student_gpa.placeholders.admission_path'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionTrackOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('admission_wave')
                    ->label(__('academic_reports.student_gpa.fields.admission_wave'))
                    ->placeholder(__('academic_reports.student_gpa.placeholders.admission_wave'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionWaveOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('study_system')
                    ->label(__('academic_reports.student_gpa.fields.study_system'))
                    ->placeholder(__('academic_reports.student_gpa.placeholders.study_system'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                TextInput::make('min_gpa')
                    ->label(__('academic_reports.student_gpa.fields.min_gpa'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(4)
                    ->step('0.01')
                    ->placeholder('0.00')
                    ->nullable(),

                TextInput::make('max_gpa')
                    ->label(__('academic_reports.student_gpa.fields.max_gpa'))
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(4)
                    ->step('0.01')
                    ->placeholder('4.00')
                    ->nullable(),

                Select::make('target')
                    ->label(__('academic_reports.student_gpa.fields.target'))
                    ->options(static fn (): array => AcademicReportService::gpaTargetOptions())
                    ->default('student')
                    ->native(false)
                    ->required(),

                Select::make('student_status')
                    ->label(__('academic_reports.student_gpa.fields.student_status'))
                    ->placeholder(__('academic_reports.student_gpa.placeholders.student_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudentStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('semester_status')
                    ->label(__('academic_reports.student_gpa.fields.semester_status'))
                    ->placeholder(__('academic_reports.student_gpa.placeholders.semester_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getSemesterStatusOptions())
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('gpa_type')
                    ->label(__('academic_reports.student_gpa.fields.gpa_type'))
                    ->options(static fn (): array => AcademicReportService::gpaDisplayTypeOptions())
                    ->default('ipk_lulus')
                    ->native(false)
                    ->required(),

                Select::make('format')
                    ->label(__('academic_reports.student_gpa.fields.format'))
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
            'entry_period_id' => $state['entry_period_id'] ?? null,
            'admission_path' => $state['admission_path'] ?? null,
            'admission_wave' => $state['admission_wave'] ?? null,
            'study_system' => $state['study_system'] ?? null,
            'min_gpa' => $state['min_gpa'] ?? null,
            'max_gpa' => $state['max_gpa'] ?? null,
            'target' => $state['target'] ?? 'student',
            'student_status' => $state['student_status'] ?? null,
            'semester_status' => $state['semester_status'] ?? null,
            'gpa_type' => $state['gpa_type'] ?? 'ipk_lulus',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.student-gpa', $params);
    }
}
