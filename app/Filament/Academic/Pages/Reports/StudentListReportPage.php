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
 * Report filter page for SIM Akademik Laporan > Mahasiswa > Daftar Mahasiswa
 * (slug: repp-daftarmhs).
 *
 * @property-read Schema $form
 */
class StudentListReportPage extends Page implements HasForms
{
    use InteractsWithClassReportPage;

    protected static ?string $slug = 'repp-daftarmhs';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.academic.pages.reports.academic-report-filter';

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.laporan.mahasiswa';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic_reports.student_list.nav_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic_reports.student_list.title');
    }

    public function mount(): void
    {
        $service = app(AcademicReportService::class);
        $unitOptions = $service->getStudyProgramOptions();
        $defaultPeriodId = $service->resolveDefaultAcademicPeriodId();

        $queryUnit = request()->query('unit');
        $unitKey = is_string($queryUnit) && array_key_exists($queryUnit, $unitOptions)
            ? $queryUnit
            : $service->resolveDefaultUnitKey();

        $this->form->fill([
            'unit' => $unitKey,
            'concentration' => null,
            'entry_period_ids' => $defaultPeriodId !== null ? [$defaultPeriodId] : [],
            'student_statuses' => [],
            'lecture_system_ids' => [],
            'class_groups' => [],
            'admission_track_ids' => [],
            'admission_wave_ids' => [],
            'special_needs' => null,
            'per_page' => null,
            'semester_period_id' => null,
            'semester_status' => null,
            'format' => 'html',
            'use_kop' => true,
            'use_signature' => false,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->inlineLabel()
            ->columns(1)
            ->components([
                Select::make('unit')
                    ->label(__('academic_reports.student_list.fields.unit'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudyProgramOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.unit'))
                    ->searchable()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('concentration', null);
                    })
                    ->required(),

                Select::make('concentration')
                    ->label(__('academic_reports.student_list.fields.concentration'))
                    ->options(static fn (Get $get): array => app(AcademicReportService::class)->getConcentrationOptionsForUnit(
                        filled($get('unit')) ? (string) $get('unit') : null,
                    ))
                    ->placeholder(__('academic_reports.student_list.placeholders.concentration'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('entry_period_ids')
                    ->label(__('academic_reports.student_list.fields.entry_periods'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.entry_periods'))
                    ->helperText(__('academic_reports.student_list.helpers.entry_periods_max'))
                    ->multiple()
                    ->maxItems(2)
                    ->rules(['array', 'min:1', 'max:2'])
                    ->searchable()
                    ->native(false)
                    ->required(),

                Select::make('student_statuses')
                    ->label(__('academic_reports.student_list.fields.student_statuses'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getStudentStatusOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.student_statuses'))
                    ->multiple()
                    ->searchable()
                    ->native(false),

                Select::make('lecture_system_ids')
                    ->label(__('academic_reports.student_list.fields.lecture_systems'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getLectureSystemOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.lecture_systems'))
                    ->multiple()
                    ->searchable()
                    ->native(false),

                Select::make('class_groups')
                    ->label(__('academic_reports.student_list.fields.class_groups'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getClassGroupOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.class_groups'))
                    ->multiple()
                    ->searchable()
                    ->native(false),

                Select::make('admission_track_ids')
                    ->label(__('academic_reports.student_list.fields.admission_tracks'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionTrackOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.admission_tracks'))
                    ->multiple()
                    ->searchable()
                    ->native(false),

                Select::make('admission_wave_ids')
                    ->label(__('academic_reports.student_list.fields.admission_waves'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAdmissionWaveOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.admission_waves'))
                    ->multiple()
                    ->searchable()
                    ->native(false),

                Select::make('special_needs')
                    ->label(__('academic_reports.student_list.fields.special_needs'))
                    ->options(static fn (): array => AcademicReportService::specialNeedsFilterOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.special_needs'))
                    ->native(false)
                    ->nullable(),

                Select::make('per_page')
                    ->label(__('academic_reports.student_list.fields.per_page'))
                    ->options(static fn (): array => AcademicReportService::studentListPerPageOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.per_page'))
                    ->native(false)
                    ->nullable(),

                Select::make('semester_period_id')
                    ->label(__('academic_reports.student_list.fields.semester_period'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getAcademicPeriodOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.semester_period'))
                    ->searchable()
                    ->native(false)
                    ->nullable(),

                Select::make('semester_status')
                    ->label(__('academic_reports.student_list.fields.semester_status'))
                    ->options(static fn (): array => app(AcademicReportService::class)->getSemesterStatusOptions())
                    ->placeholder(__('academic_reports.student_list.placeholders.semester_status'))
                    ->native(false)
                    ->nullable(),

                Select::make('format')
                    ->label(__('academic_reports.student_list.fields.format'))
                    ->options(static fn (): array => AcademicReportService::formatOptions())
                    ->default('html')
                    ->native(false)
                    ->required(),

                Checkbox::make('use_kop')
                    ->label(__('academic_reports.common.fields.use_kop_checkbox'))
                    ->default(true),

                Checkbox::make('use_signature')
                    ->label(__('academic_reports.common.fields.use_approval_checkbox'))
                    ->default(false),
            ]);
    }

    protected function buildReportUrl(array $state): string
    {
        $params = array_filter([
            'unit' => $state['unit'] ?? null,
            'concentration' => $state['concentration'] ?? null,
            'entry_period_ids' => ! empty($state['entry_period_ids']) ? array_values((array) $state['entry_period_ids']) : null,
            'student_statuses' => ! empty($state['student_statuses']) ? array_values((array) $state['student_statuses']) : null,
            'lecture_system_ids' => ! empty($state['lecture_system_ids']) ? array_values((array) $state['lecture_system_ids']) : null,
            'class_groups' => ! empty($state['class_groups']) ? array_values((array) $state['class_groups']) : null,
            'admission_track_ids' => ! empty($state['admission_track_ids']) ? array_values((array) $state['admission_track_ids']) : null,
            'admission_wave_ids' => ! empty($state['admission_wave_ids']) ? array_values((array) $state['admission_wave_ids']) : null,
            'special_needs' => $state['special_needs'] ?? null,
            'per_page' => $state['per_page'] ?? null,
            'semester_period_id' => $state['semester_period_id'] ?? null,
            'semester_status' => $state['semester_status'] ?? null,
            'format' => $state['format'] ?? 'html',
            'use_kop' => ! empty($state['use_kop']) ? '1' : '0',
            'use_signature' => ! empty($state['use_signature']) ? '1' : '0',
        ], static fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);

        return route('academic.reports.student-list', $params);
    }
}
