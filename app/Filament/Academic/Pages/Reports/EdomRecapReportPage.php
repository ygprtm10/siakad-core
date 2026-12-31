<?php

namespace App\Filament\Academic\Pages\Reports;

use App\Filament\Academic\Pages\Reports\Concerns\InteractsWithClassReportPage;
use App\Models\Academic\Student;
use App\Services\Academic\AcademicClassReportService;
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
 * Report filter page for SIM Akademik Laporan > Perkuliahan > Rekap Edom Mahasiswa
 * (slug: repp-rekapedommhs, sort: 14, heading: Laporan Rekap Angket Mahasiswa).
 *
 * @property-read Schema $form
 */
class EdomRecapReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-rekapedommhs';

    protected static ?int $navigationSort = 14;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.perkuliahan';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.edom_recap.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.edom_recap.title');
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
            'lecturer_id' => null,
            'student_id' => null,
            'questionnaire_status' => 'all',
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
                    ->label(__('academic_reports.edom_recap.fields.period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                        $set('lecturer_id', null);
                    }),

                Select::make('study_program_id')
                    ->label(__('academic_reports.edom_recap.fields.study_program'))
                    ->placeholder(__('academic_reports.edom_recap.placeholders.study_program'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getFlatStudyProgramOptions())
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('lecture_class_id', null);
                        $set('lecturer_id', null);
                        $set('student_id', null);
                    })
                    ->required(),

                Select::make('lecture_class_id')
                    ->label(__('academic_reports.edom_recap.fields.lecture_class'))
                    ->placeholder(__('academic_reports.edom_recap.placeholders.lecture_class'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getLectureClassOptionsForFilters(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        is_numeric($get('study_program_id')) ? (int) $get('study_program_id') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('lecturer_id')
                    ->label(__('academic_reports.edom_recap.fields.lecturer'))
                    ->placeholder(__('academic_reports.edom_recap.placeholders.lecturer'))
                    ->options(static fn (Get $get): array => app(AcademicClassReportService::class)->getLecturerOptionsForScope(
                        is_numeric($get('academic_period_id')) ? (int) $get('academic_period_id') : null,
                        is_numeric($get('study_program_id')) ? 'prodi:'.(int) $get('study_program_id') : null,
                    ))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('student_id')
                    ->label(__('academic_reports.edom_recap.fields.student'))
                    ->placeholder(__('academic_reports.edom_recap.placeholders.student'))
                    ->searchable()
                    ->native(false)
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        '',
                        is_numeric($get('study_program_id')) ? (string) $get('study_program_id') : null,
                        null,
                        50,
                    ))
                    ->getSearchResultsUsing(static fn (string $search, Get $get): array => app(AcademicReportService::class)->searchStudentOptions(
                        $search,
                        is_numeric($get('study_program_id')) ? (string) $get('study_program_id') : null,
                        null,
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

                Select::make('questionnaire_status')
                    ->label(__('academic_reports.edom_recap.fields.questionnaire_status'))
                    ->options(static fn (): array => AcademicReportService::edomStatusOptions())
                    ->default('all')
                    ->native(false),

                Select::make('format')
                    ->label(__('academic_reports.edom_recap.fields.format'))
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
            'lecture_class_id' => $state['lecture_class_id'] ?? null,
            'lecturer_id' => $state['lecturer_id'] ?? null,
            'student_id' => $state['student_id'] ?? null,
            'questionnaire_status' => $state['questionnaire_status'] ?? 'all',
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        return route('academic.reports.edom-recap', $params);
    }
}
