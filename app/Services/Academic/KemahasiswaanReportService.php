<?php

namespace App\Services\Academic;

use App\Enums\StudentStatus;
use App\Filament\Academic\Pages\Reports\SkkmReportPage;
use App\Filament\Academic\Pages\Reports\SkpiListReportPage;
use App\Filament\Academic\Pages\Reports\StudentAchievementRecapReportPage;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityType;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Shared report data builder and Excel spreadsheet exporter for the 3 SIM Akademik
 * Kemahasiswaan > Laporan deliverables:
 * 1. Rekap Prestasi Mahasiswa (rep-prestasimhs)
 * 2. Laporan SKPI Mahasiswa (rep-skpi-mahasiswa)
 * 3. Laporan SKKM Mahasiswa (rep-skkm)
 *
 * All helper methods are public for reuse and all view payloads are pre-computed
 * so Blade report templates remain 100% free of inline @php blocks.
 */
class KemahasiswaanReportService
{
    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly AcademicClassReportService $classReportService,
        public readonly SkpiService $skpiService,
        public readonly YudisiumService $yudisiumService,
        public readonly YudisiumParticipantService $yudisiumParticipantService,
    ) {}

    /**
     * Report export format options (HTML, PDF, Excel).
     *
     * @return array<string, string>
     */
    public static function formatOptions(): array
    {
        $options = [
            'html' => __('kemahasiswaan_reports.formats.html'),
        ];

        if (class_exists(Pdf::class)) {
            $options['pdf'] = __('kemahasiswaan_reports.formats.pdf');
        }

        $options['excel'] = __('kemahasiswaan_reports.formats.excel');

        return $options;
    }

    /**
     * Validation status filter options for StudentActivity records.
     *
     * @return array<int, string>
     */
    public static function validationStatusOptions(): array
    {
        return [
            StudentActivity::VALIDATION_PENDING => __('student_activity.validation_statuses.0'),
            StudentActivity::VALIDATION_VALID => __('student_activity.validation_statuses.1'),
            StudentActivity::VALIDATION_INVALID => __('student_activity.validation_statuses.2'),
        ];
    }

    /**
     * Standard student status options for SKKM report filtering.
     *
     * @return array<string, string>
     */
    public static function studentStatusOptions(): array
    {
        return [
            StudentStatus::Active->value => __('kemahasiswaan_reports.student_statuses.active'),
            StudentStatus::Graduated->value => __('kemahasiswaan_reports.student_statuses.graduated'),
            StudentStatus::Leave->value => __('kemahasiswaan_reports.student_statuses.leave'),
            StudentStatus::Inactive->value => __('kemahasiswaan_reports.student_statuses.inactive'),
            StudentStatus::Withdrawn->value => __('kemahasiswaan_reports.student_statuses.withdrawn'),
            StudentStatus::DroppedOut->value => __('kemahasiswaan_reports.student_statuses.dropped_out'),
        ];
    }

    /**
     * Selectable academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Hierarchical University -> Faculty -> Study Program filter options.
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default University root unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        $options = $this->getUnitFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : '';
    }

    /**
     * Resolve human-readable label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $options = $this->getUnitFilterOptions();

        if (filled($unitKey) && isset($options[$unitKey])) {
            return trim(ltrim((string) $options[$unitKey], "—- \t"));
        }

        $defaultKey = $this->resolveDefaultUnitKey();

        return $defaultKey !== '' && isset($options[$defaultKey])
            ? trim(ltrim((string) $options[$defaultKey], "—- \t"))
            : '-';
    }

    /**
     * Resolve target study_program_id list for a unit key (null means all programs / university root).
     *
     * @return list<int>|null
     */
    public function resolveStudyProgramIdsForUnitKey(?string $unitKey): ?array
    {
        $raw = trim((string) $unitKey);
        if ($raw === '' || ! str_contains($raw, ':')) {
            return null;
        }

        [$unitType, $idString] = explode(':', $raw, 2);
        if (! ctype_digit($idString)) {
            return null;
        }

        $unitId = (int) $idString;

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return null;
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return [$unitId];
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return null;
    }

    /**
     * Selectable student activity types from student_activity_types.
     *
     * @return array<string, string>
     */
    public function getActivityTypeOptions(): array
    {
        if (! Schema::hasTable('student_activity_types')) {
            return [];
        }

        return StudentActivityType::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (StudentActivityType $type): array => [
                (string) $type->code => sprintf('%s - %s', (string) $type->code, (string) $type->name),
            ])
            ->all();
    }

    /**
     * Selectable yudisium periods from yudisium_periods.
     *
     * @return array<int, string>
     */
    public function getYudisiumPeriodOptions(): array
    {
        return $this->yudisiumService->getYudisiumPeriodOptions();
    }

    /**
     * Entry year options ordered descending, always including current/latest year.
     *
     * @return array<string, string>
     */
    public function getEntryYearOptions(): array
    {
        $years = array_map('intval', array_keys($this->yudisiumParticipantService->getEntryYearOptions()));
        $currentYear = (int) now()->year;
        $years[] = $currentYear;

        if (Schema::hasTable('academic_students')) {
            $studentYears = Student::query()
                ->withoutUnitScope()
                ->whereNotNull('cohort_year')
                ->distinct()
                ->pluck('cohort_year')
                ->map(static fn (mixed $year): int => (int) $year)
                ->all();

            $years = array_merge($years, $studentYears);
        }

        $years = array_values(array_unique(array_filter(
            $years,
            static fn (int $year): bool => $year >= 1990 && $year <= 2100,
        )));

        rsort($years, SORT_NUMERIC);

        $options = [];
        foreach ($years as $year) {
            $options[(string) $year] = (string) $year;
        }

        return $options;
    }

    /**
     * Resolve default entry year (current year if available, else latest available year).
     */
    public function resolveDefaultEntryYear(): ?string
    {
        $options = $this->getEntryYearOptions();
        $current = (string) now()->year;

        if (isset($options[$current])) {
            return $current;
        }

        $first = array_key_first($options);

        return is_string($first) ? $first : null;
    }

    /**
     * Search students by NIM or full name for report filters.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(?string $search = null, int $limit = 40): array
    {
        return $this->skpiService->searchStudentOptions($search, $limit);
    }

    /**
     * Resolve formatted student option label by ID.
     */
    public function getStudentOptionLabel(mixed $studentId): ?string
    {
        return $this->skpiService->getStudentOptionLabel($studentId);
    }

    /**
     * Safely resolve localized student status label from a BackedEnum or raw string.
     */
    public function resolveStudentStatusLabel(mixed $status): string
    {
        $options = self::studentStatusOptions();

        if ($status instanceof StudentStatus) {
            return $options[$status->value] ?? $status->getLabel();
        }

        $raw = $status instanceof BackedEnum ? (string) $status->value : trim((string) $status);
        if ($raw !== '' && isset($options[$raw])) {
            return $options[$raw];
        }

        $enum = StudentStatus::tryFrom($raw);

        return $enum instanceof StudentStatus
            ? $enum->getLabel()
            : ($raw !== '' ? $raw : '-');
    }

    /**
     * Format start/end activity dates into a clean localized range string.
     */
    public function formatActivityDateRange(?Carbon $startDate, ?Carbon $endDate): string
    {
        $start = AcademicPeriod::formatLocalizedDate($startDate);
        $end = AcademicPeriod::formatLocalizedDate($endDate);

        if ($start !== null && $end !== null && $start !== $end) {
            return sprintf('%s - %s', $start, $end);
        }

        return $start ?? $end ?? '-';
    }

    /**
     * Resolve entry year label cleanly from a Student record.
     */
    public function resolveStudentEntryYear(Student $student): string
    {
        if ($student->cohort_year !== null) {
            return (string) $student->cohort_year;
        }

        if (filled($student->entry_period_code) && preg_match('/^(\d{4})/', (string) $student->entry_period_code, $m) === 1) {
            return $m[1];
        }

        if ($student->entryPeriod instanceof AcademicPeriod && preg_match('/^(\d{4})/', (string) $student->entryPeriod->code, $m) === 1) {
            return $m[1];
        }

        return '-';
    }

    /**
     * 1. Build view-ready payload for Rekap Prestasi Mahasiswa (/academic/rep-prestasimhs).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildAchievementRecapData(array $filters): array
    {
        $periodId = is_numeric($filters['ref_academic_period_id'] ?? null) && (int) $filters['ref_academic_period_id'] > 0
            ? (int) $filters['ref_academic_period_id']
            : null;
        $unitKey = filled($filters['unit_key'] ?? $filters['unit'] ?? null)
            ? trim((string) ($filters['unit_key'] ?? $filters['unit']))
            : $this->resolveDefaultUnitKey();
        $activityTypeCode = filled($filters['activity_type_code'] ?? null)
            ? strtoupper(trim((string) $filters['activity_type_code']))
            : null;
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;

        $rawValidationStatus = $filters['validation_status'] ?? null;
        $validationStatus = ($rawValidationStatus !== null && $rawValidationStatus !== '' && is_numeric($rawValidationStatus))
            ? (int) $rawValidationStatus
            : null;
        if ($validationStatus !== null && ! array_key_exists($validationStatus, self::validationStatusOptions())) {
            $validationStatus = null;
        }

        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $rows = [];
        $totalPoints = 0;
        $totalValidPoints = 0;

        if (Schema::hasTable('student_activities')) {
            $query = StudentActivity::query()
                ->with([
                    'student.studyProgram',
                    'academicPeriod',
                    'activityType',
                    'group',
                    'level',
                    'rank',
                ]);

            if ($periodId !== null) {
                $query->where('ref_academic_period_id', $periodId);
            }

            if ($activityTypeCode !== null) {
                $query->where('activity_type_code', $activityTypeCode);
            }

            if ($studentId !== null) {
                $query->where('student_id', $studentId);
            }

            if ($validationStatus !== null) {
                $query->where('validation_status', $validationStatus);
            }

            $programIds = $this->resolveStudyProgramIdsForUnitKey($unitKey);
            if ($programIds !== null) {
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereHas('student', static function (Builder $studentQuery) use ($programIds): void {
                        $studentQuery->withoutUnitScope()->whereIn('study_program_id', $programIds);
                    });
                }
            }

            /** @var Collection<int, StudentActivity> $activities */
            $activities = $query
                ->orderByDesc('ref_academic_period_id')
                ->orderBy('student_id')
                ->orderBy('start_date')
                ->orderBy('id')
                ->get();

            $statusOptions = self::validationStatusOptions();
            $yesLabel = __('kemahasiswaan_reports.common.yes');
            $noLabel = __('kemahasiswaan_reports.common.no');

            foreach ($activities->values() as $idx => $activity) {
                $points = (int) ($activity->points ?? 0);
                $totalPoints += $points;

                if ((int) $activity->validation_status === StudentActivity::VALIDATION_VALID) {
                    $totalValidPoints += $points;
                }

                $rows[] = [
                    'no' => $idx + 1,
                    'nim' => (string) ($activity->student?->nim ?? '-'),
                    'student_name' => (string) ($activity->student?->full_name ?? '-'),
                    'study_program' => (string) ($activity->student?->studyProgram?->formatted_name ?? '-'),
                    'academic_period' => (string) ($activity->academicPeriod?->name ?? '-'),
                    'activity_type' => $activity->activityType !== null
                        ? sprintf('%s - %s', (string) $activity->activityType->code, (string) $activity->activityType->name)
                        : (filled($activity->activity_type_code) ? (string) $activity->activity_type_code : '-'),
                    'activity_group' => (string) ($activity->group?->name ?? '-'),
                    'activity_name' => (string) $activity->name,
                    'level' => (string) ($activity->level?->name ?? '-'),
                    'rank' => (string) ($activity->rank?->name ?? '-'),
                    'date_range' => $this->formatActivityDateRange($activity->start_date, $activity->end_date),
                    'points' => $points,
                    'validation_label' => $statusOptions[(int) $activity->validation_status] ?? '-',
                    'show_in_skpi_label' => $activity->show_in_skpi ? $yesLabel : $noLabel,
                ];
            }
        }

        $periodOptions = $this->getAcademicPeriodOptions();
        $activityTypeOptions = $this->getActivityTypeOptions();
        $validationOptions = self::validationStatusOptions();

        return [
            'title' => __('kemahasiswaan_reports.achievement_recap.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => StudentAchievementRecapReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'rekap-prestasi-mahasiswa',
            'meta' => [
                'academic_period' => $periodId !== null && isset($periodOptions[$periodId])
                    ? $periodOptions[$periodId]
                    : __('kemahasiswaan_reports.common.all_periods'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'activity_type' => $activityTypeCode !== null && isset($activityTypeOptions[$activityTypeCode])
                    ? $activityTypeOptions[$activityTypeCode]
                    : __('kemahasiswaan_reports.common.all_activity_types'),
                'student' => $studentId !== null
                    ? ($this->getStudentOptionLabel($studentId) ?? '-')
                    : __('kemahasiswaan_reports.common.all_students_label'),
                'validation_status' => $validationStatus !== null && isset($validationOptions[$validationStatus])
                    ? $validationOptions[$validationStatus]
                    : __('kemahasiswaan_reports.common.all_statuses'),
            ],
            'rows' => $rows,
            'totals' => [
                'total_records' => count($rows),
                'total_points' => $totalPoints,
                'total_valid_points' => $totalValidPoints,
            ],
        ];
    }

    /**
     * Build PhpOffice Spreadsheet workbook for Rekap Prestasi Mahasiswa Excel export.
     *
     * @param  array<string, mixed>  $data
     */
    public function buildAchievementRecapSpreadsheet(array $data): Spreadsheet
    {
        $headers = [
            __('kemahasiswaan_reports.achievement_recap.columns.no'),
            __('kemahasiswaan_reports.achievement_recap.columns.nim'),
            __('kemahasiswaan_reports.achievement_recap.columns.student_name'),
            __('kemahasiswaan_reports.achievement_recap.columns.study_program'),
            __('kemahasiswaan_reports.achievement_recap.columns.academic_period'),
            __('kemahasiswaan_reports.achievement_recap.columns.activity_type'),
            __('kemahasiswaan_reports.achievement_recap.columns.activity_group'),
            __('kemahasiswaan_reports.achievement_recap.columns.activity_name'),
            __('kemahasiswaan_reports.achievement_recap.columns.level'),
            __('kemahasiswaan_reports.achievement_recap.columns.rank'),
            __('kemahasiswaan_reports.achievement_recap.columns.date_range'),
            __('kemahasiswaan_reports.achievement_recap.columns.points'),
            __('kemahasiswaan_reports.achievement_recap.columns.validation_status'),
            __('kemahasiswaan_reports.achievement_recap.columns.show_in_skpi'),
        ];

        $metaLines = [
            [__('kemahasiswaan_reports.achievement_recap.fields.academic_period'), (string) ($data['meta']['academic_period'] ?? '-')],
            [__('kemahasiswaan_reports.achievement_recap.fields.unit'), (string) ($data['meta']['unit'] ?? '-')],
            [__('kemahasiswaan_reports.achievement_recap.fields.activity_type'), (string) ($data['meta']['activity_type'] ?? '-')],
            [__('kemahasiswaan_reports.achievement_recap.fields.student'), (string) ($data['meta']['student'] ?? '-')],
            [__('kemahasiswaan_reports.achievement_recap.fields.validation_status'), (string) ($data['meta']['validation_status'] ?? '-')],
        ];

        $excelRows = [];
        foreach ((array) ($data['rows'] ?? []) as $row) {
            $excelRows[] = [
                (string) ($row['no'] ?? ''),
                (string) ($row['nim'] ?? ''),
                (string) ($row['student_name'] ?? ''),
                (string) ($row['study_program'] ?? ''),
                (string) ($row['academic_period'] ?? ''),
                (string) ($row['activity_type'] ?? ''),
                (string) ($row['activity_group'] ?? ''),
                (string) ($row['activity_name'] ?? ''),
                (string) ($row['level'] ?? ''),
                (string) ($row['rank'] ?? ''),
                (string) ($row['date_range'] ?? ''),
                (string) ($row['points'] ?? 0),
                (string) ($row['validation_label'] ?? ''),
                (string) ($row['show_in_skpi_label'] ?? ''),
            ];
        }

        $totals = (array) ($data['totals'] ?? []);
        $summaryRows = [
            [
                '',
                __('kemahasiswaan_reports.achievement_recap.totals.records'),
                (string) ($totals['total_records'] ?? 0),
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                __('kemahasiswaan_reports.achievement_recap.totals.points'),
                (string) ($totals['total_points'] ?? 0),
                __('kemahasiswaan_reports.achievement_recap.totals.valid_points'),
                (string) ($totals['total_valid_points'] ?? 0),
            ],
        ];

        return $this->buildStyledSpreadsheet(
            title: (string) ($data['title'] ?? __('kemahasiswaan_reports.achievement_recap.report_title')),
            sheetTitle: 'Rekap Prestasi',
            metaLines: $metaLines,
            headers: $headers,
            rows: $excelRows,
            summaryRows: $summaryRows,
        );
    }

    /**
     * 2. Build view-ready payload for Laporan SKPI Mahasiswa (/academic/rep-skpi-mahasiswa).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSkpiReportData(array $filters): array
    {
        $yudisiumPeriodId = is_numeric($filters['yudisium_period_id'] ?? null) && (int) $filters['yudisium_period_id'] > 0
            ? (int) $filters['yudisium_period_id']
            : null;
        $entryYear = filled($filters['entry_year'] ?? null)
            ? trim((string) $filters['entry_year'])
            : null;
        $unitKey = filled($filters['unit_key'] ?? $filters['unit'] ?? null)
            ? trim((string) ($filters['unit_key'] ?? $filters['unit']))
            : $this->resolveDefaultUnitKey();
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $rows = [];
        $issuedCount = 0;
        $readyCount = 0;
        $totalValidPointsAll = 0;
        $totalSkpiActivitiesAll = 0;

        if (Schema::hasTable('academic_students')) {
            $query = Student::query()
                ->withoutUnitScope()
                ->with([
                    'studyProgram.faculty',
                    'entryPeriod',
                    'yudisiumApplications.yudisiumPeriod.academicPeriod',
                ]);

            if ($yudisiumPeriodId !== null && Schema::hasTable('yudisium_applications')) {
                $query->whereHas('yudisiumApplications', static function (Builder $appQuery) use ($yudisiumPeriodId): void {
                    $appQuery->where('yudisium_period_id', $yudisiumPeriodId);
                });
            }

            if ($entryYear !== null) {
                $query->where(static function (Builder $yearQuery) use ($entryYear): void {
                    if (ctype_digit($entryYear)) {
                        $yearQuery->where('cohort_year', (int) $entryYear)
                            ->orWhere('entry_period_code', 'like', $entryYear.'%');
                    } else {
                        $yearQuery->where('entry_period_code', 'like', $entryYear.'%');
                    }
                });
            }

            $programIds = $this->resolveStudyProgramIdsForUnitKey($unitKey);
            if ($programIds !== null) {
                if ($programIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('study_program_id', $programIds);
                }
            }

            if ($studentId !== null) {
                $query->whereKey($studentId);
            }

            /** @var Collection<int, Student> $students */
            $students = $query
                ->orderBy('nim')
                ->orderBy('id')
                ->get();

            $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            /** @var Collection<int, SkpiProgramSetting> $settingsByProgram */
            $settingsByProgram = Schema::hasTable('skpi_program_settings')
                ? SkpiProgramSetting::query()->get()->keyBy('study_program_id')
                : collect();

            /** @var Collection<int, Collection<int, StudentActivity>> $validActivitiesByStudent */
            $validActivitiesByStudent = ($studentIds !== [] && Schema::hasTable('student_activities'))
                ? StudentActivity::query()
                    ->whereIn('student_id', $studentIds)
                    ->where('validation_status', StudentActivity::VALIDATION_VALID)
                    ->orderBy('start_date')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('student_id')
                : collect();

            foreach ($students->values() as $idx => $student) {
                $applications = $student->yudisiumApplications;
                /** @var YudisiumApplication|null $application */
                $application = $yudisiumPeriodId !== null
                    ? $applications->where('yudisium_period_id', $yudisiumPeriodId)->sortByDesc('id')->first()
                    : $applications->sortByDesc('id')->first();

                /** @var SkpiProgramSetting|null $setting */
                $setting = $student->study_program_id !== null
                    ? $settingsByProgram->get((int) $student->study_program_id)
                    : null;

                $skpiDateRaw = $application?->skpi_date
                    ?? $application?->graduation_date
                    ?? now();
                $skpiDate = $skpiDateRaw instanceof Carbon
                    ? $skpiDateRaw
                    : Carbon::parse((string) $skpiDateRaw);

                $hasIssuedSkpi = filled($application?->skpi_number);
                $skpiNumber = $hasIssuedSkpi
                    ? trim((string) $application?->skpi_number)
                    : $this->skpiService->formatSkpiNumber(
                        $setting?->skpi_number_format,
                        (int) $student->getKey(),
                        $skpiDate,
                    );

                $diplomaNumber = filled($application?->diploma_number)
                    ? trim((string) $application?->diploma_number)
                    : (filled($application?->pisn_number) ? trim((string) $application?->pisn_number) : '-');

                /** @var Collection<int, StudentActivity> $studentValidActivities */
                $studentValidActivities = $validActivitiesByStudent->get((int) $student->getKey(), collect());
                $validPoints = (int) $studentValidActivities->sum('points');
                $skpiActivities = $studentValidActivities->filter(static fn (StudentActivity $act): bool => (bool) $act->show_in_skpi);
                $skpiActivitiesCount = $skpiActivities->count();

                $summaryItems = $skpiActivities
                    ->pluck('name')
                    ->filter(static fn (mixed $name): bool => filled($name))
                    ->map(static fn (mixed $name): string => trim((string) $name))
                    ->values()
                    ->all();

                $skpiActivitiesSummary = $summaryItems !== []
                    ? implode('; ', $summaryItems)
                    : '-';

                if ($hasIssuedSkpi) {
                    $statusLabel = __('kemahasiswaan_reports.skpi_list.statuses.issued');
                    $issuedCount++;
                } elseif ($setting instanceof SkpiProgramSetting && $skpiActivitiesCount > 0) {
                    $statusLabel = __('kemahasiswaan_reports.skpi_list.statuses.ready');
                    $readyCount++;
                } elseif ($setting instanceof SkpiProgramSetting) {
                    $statusLabel = __('kemahasiswaan_reports.skpi_list.statuses.configured');
                } else {
                    $statusLabel = __('kemahasiswaan_reports.skpi_list.statuses.unconfigured');
                }

                $totalValidPointsAll += $validPoints;
                $totalSkpiActivitiesAll += $skpiActivitiesCount;

                $yudisiumPeriodLabel = $application?->yudisiumPeriod instanceof YudisiumPeriod
                    ? $this->yudisiumParticipantService->formatYudisiumPeriodColumnLabel($application->yudisiumPeriod)
                    : '-';

                $rows[] = [
                    'no' => $idx + 1,
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->full_name,
                    'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                    'entry_year' => $this->resolveStudentEntryYear($student),
                    'yudisium_period' => $yudisiumPeriodLabel,
                    'skpi_number' => $skpiNumber,
                    'diploma_number' => $diplomaNumber,
                    'total_valid_points' => $validPoints,
                    'skpi_activities_count' => $skpiActivitiesCount,
                    'skpi_activities_summary' => $skpiActivitiesSummary,
                    'skpi_status_label' => $statusLabel,
                ];
            }
        }

        $selectedYudisiumPeriod = ($yudisiumPeriodId !== null && Schema::hasTable('yudisium_periods'))
            ? YudisiumPeriod::query()->with('academicPeriod')->find($yudisiumPeriodId)
            : null;

        return [
            'title' => __('kemahasiswaan_reports.skpi_list.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => SkpiListReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'laporan-skpi-mahasiswa',
            'meta' => [
                'yudisium_period' => $selectedYudisiumPeriod instanceof YudisiumPeriod
                    ? $this->yudisiumParticipantService->formatYudisiumPeriodColumnLabel($selectedYudisiumPeriod)
                    : __('kemahasiswaan_reports.common.all_yudisium_periods'),
                'entry_year' => $entryYear ?: __('kemahasiswaan_reports.common.all'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'student' => $studentId !== null
                    ? ($this->getStudentOptionLabel($studentId) ?? '-')
                    : __('kemahasiswaan_reports.common.all_students_label'),
            ],
            'rows' => $rows,
            'summary' => [
                'total_students' => count($rows),
                'issued_count' => $issuedCount,
                'ready_count' => $readyCount,
                'total_valid_points' => $totalValidPointsAll,
                'total_skpi_activities' => $totalSkpiActivitiesAll,
            ],
        ];
    }

    /**
     * Build PhpOffice Spreadsheet workbook for Laporan SKPI Mahasiswa Excel export.
     *
     * @param  array<string, mixed>  $data
     */
    public function buildSkpiReportSpreadsheet(array $data): Spreadsheet
    {
        $headers = [
            __('kemahasiswaan_reports.skpi_list.columns.no'),
            __('kemahasiswaan_reports.skpi_list.columns.nim'),
            __('kemahasiswaan_reports.skpi_list.columns.student_name'),
            __('kemahasiswaan_reports.skpi_list.columns.study_program'),
            __('kemahasiswaan_reports.skpi_list.columns.entry_year'),
            __('kemahasiswaan_reports.skpi_list.columns.yudisium_period'),
            __('kemahasiswaan_reports.skpi_list.columns.skpi_number'),
            __('kemahasiswaan_reports.skpi_list.columns.diploma_number'),
            __('kemahasiswaan_reports.skpi_list.columns.total_valid_points'),
            __('kemahasiswaan_reports.skpi_list.columns.skpi_activities_count'),
            __('kemahasiswaan_reports.skpi_list.columns.skpi_activities_summary'),
            __('kemahasiswaan_reports.skpi_list.columns.skpi_status'),
        ];

        $metaLines = [
            [__('kemahasiswaan_reports.skpi_list.fields.yudisium_period'), (string) ($data['meta']['yudisium_period'] ?? '-')],
            [__('kemahasiswaan_reports.skpi_list.fields.entry_year'), (string) ($data['meta']['entry_year'] ?? '-')],
            [__('kemahasiswaan_reports.skpi_list.fields.unit'), (string) ($data['meta']['unit'] ?? '-')],
            [__('kemahasiswaan_reports.skpi_list.fields.student'), (string) ($data['meta']['student'] ?? '-')],
        ];

        $excelRows = [];
        foreach ((array) ($data['rows'] ?? []) as $row) {
            $excelRows[] = [
                (string) ($row['no'] ?? ''),
                (string) ($row['nim'] ?? ''),
                (string) ($row['student_name'] ?? ''),
                (string) ($row['study_program'] ?? ''),
                (string) ($row['entry_year'] ?? ''),
                (string) ($row['yudisium_period'] ?? ''),
                (string) ($row['skpi_number'] ?? ''),
                (string) ($row['diploma_number'] ?? ''),
                (string) ($row['total_valid_points'] ?? 0),
                (string) ($row['skpi_activities_count'] ?? 0),
                (string) ($row['skpi_activities_summary'] ?? '-'),
                (string) ($row['skpi_status_label'] ?? ''),
            ];
        }

        $summary = (array) ($data['summary'] ?? []);
        $summaryRows = [
            [
                '',
                __('kemahasiswaan_reports.skpi_list.summary.total_students'),
                (string) ($summary['total_students'] ?? 0),
                __('kemahasiswaan_reports.skpi_list.summary.issued_count'),
                (string) ($summary['issued_count'] ?? 0),
                __('kemahasiswaan_reports.skpi_list.summary.ready_count'),
                (string) ($summary['ready_count'] ?? 0),
                __('kemahasiswaan_reports.common.total'),
                (string) ($summary['total_valid_points'] ?? 0),
                (string) ($summary['total_skpi_activities'] ?? 0),
                '',
                '',
            ],
        ];

        return $this->buildStyledSpreadsheet(
            title: (string) ($data['title'] ?? __('kemahasiswaan_reports.skpi_list.report_title')),
            sheetTitle: 'Laporan SKPI',
            metaLines: $metaLines,
            headers: $headers,
            rows: $excelRows,
            summaryRows: $summaryRows,
        );
    }

    /**
     * 3. Build view-ready payload for Laporan SKKM Mahasiswa (/academic/rep-skkm).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSkkmReportData(array $filters): array
    {
        $unitKey = filled($filters['unit_key'] ?? $filters['unit'] ?? null)
            ? trim((string) ($filters['unit_key'] ?? $filters['unit']))
            : $this->resolveDefaultUnitKey();
        $periodId = is_numeric($filters['ref_academic_period_id'] ?? null) && (int) $filters['ref_academic_period_id'] > 0
            ? (int) $filters['ref_academic_period_id']
            : null;
        $activityTypeCode = filled($filters['activity_type_code'] ?? null)
            ? strtoupper(trim((string) $filters['activity_type_code']))
            : null;
        $allStudents = (string) ($filters['all_students'] ?? '1') === '0' ? '0' : '1';
        $studentId = is_numeric($filters['student_id'] ?? null) && (int) $filters['student_id'] > 0
            ? (int) $filters['student_id']
            : null;
        $studentStatus = filled($filters['student_status'] ?? null)
            ? trim((string) $filters['student_status'])
            : null;
        if ($studentStatus !== null && ! array_key_exists($studentStatus, self::studentStatusOptions())) {
            $studentStatus = null;
        }
        $useKop = filter_var($filters['use_kop'] ?? true, FILTER_VALIDATE_BOOLEAN);

        $rows = [];
        $grandTotalActivities = 0;
        $grandTotalValidActivities = 0;
        $grandTotalPoints = 0;
        $grandTotalValidPoints = 0;

        if (Schema::hasTable('academic_students')) {
            $studentQuery = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty', 'entryPeriod']);

            if ($allStudents === '0') {
                if ($studentId !== null) {
                    $studentQuery->whereKey($studentId);
                } else {
                    $studentQuery->whereRaw('1 = 0');
                }
            } else {
                $programIds = $this->resolveStudyProgramIdsForUnitKey($unitKey);
                if ($programIds !== null) {
                    if ($programIds === []) {
                        $studentQuery->whereRaw('1 = 0');
                    } else {
                        $studentQuery->whereIn('study_program_id', $programIds);
                    }
                }

                if ($studentStatus !== null) {
                    $studentQuery->where('status', $studentStatus);
                }
            }

            /** @var Collection<int, Student> $students */
            $students = $studentQuery
                ->orderBy('nim')
                ->orderBy('id')
                ->get();

            $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            /** @var Collection<int, Collection<int, StudentActivity>> $activitiesByStudent */
            $activitiesByStudent = collect();
            if ($studentIds !== [] && Schema::hasTable('student_activities')) {
                $activityQuery = StudentActivity::query()
                    ->whereIn('student_id', $studentIds)
                    ->with(['academicPeriod', 'activityType', 'group', 'level', 'rank']);

                if ($periodId !== null) {
                    $activityQuery->where('ref_academic_period_id', $periodId);
                }

                if ($activityTypeCode !== null) {
                    $activityQuery->where('activity_type_code', $activityTypeCode);
                }

                $activitiesByStudent = $activityQuery
                    ->orderByDesc('ref_academic_period_id')
                    ->orderBy('start_date')
                    ->orderBy('id')
                    ->get()
                    ->groupBy('student_id');
            }

            $validationLabels = self::validationStatusOptions();
            $yesLabel = __('kemahasiswaan_reports.common.yes');
            $noLabel = __('kemahasiswaan_reports.common.no');

            foreach ($students->values() as $idx => $student) {
                /** @var Collection<int, StudentActivity> $studentActivities */
                $studentActivities = $activitiesByStudent->get((int) $student->getKey(), collect());
                $totalActivities = $studentActivities->count();
                $validActivitiesCollection = $studentActivities->filter(
                    static fn (StudentActivity $act): bool => (int) $act->validation_status === StudentActivity::VALIDATION_VALID,
                );
                $validActivitiesCount = $validActivitiesCollection->count();
                $totalPoints = (int) $studentActivities->sum('points');
                $totalValidPoints = (int) $validActivitiesCollection->sum('points');

                $grandTotalActivities += $totalActivities;
                $grandTotalValidActivities += $validActivitiesCount;
                $grandTotalPoints += $totalPoints;
                $grandTotalValidPoints += $totalValidPoints;

                $activityDetails = [];
                foreach ($studentActivities->values() as $actIdx => $activity) {
                    $activityDetails[] = [
                        'no' => $actIdx + 1,
                        'academic_period' => (string) ($activity->academicPeriod?->name ?? '-'),
                        'activity_type' => $activity->activityType !== null
                            ? sprintf('%s - %s', (string) $activity->activityType->code, (string) $activity->activityType->name)
                            : (filled($activity->activity_type_code) ? (string) $activity->activity_type_code : '-'),
                        'activity_group' => (string) ($activity->group?->name ?? '-'),
                        'activity_name' => (string) $activity->name,
                        'level' => (string) ($activity->level?->name ?? '-'),
                        'rank' => (string) ($activity->rank?->name ?? '-'),
                        'date_range' => $this->formatActivityDateRange($activity->start_date, $activity->end_date),
                        'points' => (int) ($activity->points ?? 0),
                        'validation_label' => $validationLabels[(int) $activity->validation_status] ?? '-',
                        'show_in_skpi_label' => $activity->show_in_skpi ? $yesLabel : $noLabel,
                    ];
                }

                $summaryNames = $studentActivities
                    ->pluck('name')
                    ->filter(static fn (mixed $name): bool => filled($name))
                    ->map(static fn (mixed $name): string => trim((string) $name))
                    ->values()
                    ->all();

                $rows[] = [
                    'no' => $idx + 1,
                    'nim' => (string) $student->nim,
                    'student_name' => (string) $student->full_name,
                    'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                    'entry_year' => $this->resolveStudentEntryYear($student),
                    'student_status_label' => $this->resolveStudentStatusLabel($student->status),
                    'total_activities' => $totalActivities,
                    'valid_activities' => $validActivitiesCount,
                    'total_points' => $totalPoints,
                    'total_valid_points' => $totalValidPoints,
                    'activities' => $activityDetails,
                    'activities_summary' => $summaryNames !== [] ? implode('; ', $summaryNames) : '-',
                ];
            }
        }

        $periodOptions = $this->getAcademicPeriodOptions();
        $activityTypeOptions = $this->getActivityTypeOptions();
        $statusOptions = self::studentStatusOptions();
        $isSingleStudent = $allStudents === '0' && count($rows) === 1;

        return [
            'title' => __('kemahasiswaan_reports.skkm.report_title'),
            'orientation' => 'landscape',
            'use_kop' => $useKop,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => SkkmReportPage::getUrl([], panel: 'academic'),
            'filename_slug' => 'laporan-skkm-mahasiswa',
            'is_single_student' => $isSingleStudent,
            'meta' => [
                'unit' => $this->resolveUnitLabel($unitKey),
                'academic_period' => $periodId !== null && isset($periodOptions[$periodId])
                    ? $periodOptions[$periodId]
                    : __('kemahasiswaan_reports.common.all_periods'),
                'activity_type' => $activityTypeCode !== null && isset($activityTypeOptions[$activityTypeCode])
                    ? $activityTypeOptions[$activityTypeCode]
                    : __('kemahasiswaan_reports.common.all_activity_types'),
                'all_students' => $allStudents === '0'
                    ? __('kemahasiswaan_reports.skkm.all_students_options.0')
                    : __('kemahasiswaan_reports.skkm.all_students_options.1'),
                'student' => $allStudents === '0' && $studentId !== null
                    ? ($this->getStudentOptionLabel($studentId) ?? '-')
                    : __('kemahasiswaan_reports.common.all_students_label'),
                'student_status' => $studentStatus !== null && isset($statusOptions[$studentStatus])
                    ? $statusOptions[$studentStatus]
                    : __('kemahasiswaan_reports.common.all_statuses'),
            ],
            'rows' => $rows,
            'totals' => [
                'total_students' => count($rows),
                'grand_total_activities' => $grandTotalActivities,
                'grand_total_valid_activities' => $grandTotalValidActivities,
                'grand_total_points' => $grandTotalPoints,
                'grand_total_valid_points' => $grandTotalValidPoints,
            ],
        ];
    }

    /**
     * Build PhpOffice Spreadsheet workbook for Laporan SKKM Mahasiswa Excel export.
     *
     * @param  array<string, mixed>  $data
     */
    public function buildSkkmReportSpreadsheet(array $data): Spreadsheet
    {
        $headers = [
            __('kemahasiswaan_reports.skkm.columns.no'),
            __('kemahasiswaan_reports.skkm.columns.nim'),
            __('kemahasiswaan_reports.skkm.columns.student_name'),
            __('kemahasiswaan_reports.skkm.columns.study_program'),
            __('kemahasiswaan_reports.skkm.columns.entry_year'),
            __('kemahasiswaan_reports.skkm.columns.student_status'),
            __('kemahasiswaan_reports.skkm.columns.total_activities'),
            __('kemahasiswaan_reports.skkm.columns.valid_activities'),
            __('kemahasiswaan_reports.skkm.columns.total_points'),
            __('kemahasiswaan_reports.skkm.columns.total_valid_points'),
            __('kemahasiswaan_reports.skkm.columns.activities_summary'),
        ];

        $metaLines = [
            [__('kemahasiswaan_reports.skkm.fields.unit'), (string) ($data['meta']['unit'] ?? '-')],
            [__('kemahasiswaan_reports.skkm.fields.academic_period'), (string) ($data['meta']['academic_period'] ?? '-')],
            [__('kemahasiswaan_reports.skkm.fields.activity_type'), (string) ($data['meta']['activity_type'] ?? '-')],
            [__('kemahasiswaan_reports.skkm.fields.student'), (string) ($data['meta']['student'] ?? '-')],
            [__('kemahasiswaan_reports.skkm.fields.student_status'), (string) ($data['meta']['student_status'] ?? '-')],
        ];

        $excelRows = [];
        foreach ((array) ($data['rows'] ?? []) as $row) {
            $excelRows[] = [
                (string) ($row['no'] ?? ''),
                (string) ($row['nim'] ?? ''),
                (string) ($row['student_name'] ?? ''),
                (string) ($row['study_program'] ?? ''),
                (string) ($row['entry_year'] ?? ''),
                (string) ($row['student_status_label'] ?? ''),
                (string) ($row['total_activities'] ?? 0),
                (string) ($row['valid_activities'] ?? 0),
                (string) ($row['total_points'] ?? 0),
                (string) ($row['total_valid_points'] ?? 0),
                (string) ($row['activities_summary'] ?? '-'),
            ];
        }

        $totals = (array) ($data['totals'] ?? []);
        $summaryRows = [
            [
                '',
                __('kemahasiswaan_reports.common.grand_total'),
                (string) ($totals['total_students'] ?? 0),
                '',
                '',
                '',
                (string) ($totals['grand_total_activities'] ?? 0),
                (string) ($totals['grand_total_valid_activities'] ?? 0),
                (string) ($totals['grand_total_points'] ?? 0),
                (string) ($totals['grand_total_valid_points'] ?? 0),
                '',
            ],
        ];

        $spreadsheet = $this->buildStyledSpreadsheet(
            title: (string) ($data['title'] ?? __('kemahasiswaan_reports.skkm.report_title')),
            sheetTitle: 'Laporan SKKM',
            metaLines: $metaLines,
            headers: $headers,
            rows: $excelRows,
            summaryRows: $summaryRows,
        );

        // If single-student mode, append a second worksheet detailing individual SKKM activities
        if (! empty($data['is_single_student']) && ! empty($data['rows'][0]['activities'])) {
            $detailSheet = $spreadsheet->createSheet();
            $detailSheet->setTitle('Rincian Aktivitas');

            $detailHeaders = [
                __('kemahasiswaan_reports.skkm.detail_columns.no'),
                __('kemahasiswaan_reports.skkm.detail_columns.academic_period'),
                __('kemahasiswaan_reports.skkm.detail_columns.activity_type'),
                __('kemahasiswaan_reports.skkm.detail_columns.activity_group'),
                __('kemahasiswaan_reports.skkm.detail_columns.activity_name'),
                __('kemahasiswaan_reports.skkm.detail_columns.level'),
                __('kemahasiswaan_reports.skkm.detail_columns.rank'),
                __('kemahasiswaan_reports.skkm.detail_columns.date_range'),
                __('kemahasiswaan_reports.skkm.detail_columns.points'),
                __('kemahasiswaan_reports.skkm.detail_columns.validation_status'),
                __('kemahasiswaan_reports.skkm.detail_columns.show_in_skpi'),
            ];

            $detailRows = [];
            foreach ((array) $data['rows'][0]['activities'] as $act) {
                $detailRows[] = [
                    (string) ($act['no'] ?? ''),
                    (string) ($act['academic_period'] ?? ''),
                    (string) ($act['activity_type'] ?? ''),
                    (string) ($act['activity_group'] ?? ''),
                    (string) ($act['activity_name'] ?? ''),
                    (string) ($act['level'] ?? ''),
                    (string) ($act['rank'] ?? ''),
                    (string) ($act['date_range'] ?? ''),
                    (string) ($act['points'] ?? 0),
                    (string) ($act['validation_label'] ?? ''),
                    (string) ($act['show_in_skpi_label'] ?? ''),
                ];
            }

            $this->populateWorksheet(
                sheet: $detailSheet,
                title: sprintf(
                    '%s - %s (%s)',
                    (string) ($data['rows'][0]['nim'] ?? ''),
                    (string) ($data['rows'][0]['student_name'] ?? ''),
                    __('kemahasiswaan_reports.skkm.nav_label'),
                ),
                metaLines: [],
                headers: $detailHeaders,
                rows: $detailRows,
                summaryRows: [],
            );
        }

        return $spreadsheet;
    }

    /**
     * Stream a PhpOffice Spreadsheet instance as an authenticated .xlsx download.
     */
    public function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Build a styled PhpOffice Spreadsheet with consistent #E6F2F8 headers and thin #18181B borders.
     *
     * @param  list<array{0: string, 1: string}>  $metaLines
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  list<list<string>>  $summaryRows
     */
    public function buildStyledSpreadsheet(
        string $title,
        string $sheetTitle,
        array $metaLines,
        array $headers,
        array $rows,
        array $summaryRows = [],
    ): Spreadsheet {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $cleanSheetTitle = mb_substr(preg_replace('/[\\\\\\/?*:\\[\\]]/', '', $sheetTitle) ?: 'Laporan', 0, 31);
        $sheet->setTitle($cleanSheetTitle);

        $this->populateWorksheet($sheet, $title, $metaLines, $headers, $rows, $summaryRows);

        return $spreadsheet;
    }

    /**
     * Populate a worksheet with title, filter metadata, table header, rows, and optional summary footer.
     *
     * @param  list<array{0: string, 1: string}>  $metaLines
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     * @param  list<list<string>>  $summaryRows
     */
    public function populateWorksheet(
        \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,
        string $title,
        array $metaLines,
        array $headers,
        array $rows,
        array $summaryRows = [],
    ): void {
        $colCount = max(1, count($headers));
        $lastCol = Coordinate::stringFromColumnIndex($colCount);

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $rowNum = 2;
        foreach ($metaLines as [$label, $value]) {
            $sheet->setCellValueExplicit([1, $rowNum], $label, DataType::TYPE_STRING);
            $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            $sheet->setCellValueExplicit([2, $rowNum], ': '.$value, DataType::TYPE_STRING);
            if ($colCount > 2) {
                $sheet->mergeCells("B{$rowNum}:{$lastCol}{$rowNum}");
            }
            $rowNum++;
        }

        $headerRow = $metaLines !== [] ? $rowNum + 1 : 3;

        foreach ($headers as $offset => $header) {
            $col = Coordinate::stringFromColumnIndex($offset + 1);
            $sheet->setCellValueExplicit([$offset + 1, $headerRow], $header, DataType::TYPE_STRING);
            $sheet->getColumnDimension($col)->setWidth(min(42, max(12, mb_strlen($header) + 6)));

            $style = $sheet->getStyle($col.$headerRow);
            $style->getFont()->setBold(true)->getColor()->setRGB('18181B');
            $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E6F2F8');
            $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
        }

        $currentRow = $headerRow;
        foreach ($rows as $row) {
            $currentRow++;
            foreach ($row as $offset => $value) {
                $col = Coordinate::stringFromColumnIndex($offset + 1);
                $sheet->setCellValueExplicit([$offset + 1, $currentRow], (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle($col.$currentRow)
                    ->getBorders()
                    ->getAllBorders()
                    ->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()
                    ->setRGB('18181B');
            }
        }

        foreach ($summaryRows as $summaryRow) {
            $currentRow++;
            foreach ($summaryRow as $offset => $value) {
                $col = Coordinate::stringFromColumnIndex($offset + 1);
                $sheet->setCellValueExplicit([$offset + 1, $currentRow], (string) $value, DataType::TYPE_STRING);
                $style = $sheet->getStyle($col.$currentRow);
                $style->getFont()->setBold(true);
                $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F4F4F5');
                $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('18181B');
            }
        }
    }
}
