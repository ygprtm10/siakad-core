<?php

namespace App\Services\Academic;

use App\Enums\GraduationExitType;
use App\Enums\StudentStatusCode;
use App\Filament\Academic\Pages\Monitoring\AcademicCycleMonitoringPage;
use App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage;
use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Employee;
use App\Models\Academic\Graduation;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGraduation;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\YudisiumApplication;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefAdmissionWave;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Aggregation and export service powering SIM Akademik Beranda (/academic):
 * KPI summary cards, pending academic action items, 5 Statistik Mahasiswa tabs
 * (AKM Angkatan, AKM Unit/Prodi, Mahasiswa Baru, Kuesioner, Lulusan), and Excel exports.
 */
class AcademicDashboardService
{
    public const TAB_AKM_COHORT = 'akm_angkatan';

    public const TAB_AKM_UNIT = 'akm_unit';

    public const TAB_NEW_STUDENTS = 'mahasiswa_baru';

    public const TAB_QUESTIONNAIRE = 'kuesioner';

    public const TAB_GRADUATES = 'lulusan';

    /**
     * Distinct accessible palette for stacked Chart.js bar series.
     */
    private const PALETTE = [
        'aktif' => '#2563EB',
        'cuti' => '#F59E0B',
        'double_degree' => '#06B6D4',
        'kampus_merdeka' => '#8B5CF6',
        'non_aktif' => '#EF4444',
        'menunggu_ukom' => '#10B981',
        'tanpa_akm' => '#94A3B8',
        'pdb' => '#2563EB',
        'rpl' => '#10B981',
        'other' => '#F59E0B',
        'graduates' => '#0EA5E9',
    ];

    public function __construct(
        public readonly StudyProgramSettingService $unitSettingService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Return default filter state (active academic period + university root).
     *
     * @return array{
     *     academic_period_id: ?int,
     *     unit_key: string,
     *     education_level_id: ?int,
     *     admission_path: ?int,
     *     admission_wave: ?int,
     *     study_system: ?int
     * }
     */
    public function resolveDefaultFilters(): array
    {
        $unitOptions = $this->getUnitFilterOptions();
        $defaultUnitKey = array_key_first($unitOptions);

        return [
            'academic_period_id' => $this->unitSettingService->resolveDefaultPeriodId(),
            'unit_key' => is_string($defaultUnitKey) ? $defaultUnitKey : '',
            'education_level_id' => null,
            'admission_path' => null,
            'admission_wave' => null,
            'study_system' => null,
        ];
    }

    /**
     * Normalize incoming dashboard filter array into deterministic scalar values.
     *
     * @param  array<string, mixed>|null  $filters
     * @return array{
     *     academic_period_id: ?int,
     *     unit_key: string,
     *     education_level_id: ?int,
     *     admission_path: ?int,
     *     admission_wave: ?int,
     *     study_system: ?int
     * }
     */
    public function normalizeFilters(?array $filters): array
    {
        $defaults = $this->resolveDefaultFilters();
        $filters = is_array($filters) ? $filters : [];

        $periodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : $defaults['academic_period_id'];

        $unitKey = filled($filters['unit_key'] ?? null)
            ? trim((string) $filters['unit_key'])
            : $defaults['unit_key'];

        $educationLevelId = is_numeric($filters['education_level_id'] ?? null) && (int) $filters['education_level_id'] > 0
            ? (int) $filters['education_level_id']
            : null;

        $admissionPath = is_numeric($filters['admission_path'] ?? null) && (int) $filters['admission_path'] > 0
            ? (int) $filters['admission_path']
            : null;

        $admissionWave = is_numeric($filters['admission_wave'] ?? null) && (int) $filters['admission_wave'] > 0
            ? (int) $filters['admission_wave']
            : null;

        $studySystem = is_numeric($filters['study_system'] ?? null) && (int) $filters['study_system'] > 0
            ? (int) $filters['study_system']
            : null;

        return [
            'academic_period_id' => $periodId,
            'unit_key' => $unitKey,
            'education_level_id' => $educationLevelId,
            'admission_path' => $admissionPath,
            'admission_wave' => $admissionWave,
            'study_system' => $studySystem,
        ];
    }

    /**
     * Build selectable academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getPeriodOptions(): array
    {
        return $this->unitSettingService->buildPeriodOptions();
    }

    /**
     * Build hierarchical Unit / Program Studi filter options.
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->unitSettingService->buildUnitFilterOptions();
    }

    /**
     * Build admission path (Jalur Pendaftaran) options from admission_tracks or ref_admission_tracks.
     *
     * @return array<int, string>
     */
    public function getAdmissionPathOptions(): array
    {
        if (Schema::hasTable('admission_tracks')) {
            $tracks = AdmissionTrack::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();

            if ($tracks !== []) {
                return $tracks;
            }
        }

        if (Schema::hasTable('ref_admission_tracks')) {
            return RefAdmissionTrack::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Build admission wave (Gelombang) options from admission_waves or ref_admission_waves.
     *
     * @return array<int, string>
     */
    public function getAdmissionWaveOptions(): array
    {
        if (Schema::hasTable('admission_waves')) {
            $waves = AdmissionWave::query()
                ->orderBy('wave_number')
                ->orderBy('name')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();

            if ($waves !== []) {
                return $waves;
            }
        }

        if (Schema::hasTable('ref_admission_waves')) {
            return RefAdmissionWave::query()
                ->orderBy('code')
                ->pluck('name', 'id')
                ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
                ->all();
        }

        return [];
    }

    /**
     * Compute proportional chart wrapper height in pixels for horizontal bar charts.
     */
    public function resolveChartHeightPx(int $labelCount): int
    {
        return max(180, min(420, ($labelCount * 48) + 90));
    }

    /**
     * Build learning system (Sistem Kuliah) options from ref_learning_systems.
     *
     * @return array<int, string>
     */
    public function getStudySystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->orderBy('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build education level (Jenjang Pendidikan) options from ref_education_levels.
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        if (! Schema::hasTable('ref_education_levels')) {
            return [];
        }

        $usedDegreeCodes = Schema::hasTable('ref_study_programs')
            ? StudyProgram::query()
                ->withoutUnitScope()
                ->where('is_active', true)
                ->whereNotNull('degree_level')
                ->distinct()
                ->pluck('degree_level')
                ->map(static fn (mixed $v): string => strtoupper(trim((string) $v)))
                ->filter()
                ->all()
            : [];

        $hasHigherCol = Schema::hasColumn('ref_education_levels', 'is_higher_education');

        $query = RefEducationLevel::query();
        if ($hasHigherCol) {
            $query->when(
                $usedDegreeCodes !== [],
                static fn ($q) => $q->where(static function ($sub) use ($usedDegreeCodes): void {
                    $sub->where('is_higher_education', true)
                        ->orWhereIn(DB::raw('UPPER(code)'), $usedDegreeCodes);
                }),
                static fn ($q) => $q->where('is_higher_education', true),
            );
        } elseif ($usedDegreeCodes !== []) {
            $query->whereIn(DB::raw('UPPER(code)'), $usedDegreeCodes);
        }

        $levels = $query->orderBy('sort_order')->orderBy('code')->get();
        if ($levels->isEmpty()) {
            $levels = RefEducationLevel::query()->orderBy('sort_order')->orderBy('code')->get();
        }

        $options = [];
        foreach ($levels as $level) {
            $options[(int) $level->getKey()] = sprintf('%s - %s', $level->code, $level->name);
        }

        return $options;
    }

    /**
     * Resolve human-readable label for a period ID.
     */
    public function resolvePeriodLabel(?int $periodId): string
    {
        if ($periodId === null || ! Schema::hasTable('ref_academic_periods')) {
            return '-';
        }

        return (string) (AcademicPeriod::query()->whereKey($periodId)->value('name') ?? '-');
    }

    /**
     * 1. Compute top 4 KPI cards with period-over-period and YoY deltas.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, array<string, mixed>>
     */
    public function getKpiSummary(array $filters): array
    {
        $f = $this->normalizeFilters($filters);
        $period = $f['academic_period_id'] !== null
            ? AcademicPeriod::query()->find($f['academic_period_id'])
            : null;

        if (! $period instanceof AcademicPeriod) {
            return $this->emptyKpiSummary();
        }

        $prevPeriod = $this->resolvePreviousPeriod($period);
        $prevYearPeriod = $this->resolveSameSemesterPreviousYearPeriod($period);

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        // --- 1. Mahasiswa Aktif & 2. Rerata IPS Mahasiswa ---
        $activeCurr = 0;
        $activePrev = 0;
        $ipsAvgCurr = 0.0;
        $ipsAvgPrev = 0.0;

        if ($programIds !== [] && Schema::hasTable('student_semester_statuses') && Schema::hasTable('academic_students')) {
            $baseAkmQuery = function (int $targetPeriodId) use ($programIds, $f, $studySystemName): Builder {
                return StudentSemesterStatus::query()
                    ->where('ref_academic_period_id', $targetPeriodId)
                    ->whereHas('student', function (Builder $studentQ) use ($programIds, $f, $studySystemName): void {
                        $this->applyStudentScopeFilters($studentQ, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);
                    });
            };

            $currAkmRows = $baseAkmQuery((int) $period->getKey())->get(['status', 'status_code', 'ips']);
            $activeCurr = $currAkmRows->filter(fn (StudentSemesterStatus $r): bool => $this->isActiveAkmRecord($r))->count();
            $currIpsPositive = $currAkmRows->filter(static fn (StudentSemesterStatus $r): bool => (float) ($r->ips ?? 0) > 0);
            $ipsAvgCurr = $currIpsPositive->isNotEmpty()
                ? round((float) $currIpsPositive->avg('ips'), 2)
                : 0.0;

            if ($prevPeriod instanceof AcademicPeriod) {
                $prevAkmRows = $baseAkmQuery((int) $prevPeriod->getKey())->get(['status', 'status_code', 'ips']);
                $activePrev = $prevAkmRows->filter(fn (StudentSemesterStatus $r): bool => $this->isActiveAkmRecord($r))->count();
                $prevIpsPositive = $prevAkmRows->filter(static fn (StudentSemesterStatus $r): bool => (float) ($r->ips ?? 0) > 0);
                $ipsAvgPrev = $prevIpsPositive->isNotEmpty()
                    ? round((float) $prevIpsPositive->avg('ips'), 2)
                    : 0.0;
            }
        }

        [$activeDiffPct, $activeDir] = $this->computePercentageDelta($activeCurr, $activePrev);

        $ipsDiffAbs = round($ipsAvgCurr - $ipsAvgPrev, 2);
        $ipsDir = $ipsDiffAbs > 0 ? 'up' : ($ipsDiffAbs < 0 ? 'down' : 'flat');

        // --- 3. Mahasiswa Baru ---
        $newCurr = $this->countNewStudentsForPeriod($period, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);
        $newPrevYear = $prevYearPeriod instanceof AcademicPeriod
            ? $this->countNewStudentsForPeriod($prevYearPeriod, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName)
            : 0;
        [$newDiffPct, $newDir] = $this->computePercentageDelta($newCurr, $newPrevYear);

        // --- 4. Mahasiswa Lulus ---
        $gradCurr = count($this->collectGraduatesForPeriod($period, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName));
        $gradPrevYear = $prevYearPeriod instanceof AcademicPeriod
            ? count($this->collectGraduatesForPeriod($prevYearPeriod, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName))
            : 0;
        [$gradDiffPct, $gradDir] = $this->computePercentageDelta($gradCurr, $gradPrevYear);

        return [
            'active_students' => [
                'label' => __('academic_dashboard.kpi.active_students'),
                'value' => $activeCurr,
                'formatted_value' => number_format($activeCurr, 0, ',', '.'),
                'previous_value' => $activePrev,
                'diff_pct' => $activeDiffPct,
                'direction' => $activeDir,
                'comparison_period' => $prevPeriod?->name,
                'comparison_text' => $this->formatPercentComparison($activeDiffPct, $activeDir, $prevPeriod?->name),
            ],
            'avg_ips' => [
                'label' => __('academic_dashboard.kpi.avg_ips'),
                'value' => $ipsAvgCurr,
                'formatted_value' => $this->formatCommaDecimal($ipsAvgCurr, 2),
                'previous_value' => $ipsAvgPrev,
                'diff_abs' => $ipsDiffAbs,
                'formatted_diff' => $this->formatCommaDecimal(abs($ipsDiffAbs), 2),
                'direction' => $ipsDir,
                'comparison_period' => $prevPeriod?->name,
                'comparison_text' => $this->formatPointsComparison($ipsDiffAbs, $ipsDir, $prevPeriod?->name),
            ],
            'new_students' => [
                'label' => __('academic_dashboard.kpi.new_students'),
                'value' => $newCurr,
                'formatted_value' => number_format($newCurr, 0, ',', '.'),
                'previous_value' => $newPrevYear,
                'diff_pct' => $newDiffPct,
                'direction' => $newDir,
                'comparison_period' => $prevYearPeriod?->name,
                'comparison_text' => $this->formatPercentComparison($newDiffPct, $newDir, $prevYearPeriod?->name),
            ],
            'graduates' => [
                'label' => __('academic_dashboard.kpi.graduates'),
                'value' => $gradCurr,
                'formatted_value' => number_format($gradCurr, 0, ',', '.'),
                'previous_value' => $gradPrevYear,
                'diff_pct' => $gradDiffPct,
                'direction' => $gradDir,
                'comparison_period' => $prevYearPeriod?->name,
                'comparison_text' => $this->formatPercentComparison($gradDiffPct, $gradDir, $prevYearPeriod?->name),
            ],
        ];
    }

    /**
     * 2. Compute real pending academic blockers in selected period & unit.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{
     *     key: string,
     *     icon: string,
     *     count: int,
     *     title: string,
     *     description: string,
     *     severity: string,
     *     color: string,
     *     url: string
     * }>
     */
    public function getAcademicActionItems(array $filters): array
    {
        $f = $this->normalizeFilters($filters);
        $period = $f['academic_period_id'] !== null
            ? AcademicPeriod::query()->find($f['academic_period_id'])
            : null;

        if (! $period instanceof AcademicPeriod) {
            return [];
        }

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        // 1. Students without semester status (AKM) in selected period
        $missingAkmCount = 0;
        if ($programIds !== [] && Schema::hasTable('academic_students') && Schema::hasTable('student_semester_statuses')) {
            $eligibleIds = $this->queryEligibleStudents($period, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if ($eligibleIds !== []) {
                $existingAkmCount = StudentSemesterStatus::query()
                    ->where('ref_academic_period_id', $period->getKey())
                    ->whereIn('student_id', $eligibleIds)
                    ->distinct()
                    ->count('student_id');

                $missingAkmCount = max(0, count($eligibleIds) - $existingAkmCount);
            }
        }

        // 2, 3, 4. Lecture classes without schedule / not locked / without lecturers
        $unscheduledCount = 0;
        $unlockedCount = 0;
        $unassignedLecturerCount = 0;

        if ($programIds !== [] && Schema::hasTable('lecture_classes')) {
            $hasWeeklySchedules = Schema::hasTable('lecture_class_weekly_schedules');
            $hasSessions = Schema::hasTable('lecture_class_sessions');
            $hasLecturers = Schema::hasTable('lecture_class_lecturers');
            $hasLockCol = Schema::hasColumn('lecture_classes', 'is_grade_locked');

            $classQuery = LectureClass::query()
                ->withoutUnitScope()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('study_program_id', $programIds)
                ->when($f['study_system'] !== null && Schema::hasColumn('lecture_classes', 'lecture_system_id'), static function (Builder $q) use ($f): void {
                    $q->where('lecture_system_id', $f['study_system']);
                });

            $classes = $classQuery->get(['id', ...($hasLockCol ? ['is_grade_locked'] : [])]);
            $classIds = $classes->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            if ($classIds !== []) {
                $scheduledIds = [];
                if ($hasWeeklySchedules) {
                    $scheduledIds = array_merge(
                        $scheduledIds,
                        DB::table('lecture_class_weekly_schedules')
                            ->whereIn('lecture_class_id', $classIds)
                            ->distinct()
                            ->pluck('lecture_class_id')
                            ->map(static fn (mixed $v): int => (int) $v)
                            ->all(),
                    );
                }
                if ($hasSessions) {
                    $scheduledIds = array_merge(
                        $scheduledIds,
                        DB::table('lecture_class_sessions')
                            ->whereIn('lecture_class_id', $classIds)
                            ->distinct()
                            ->pluck('lecture_class_id')
                            ->map(static fn (mixed $v): int => (int) $v)
                            ->all(),
                    );
                }
                $scheduledLookup = array_flip(array_unique($scheduledIds));

                $lecturedLookup = $hasLecturers
                    ? array_flip(
                        DB::table('lecture_class_lecturers')
                            ->whereIn('lecture_class_id', $classIds)
                            ->distinct()
                            ->pluck('lecture_class_id')
                            ->map(static fn (mixed $v): int => (int) $v)
                            ->all(),
                    )
                    : [];

                foreach ($classes as $class) {
                    $cid = (int) $class->getKey();
                    if (! isset($scheduledLookup[$cid])) {
                        $unscheduledCount++;
                    }
                    if ($hasLockCol && ! (bool) $class->is_grade_locked) {
                        $unlockedCount++;
                    }
                    if ($hasLecturers && ! isset($lecturedLookup[$cid])) {
                        $unassignedLecturerCount++;
                    }
                }
            }
        }

        // 5. Unvalidated student KRS in selected period
        $unvalidatedKrsCount = 0;
        if ($programIds !== [] && Schema::hasTable('student_semester_statuses') && Schema::hasTable('academic_students')) {
            $unvalidatedKrsCount = StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->where(static function (Builder $q): void {
                    $q->where('krs_status', StudentSemesterStatus::KRS_PENDING)
                        ->orWhere(static function (Builder $sub): void {
                            $sub->where('is_krs_submitted', true)
                                ->where('is_krs_approved', false);
                        });
                })
                ->whereHas('student', function (Builder $studentQ) use ($programIds, $f, $studySystemName): void {
                    $this->applyStudentScopeFilters($studentQ, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);
                })
                ->count();
        }

        return [
            [
                'key' => 'missing_akm',
                'icon' => 'heroicon-o-user-minus',
                'count' => $missingAkmCount,
                'title' => __('academic_dashboard.action_items.items.missing_akm_title', ['count' => number_format($missingAkmCount, 0, ',', '.')]),
                'description' => __('academic_dashboard.action_items.items.missing_akm_desc'),
                'severity' => __('academic_dashboard.action_items.severity_high'),
                'color' => 'danger',
                'url' => SemesterStatusPage::getUrl([], panel: 'academic'),
            ],
            [
                'key' => 'unscheduled_classes',
                'icon' => 'heroicon-o-calendar-days',
                'count' => $unscheduledCount,
                'title' => __('academic_dashboard.action_items.items.unscheduled_classes_title', ['count' => number_format($unscheduledCount, 0, ',', '.')]),
                'description' => __('academic_dashboard.action_items.items.unscheduled_classes_desc'),
                'severity' => __('academic_dashboard.action_items.severity_high'),
                'color' => 'danger',
                'url' => LectureClassResource::getUrl('index', [], panel: 'academic'),
            ],
            [
                'key' => 'unlocked_classes',
                'icon' => 'heroicon-o-lock-open',
                'count' => $unlockedCount,
                'title' => __('academic_dashboard.action_items.items.unlocked_classes_title', ['count' => number_format($unlockedCount, 0, ',', '.')]),
                'description' => __('academic_dashboard.action_items.items.unlocked_classes_desc'),
                'severity' => __('academic_dashboard.action_items.severity_medium'),
                'color' => 'warning',
                'url' => LectureClassResource::getUrl('index', [], panel: 'academic'),
            ],
            [
                'key' => 'unassigned_lecturers',
                'icon' => 'heroicon-o-academic-cap',
                'count' => $unassignedLecturerCount,
                'title' => __('academic_dashboard.action_items.items.unassigned_lecturers_title', ['count' => number_format($unassignedLecturerCount, 0, ',', '.')]),
                'description' => __('academic_dashboard.action_items.items.unassigned_lecturers_desc'),
                'severity' => __('academic_dashboard.action_items.severity_medium'),
                'color' => 'warning',
                'url' => KrsPreparationMonitoringPage::getUrl([], panel: 'academic'),
            ],
            [
                'key' => 'unvalidated_krs',
                'icon' => 'heroicon-o-clipboard-document-check',
                'count' => $unvalidatedKrsCount,
                'title' => __('academic_dashboard.action_items.items.unvalidated_krs_title', ['count' => number_format($unvalidatedKrsCount, 0, ',', '.')]),
                'description' => __('academic_dashboard.action_items.items.unvalidated_krs_desc'),
                'severity' => __('academic_dashboard.action_items.severity_medium'),
                'color' => 'warning',
                'url' => AcademicCycleMonitoringPage::getUrl([], panel: 'academic'),
            ],
        ];
    }

    /**
     * 3. Tab 1 (AKM Angkatan): Cohort breakdown across 7 status buckets + AKM Tidak Sesuai + Total.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getAkmByCohortData(array $filters): array
    {
        $f = $this->normalizeFilters($filters);
        $period = $f['academic_period_id'] !== null
            ? AcademicPeriod::query()->find($f['academic_period_id'])
            : null;

        $emptyTotals = [
            'cohort' => __('academic_dashboard.tables.total_upper'),
            'aktif' => 0,
            'cuti' => 0,
            'double_degree' => 0,
            'kampus_merdeka' => 0,
            'non_aktif' => 0,
            'menunggu_ukom' => 0,
            'tanpa_akm' => 0,
            'akm_mismatch' => 0,
            'total' => 0,
        ];

        if (! $period instanceof AcademicPeriod) {
            return [
                'chart_labels' => [],
                'chart_datasets' => $this->buildCohortChartDatasets([]),
                'rows' => [],
                'totals' => $emptyTotals,
            ];
        }

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        $students = $this->queryEligibleStudents($period, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);
        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $akmByStudent = ($studentIds !== [] && Schema::hasTable('student_semester_statuses'))
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $periodYear = $this->extractPeriodYear($period);
        $cutoffYear = $periodYear - 7;

        /** @var array<int, array<string, int|string>> $byYear */
        $byYear = [];

        foreach ($students as $student) {
            /** @var StudentSemesterStatus|null $akm */
            $akm = $akmByStudent->get($student->getKey());
            $bucket = $this->resolveAkmStatusBucket($akm);

            if ($bucket === null) {
                continue;
            }

            $cohortYear = $this->resolveStudentCohortYear($student, $periodYear);
            if (! isset($byYear[$cohortYear])) {
                $byYear[$cohortYear] = [
                    'cohort' => (string) $cohortYear,
                    'cohort_year' => $cohortYear,
                    'aktif' => 0,
                    'cuti' => 0,
                    'double_degree' => 0,
                    'kampus_merdeka' => 0,
                    'non_aktif' => 0,
                    'menunggu_ukom' => 0,
                    'tanpa_akm' => 0,
                    'akm_mismatch' => 0,
                    'total' => 0,
                ];
            }

            $byYear[$cohortYear][$bucket]++;
            $byYear[$cohortYear]['total']++;

            if ($akm instanceof StudentSemesterStatus && $this->isAkmMismatched($akm)) {
                $byYear[$cohortYear]['akm_mismatch']++;
            }
        }

        krsort($byYear, SORT_NUMERIC);

        $rows = [];
        $totals = $emptyTotals;

        foreach ($byYear as $year => $row) {
            $rows[] = $row;
            foreach (['aktif', 'cuti', 'double_degree', 'kampus_merdeka', 'non_aktif', 'menunggu_ukom', 'tanpa_akm', 'akm_mismatch', 'total'] as $key) {
                $totals[$key] += (int) $row[$key];
            }
        }

        // Chart grouping: cohorts older than cutoffYear grouped into "<{cutoffYear}"
        $chartBuckets = [];
        $olderBucket = null;

        foreach ($rows as $row) {
            $yr = (int) $row['cohort_year'];
            if ($yr < $cutoffYear) {
                if ($olderBucket === null) {
                    $olderBucket = [
                        'label' => '<'.$cutoffYear,
                        'aktif' => 0,
                        'cuti' => 0,
                        'double_degree' => 0,
                        'kampus_merdeka' => 0,
                        'non_aktif' => 0,
                        'menunggu_ukom' => 0,
                        'tanpa_akm' => 0,
                    ];
                }
                foreach (['aktif', 'cuti', 'double_degree', 'kampus_merdeka', 'non_aktif', 'menunggu_ukom', 'tanpa_akm'] as $k) {
                    $olderBucket[$k] += (int) $row[$k];
                }
            } else {
                $chartBuckets[] = [
                    'label' => (string) $row['cohort'],
                    'aktif' => (int) $row['aktif'],
                    'cuti' => (int) $row['cuti'],
                    'double_degree' => (int) $row['double_degree'],
                    'kampus_merdeka' => (int) $row['kampus_merdeka'],
                    'non_aktif' => (int) $row['non_aktif'],
                    'menunggu_ukom' => (int) $row['menunggu_ukom'],
                    'tanpa_akm' => (int) $row['tanpa_akm'],
                ];
            }
        }

        if ($olderBucket !== null) {
            $chartBuckets[] = $olderBucket;
        }

        return [
            'chart_labels' => array_column($chartBuckets, 'label'),
            'chart_datasets' => $this->buildCohortChartDatasets($chartBuckets),
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * 4. Tab 2 (AKM Unit/Prodi): Hierarchical bottom-up University -> Faculty -> Study Program AKM summary.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getAkmByUnitData(array $filters): array
    {
        $f = $this->normalizeFilters($filters);
        $period = $f['academic_period_id'] !== null
            ? AcademicPeriod::query()->find($f['academic_period_id'])
            : null;

        [$unitType] = $this->unitSettingService->parseUnitKey($f['unit_key']);
        $isUniversityScope = $unitType === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY;

        $chartTitle = $isUniversityScope
            ? __('academic_dashboard.charts.akm_by_faculty')
            : __('academic_dashboard.charts.akm_by_program');

        $emptyTotals = [
            'unit_label' => __('academic_dashboard.tables.total_title'),
            'total' => 0,
            'a' => 0,
            'c' => 0,
            'g' => 0,
            'km' => 0,
            'n' => 0,
            'u' => 0,
            'non_akm' => 0,
            'avg_sks' => '',
            'avg_ips' => '',
            'avg_ipk' => '',
        ];

        if (! $period instanceof AcademicPeriod) {
            return [
                'chart_title' => $chartTitle,
                'chart_labels' => [],
                'chart_datasets' => $this->buildUnitChartDatasets([]),
                'rows' => [],
                'totals' => $emptyTotals,
            ];
        }

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        $students = $this->queryEligibleStudents($period, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);
        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $akmByStudent = ($studentIds !== [] && Schema::hasTable('student_semester_statuses'))
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        /** @var array<int, array<string, mixed>> $accByProgram */
        $accByProgram = [];
        foreach ($programIds as $pid) {
            $accByProgram[$pid] = $this->emptyAkmUnitAccumulator();
        }

        foreach ($students as $student) {
            $pid = (int) $student->study_program_id;
            if (! isset($accByProgram[$pid])) {
                continue;
            }

            /** @var StudentSemesterStatus|null $akm */
            $akm = $akmByStudent->get($student->getKey());
            $bucket = $this->resolveAkmStatusBucket($akm);
            if ($bucket === null) {
                continue;
            }

            $shortKey = match ($bucket) {
                'aktif' => 'a',
                'cuti' => 'c',
                'double_degree' => 'g',
                'kampus_merdeka' => 'km',
                'non_aktif' => 'n',
                'menunggu_ukom' => 'u',
                default => 'non_akm',
            };

            $accByProgram[$pid][$shortKey]++;
            $accByProgram[$pid]['total']++;

            if ($akm instanceof StudentSemesterStatus) {
                if ((int) ($akm->semester_credits ?? 0) > 0) {
                    $accByProgram[$pid]['sks_sum'] += (int) $akm->semester_credits;
                    $accByProgram[$pid]['sks_cnt']++;
                }
                if ((float) ($akm->ips ?? 0) > 0) {
                    $accByProgram[$pid]['ips_sum'] += (float) $akm->ips;
                    $accByProgram[$pid]['ips_cnt']++;
                }
                if ((float) ($akm->ipk ?? 0) > 0) {
                    $accByProgram[$pid]['ipk_sum'] += (float) $akm->ipk;
                    $accByProgram[$pid]['ipk_cnt']++;
                }
            }
        }

        $hierarchy = $this->buildScopedHierarchy($f['unit_key'], $scopedPrograms);
        $rows = [];
        $chartItems = [];

        $grandAcc = $this->emptyAkmUnitAccumulator();

        if ($hierarchy['show_university']) {
            $uniAcc = $this->emptyAkmUnitAccumulator();
            foreach ($scopedPrograms as $program) {
                $this->mergeAkmUnitAccumulator($uniAcc, $accByProgram[(int) $program->getKey()]);
            }

            $rows[] = $this->formatAkmUnitRow(
                key: 'university:root',
                level: 0,
                label: $hierarchy['university_label'],
                acc: $uniAcc,
            );
        }

        foreach ($hierarchy['faculties'] as $facultyGroup) {
            /** @var Faculty|null $faculty */
            $faculty = $facultyGroup['faculty'];
            /** @var list<StudyProgram> $programs */
            $programs = $facultyGroup['programs'];

            $facAcc = $this->emptyAkmUnitAccumulator();
            foreach ($programs as $program) {
                $progAcc = $accByProgram[(int) $program->getKey()];
                $this->mergeAkmUnitAccumulator($facAcc, $progAcc);
                $this->mergeAkmUnitAccumulator($grandAcc, $progAcc);
            }

            if ($hierarchy['show_faculties'] && $faculty instanceof Faculty) {
                $rows[] = $this->formatAkmUnitRow(
                    key: 'faculty:'.$faculty->getKey(),
                    level: $hierarchy['show_university'] ? 1 : 0,
                    label: (string) $faculty->name,
                    acc: $facAcc,
                );

                if ($isUniversityScope) {
                    $chartItems[] = [
                        'label' => (string) ($faculty->short_name ?: $faculty->name),
                        'a' => $facAcc['a'],
                        'c' => $facAcc['c'],
                        'g' => $facAcc['g'],
                        'km' => $facAcc['km'],
                        'n' => $facAcc['n'],
                        'u' => $facAcc['u'],
                    ];
                }
            }

            foreach ($programs as $program) {
                $progAcc = $accByProgram[(int) $program->getKey()];
                $level = match (true) {
                    $hierarchy['show_university'] => 2,
                    $hierarchy['show_faculties'] => 1,
                    default => 0,
                };

                $rows[] = $this->formatAkmUnitRow(
                    key: 'program:'.$program->getKey(),
                    level: $level,
                    label: $program->formatted_name,
                    acc: $progAcc,
                );

                if (! $isUniversityScope) {
                    $chartItems[] = [
                        'label' => $program->formatted_name,
                        'a' => $progAcc['a'],
                        'c' => $progAcc['c'],
                        'g' => $progAcc['g'],
                        'km' => $progAcc['km'],
                        'n' => $progAcc['n'],
                        'u' => $progAcc['u'],
                    ];
                }
            }
        }

        $totals = [
            'unit_label' => __('academic_dashboard.tables.total_title'),
            'total' => $grandAcc['total'],
            'a' => $grandAcc['a'],
            'c' => $grandAcc['c'],
            'g' => $grandAcc['g'],
            'km' => $grandAcc['km'],
            'n' => $grandAcc['n'],
            'u' => $grandAcc['u'],
            'non_akm' => $grandAcc['non_akm'],
            'avg_sks' => '',
            'avg_ips' => '',
            'avg_ipk' => '',
        ];

        return [
            'chart_title' => $chartTitle,
            'chart_labels' => array_column($chartItems, 'label'),
            'chart_datasets' => $this->buildUnitChartDatasets($chartItems),
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * 5. Tab 3 (Mahasiswa Baru): Hierarchical registration type (PDB/RPL/Lainnya) & gender (L/P) counts.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getNewStudentsData(array $filters): array
    {
        $f = $this->normalizeFilters($filters);
        $period = $f['academic_period_id'] !== null
            ? AcademicPeriod::query()->find($f['academic_period_id'])
            : null;

        [$unitType] = $this->unitSettingService->parseUnitKey($f['unit_key']);
        $isUniversityScope = $unitType === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY;

        $emptyTotals = [
            'unit_label' => __('academic_dashboard.tables.total_title'),
            'total' => 0,
            'pdb' => 0,
            'rpl' => 0,
            'other' => 0,
            'male' => 0,
            'female' => 0,
        ];

        if (! $period instanceof AcademicPeriod) {
            return [
                'chart_labels' => [],
                'chart_datasets' => $this->buildNewStudentsChartDatasets([]),
                'rows' => [],
                'totals' => $emptyTotals,
            ];
        }

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        $accByProgram = [];
        foreach ($programIds as $pid) {
            $accByProgram[$pid] = $this->emptyNewStudentAccumulator();
        }

        if ($programIds !== [] && Schema::hasTable('academic_students')) {
            $relations = [];
            if (Schema::hasTable('ref_registration_types')) {
                $relations[] = 'registrationType';
            }
            if (Schema::hasTable('admission_tracks')) {
                $relations[] = 'admissionTrack';
            }

            $students = Student::query()
                ->withoutUnitScope()
                ->with($relations)
                ->where(function (Builder $q) use ($period): void {
                    $q->where('entry_period_id', $period->getKey());
                    if (Schema::hasColumn('academic_students', 'entry_period_code') && filled($period->code)) {
                        $q->orWhere('entry_period_code', (string) $period->code);
                    }
                })
                ->tap(fn (Builder $q) => $this->applyStudentScopeFilters($q, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName))
                ->get();

            foreach ($students as $student) {
                $pid = (int) $student->study_program_id;
                if (! isset($accByProgram[$pid])) {
                    continue;
                }

                $regType = $this->classifyRegistrationType($student);
                $accByProgram[$pid][$regType]++;
                $accByProgram[$pid]['total']++;

                $genderCode = $this->normalizeGenderCode($student->gender);
                if ($genderCode === 'L') {
                    $accByProgram[$pid]['male']++;
                } elseif ($genderCode === 'P') {
                    $accByProgram[$pid]['female']++;
                }
            }
        }

        $hierarchy = $this->buildScopedHierarchy($f['unit_key'], $scopedPrograms);
        $rows = [];
        $chartItems = [];
        $grandAcc = $this->emptyNewStudentAccumulator();

        if ($hierarchy['show_university']) {
            $uniAcc = $this->emptyNewStudentAccumulator();
            foreach ($scopedPrograms as $program) {
                $this->mergeNewStudentAccumulator($uniAcc, $accByProgram[(int) $program->getKey()]);
            }

            $rows[] = [
                'key' => 'university:root',
                'level' => 0,
                'unit_label' => $hierarchy['university_label'],
                ...$uniAcc,
            ];
        }

        foreach ($hierarchy['faculties'] as $facultyGroup) {
            /** @var Faculty|null $faculty */
            $faculty = $facultyGroup['faculty'];
            /** @var list<StudyProgram> $programs */
            $programs = $facultyGroup['programs'];

            $facAcc = $this->emptyNewStudentAccumulator();
            foreach ($programs as $program) {
                $progAcc = $accByProgram[(int) $program->getKey()];
                $this->mergeNewStudentAccumulator($facAcc, $progAcc);
                $this->mergeNewStudentAccumulator($grandAcc, $progAcc);
            }

            if ($hierarchy['show_faculties'] && $faculty instanceof Faculty) {
                $rows[] = [
                    'key' => 'faculty:'.$faculty->getKey(),
                    'level' => $hierarchy['show_university'] ? 1 : 0,
                    'unit_label' => (string) $faculty->name,
                    ...$facAcc,
                ];

                if ($isUniversityScope) {
                    $chartItems[] = [
                        'label' => (string) ($faculty->short_name ?: $faculty->name),
                        'pdb' => $facAcc['pdb'],
                        'rpl' => $facAcc['rpl'],
                        'other' => $facAcc['other'],
                    ];
                }
            }

            foreach ($programs as $program) {
                $progAcc = $accByProgram[(int) $program->getKey()];
                $level = match (true) {
                    $hierarchy['show_university'] => 2,
                    $hierarchy['show_faculties'] => 1,
                    default => 0,
                };

                $rows[] = [
                    'key' => 'program:'.$program->getKey(),
                    'level' => $level,
                    'unit_label' => $program->formatted_name,
                    ...$progAcc,
                ];

                if (! $isUniversityScope) {
                    $chartItems[] = [
                        'label' => $program->formatted_name,
                        'pdb' => $progAcc['pdb'],
                        'rpl' => $progAcc['rpl'],
                        'other' => $progAcc['other'],
                    ];
                }
            }
        }

        return [
            'chart_labels' => array_column($chartItems, 'label'),
            'chart_datasets' => $this->buildNewStudentsChartDatasets($chartItems),
            'rows' => $rows,
            'totals' => [
                'unit_label' => __('academic_dashboard.tables.total_title'),
                ...$grandAcc,
            ],
        ];
    }

    /**
     * 6. Tab 4 (Kuesioner): Teaching lecturer EDOM recap sorted by score DESC, name ASC.
     *
     * @param  array<string, mixed>  $filters
     * @return list<array{
     *     key: string,
     *     no: int,
     *     nip_nidn: string,
     *     name: string,
     *     course_count: int,
     *     class_count: int,
     *     filled_count: int,
     *     enrolled_count: int,
     *     respondent_label: string,
     *     score: ?float,
     *     score_label: string
     * }>
     */
    public function getQuestionnaireLecturerRows(array $filters, ?string $search = null): array
    {
        $f = $this->normalizeFilters($filters);
        $periodId = $f['academic_period_id'];

        if (
            $periodId === null
            || ! Schema::hasTable('lecture_classes')
            || ! Schema::hasTable('lecture_class_lecturers')
            || ! Schema::hasTable('academic_lecturers')
        ) {
            return [];
        }

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        if ($programIds === []) {
            return [];
        }

        $classes = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $periodId)
            ->whereIn('study_program_id', $programIds)
            ->when($f['study_system'] !== null && Schema::hasColumn('lecture_classes', 'lecture_system_id'), static function (Builder $q) use ($f): void {
                $q->where('lecture_system_id', $f['study_system']);
            })
            ->with(['lecturers.employee'])
            ->get(['id', 'course_id', 'study_program_id', 'enrolled_count']);

        if ($classes->isEmpty()) {
            return [];
        }

        $classIds = $classes->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $hasStudentFilters = ($f['admission_path'] !== null || $f['admission_wave'] !== null);
        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        $eligibleEnrollmentIds = null;
        $enrollmentCountsByClass = [];
        if (Schema::hasTable('lecture_class_enrollments')) {
            $enrollmentQuery = LectureClassEnrollment::query()
                ->whereIn('lecture_class_id', $classIds);

            if ($hasStudentFilters && Schema::hasTable('academic_students') && Schema::hasColumn('lecture_class_enrollments', 'student_id')) {
                $enrollmentQuery->whereHas('student', function (Builder $studentQ) use ($programIds, $f, $studySystemName): void {
                    $this->applyStudentScopeFilters($studentQ, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);
                });
                $eligibleEnrollments = $enrollmentQuery->get(['id', 'lecture_class_id']);
                $eligibleEnrollmentIds = $eligibleEnrollments->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
                foreach ($eligibleEnrollments as $enr) {
                    $cid = (int) $enr->lecture_class_id;
                    $enrollmentCountsByClass[$cid] = ($enrollmentCountsByClass[$cid] ?? 0) + 1;
                }
            } else {
                $enrollmentCountsByClass = $enrollmentQuery
                    ->selectRaw('lecture_class_id, COUNT(*) as cnt')
                    ->groupBy('lecture_class_id')
                    ->pluck('cnt', 'lecture_class_id')
                    ->map(static fn (mixed $v): int => (int) $v)
                    ->all();
            }
        }

        /** @var array<int, array{employee: Employee, course_ids: array<int, true>, class_ids: array<int, true>, enrolled: int}> $byLecturer */
        $byLecturer = [];

        foreach ($classes as $class) {
            $cid = (int) $class->getKey();
            $enrolledInClass = $hasStudentFilters
                ? ($enrollmentCountsByClass[$cid] ?? 0)
                : ($enrollmentCountsByClass[$cid] ?? (int) ($class->enrolled_count ?? 0));

            if ($hasStudentFilters && $enrolledInClass === 0) {
                continue;
            }

            foreach ($class->lecturers as $assignment) {
                $emp = $assignment->employee;
                if (! $emp instanceof Employee) {
                    continue;
                }

                $empId = (int) $emp->getKey();
                if (! isset($byLecturer[$empId])) {
                    $byLecturer[$empId] = [
                        'employee' => $emp,
                        'course_ids' => [],
                        'class_ids' => [],
                        'enrolled' => 0,
                    ];
                }

                if (! isset($byLecturer[$empId]['class_ids'][$cid])) {
                    $byLecturer[$empId]['class_ids'][$cid] = true;
                    $byLecturer[$empId]['enrolled'] += $enrolledInClass;
                }

                if ($class->course_id !== null) {
                    $byLecturer[$empId]['course_ids'][(int) $class->course_id] = true;
                }
            }
        }

        if ($byLecturer === []) {
            return [];
        }

        $lecturerIds = array_keys($byLecturer);

        /** @var array<int, array{respondents: array<string, true>, score_sum: float, score_cnt: int}> $answersByLecturer */
        $answersByLecturer = [];
        if (Schema::hasTable('lecture_class_questionnaire_answers')) {
            $answersQuery = LectureClassQuestionnaireAnswer::query()
                ->whereIn('lecture_class_id', $classIds)
                ->whereIn('employee_id', $lecturerIds);

            if (is_array($eligibleEnrollmentIds)) {
                if ($eligibleEnrollmentIds === []) {
                    $answers = collect();
                } else {
                    $answers = $answersQuery
                        ->whereIn('lecture_class_enrollment_id', $eligibleEnrollmentIds)
                        ->get(['employee_id', 'lecture_class_id', 'lecture_class_enrollment_id', 'score']);
                }
            } else {
                $answers = $answersQuery->get(['employee_id', 'lecture_class_id', 'lecture_class_enrollment_id', 'score']);
            }

            foreach ($answers as $ans) {
                $empId = (int) $ans->employee_id;
                $answersByLecturer[$empId] ??= [
                    'respondents' => [],
                    'score_sum' => 0.0,
                    'score_cnt' => 0,
                ];

                if ($ans->lecture_class_enrollment_id !== null) {
                    $pairKey = $ans->lecture_class_id.':'.$ans->lecture_class_enrollment_id;
                    $answersByLecturer[$empId]['respondents'][$pairKey] = true;
                }

                if ($ans->score !== null) {
                    $answersByLecturer[$empId]['score_sum'] += (float) $ans->score;
                    $answersByLecturer[$empId]['score_cnt']++;
                }
            }
        }

        $searchTerm = mb_strtolower(trim((string) ($search ?? '')));
        $rows = [];

        foreach ($byLecturer as $empId => $entry) {
            /** @var Employee $emp */
            $emp = $entry['employee'];
            $nidn = trim((string) ($emp->nidn ?? ''));
            $nip = trim((string) ($emp->nip ?? ''));
            $nipNidn = $nidn !== '' ? $nidn : ($nip !== '' ? $nip : '-');
            $displayName = trim((string) ($emp->display_name ?: $emp->full_name ?: '-'));

            if ($searchTerm !== '') {
                $haystack = mb_strtolower(implode(' ', [$nipNidn, $nidn, $nip, $displayName, (string) $emp->full_name]));
                if (! str_contains($haystack, $searchTerm)) {
                    continue;
                }
            }

            $ansData = $answersByLecturer[$empId] ?? ['respondents' => [], 'score_sum' => 0.0, 'score_cnt' => 0];
            $filled = count($ansData['respondents']);
            $enrolled = (int) $entry['enrolled'];

            $score = ($filled > 0 && $ansData['score_cnt'] > 0)
                ? round($ansData['score_sum'] / $ansData['score_cnt'], 2)
                : null;

            $rows[] = [
                'key' => 'lecturer:'.$empId,
                'no' => 0,
                'nip_nidn' => $nipNidn,
                'name' => $displayName,
                'course_count' => count($entry['course_ids']),
                'class_count' => count($entry['class_ids']),
                'filled_count' => $filled,
                'enrolled_count' => $enrolled,
                'respondent_label' => __('academic_dashboard.tables.questionnaire.respondent_format', [
                    'filled' => $filled,
                    'total' => $enrolled,
                ]),
                'score' => $score,
                'score_label' => $score !== null ? number_format($score, 2, '.', '') : '-',
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            $aHas = $a['score'] !== null;
            $bHas = $b['score'] !== null;

            if ($aHas !== $bHas) {
                return $aHas ? -1 : 1;
            }

            if ($aHas && $bHas && $a['score'] !== $b['score']) {
                return $b['score'] <=> $a['score'];
            }

            return strcasecmp((string) $a['name'], (string) $b['name']);
        });

        foreach ($rows as $idx => &$row) {
            $row['no'] = $idx + 1;
        }
        unset($row);

        return $rows;
    }

    /**
     * 7. Tab 5 (Lulusan): Hierarchical graduate counts + accurate non-zero graduate GPA min/avg/max & study years.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getGraduatesData(array $filters): array
    {
        $f = $this->normalizeFilters($filters);
        $period = $f['academic_period_id'] !== null
            ? AcademicPeriod::query()->find($f['academic_period_id'])
            : null;

        [$unitType] = $this->unitSettingService->parseUnitKey($f['unit_key']);
        $isUniversityScope = $unitType === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY;

        $emptyTotals = [
            'unit_label' => __('academic_dashboard.tables.total_title'),
            'graduate_count' => 0,
            'gpa_min' => '',
            'gpa_avg' => '',
            'gpa_max' => '',
            'avg_study_years' => '',
        ];

        if (! $period instanceof AcademicPeriod) {
            return [
                'chart_labels' => [],
                'chart_datasets' => $this->buildGraduatesChartDatasets([]),
                'rows' => [],
                'totals' => $emptyTotals,
            ];
        }

        $scopedPrograms = $this->resolveScopedPrograms($f);
        $programIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $studySystemName = $this->resolveStudySystemName($f['study_system']);

        $graduates = $this->collectGraduatesForPeriod($period, $programIds, $f['admission_path'], $f['admission_wave'], $f['study_system'], $studySystemName);

        /** @var array<int, list<array{gpa: ?float, study_years: ?float}>> $byProgram */
        $byProgram = [];
        foreach ($programIds as $pid) {
            $byProgram[$pid] = [];
        }

        foreach ($graduates as $grad) {
            $pid = (int) $grad['study_program_id'];
            if (isset($byProgram[$pid])) {
                $byProgram[$pid][] = [
                    'gpa' => $grad['gpa'],
                    'study_years' => $grad['study_years'],
                ];
            }
        }

        $hierarchy = $this->buildScopedHierarchy($f['unit_key'], $scopedPrograms);
        $rows = [];
        $chartItems = [];
        $allScopedGraduates = [];

        if ($hierarchy['show_university']) {
            $uniPool = [];
            foreach ($scopedPrograms as $program) {
                $uniPool = array_merge($uniPool, $byProgram[(int) $program->getKey()]);
            }

            $rows[] = $this->formatGraduateRow(
                key: 'university:root',
                level: 0,
                label: $hierarchy['university_label'],
                pool: $uniPool,
            );
        }

        foreach ($hierarchy['faculties'] as $facultyGroup) {
            /** @var Faculty|null $faculty */
            $faculty = $facultyGroup['faculty'];
            /** @var list<StudyProgram> $programs */
            $programs = $facultyGroup['programs'];

            $facPool = [];
            foreach ($programs as $program) {
                $progPool = $byProgram[(int) $program->getKey()];
                $facPool = array_merge($facPool, $progPool);
                $allScopedGraduates = array_merge($allScopedGraduates, $progPool);
            }

            if ($hierarchy['show_faculties'] && $faculty instanceof Faculty) {
                $rows[] = $this->formatGraduateRow(
                    key: 'faculty:'.$faculty->getKey(),
                    level: $hierarchy['show_university'] ? 1 : 0,
                    label: (string) $faculty->name,
                    pool: $facPool,
                );

                if ($isUniversityScope) {
                    $chartItems[] = [
                        'label' => (string) ($faculty->short_name ?: $faculty->name),
                        'count' => count($facPool),
                    ];
                }
            }

            foreach ($programs as $program) {
                $progPool = $byProgram[(int) $program->getKey()];
                $level = match (true) {
                    $hierarchy['show_university'] => 2,
                    $hierarchy['show_faculties'] => 1,
                    default => 0,
                };

                $rows[] = $this->formatGraduateRow(
                    key: 'program:'.$program->getKey(),
                    level: $level,
                    label: $program->formatted_name,
                    pool: $progPool,
                );

                if (! $isUniversityScope) {
                    $chartItems[] = [
                        'label' => $program->formatted_name,
                        'count' => count($progPool),
                    ];
                }
            }
        }

        return [
            'chart_labels' => array_column($chartItems, 'label'),
            'chart_datasets' => $this->buildGraduatesChartDatasets($chartItems),
            'rows' => $rows,
            'totals' => [
                'unit_label' => __('academic_dashboard.tables.total_title'),
                'graduate_count' => count($allScopedGraduates),
                'gpa_min' => '',
                'gpa_avg' => '',
                'gpa_max' => '',
                'avg_study_years' => '',
            ],
        ];
    }

    /**
     * 8. Stream Excel (.xlsx via installed PhpSpreadsheet) export matching exact columns & totals of the active tab.
     *
     * @param  array<string, mixed>  $filters
     */
    public function exportTab(string $tab, array $filters, ?string $search = null): StreamedResponse
    {
        $f = $this->normalizeFilters($filters);
        $periodLabel = $this->resolvePeriodLabel($f['academic_period_id']);

        return match ($tab) {
            self::TAB_AKM_COHORT => $this->exportAkmCohort($f, $periodLabel),
            self::TAB_AKM_UNIT => $this->exportAkmUnit($f, $periodLabel),
            self::TAB_NEW_STUDENTS => $this->exportNewStudents($f, $periodLabel),
            self::TAB_QUESTIONNAIRE => $this->exportQuestionnaire($f, $periodLabel, $search),
            self::TAB_GRADUATES => $this->exportGraduates($f, $periodLabel),
            default => $this->exportAkmCohort($f, $periodLabel),
        };
    }

    /**
     * Resolve scoped active study programs honoring unit_key and optional education_level_id.
     *
     * @param  array{unit_key: string, education_level_id: ?int}  $f
     * @return Collection<int, StudyProgram>
     */
    public function resolveScopedPrograms(array $f): Collection
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return collect();
        }

        [$unitType, $unitId] = $this->unitSettingService->parseUnitKey($f['unit_key'] ?? null);

        $query = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty');

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId !== null) {
            $query->where('faculty_id', $unitId);
        } elseif ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId !== null) {
            $query->whereKey($unitId);
        }

        $educationLevelId = $f['education_level_id'] ?? null;
        if ($educationLevelId !== null && Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()->find($educationLevelId);
            if ($level instanceof RefEducationLevel && filled($level->code)) {
                $code = strtoupper(trim((string) $level->code));
                $query->whereRaw('UPPER(degree_level) = ?', [$code]);
            }
        }

        return $query
            ->orderBy('faculty_id')
            ->orderBy('code')
            ->get();
    }

    private function exportAkmCohort(array $f, string $periodLabel): StreamedResponse
    {
        $data = $this->getAkmByCohortData($f);
        $headers = [
            __('academic_dashboard.tables.akm_cohort.cohort'),
            __('academic_dashboard.status.aktif'),
            __('academic_dashboard.status.cuti'),
            __('academic_dashboard.status.double_degree'),
            __('academic_dashboard.status.kampus_merdeka'),
            __('academic_dashboard.status.non_aktif'),
            __('academic_dashboard.status.menunggu_ukom'),
            __('academic_dashboard.status.tanpa_akm'),
            __('academic_dashboard.status.akm_mismatch'),
            __('academic_dashboard.tables.akm_cohort.total'),
        ];

        $rows = [];
        foreach ($data['rows'] as $row) {
            $rows[] = [
                (string) $row['cohort'],
                (string) $row['aktif'],
                (string) $row['cuti'],
                (string) $row['double_degree'],
                (string) $row['kampus_merdeka'],
                (string) $row['non_aktif'],
                (string) $row['menunggu_ukom'],
                (string) $row['tanpa_akm'],
                (string) $row['akm_mismatch'],
                (string) $row['total'],
            ];
        }

        $t = $data['totals'];
        $rows[] = [
            (string) $t['cohort'],
            (string) $t['aktif'],
            (string) $t['cuti'],
            (string) $t['double_degree'],
            (string) $t['kampus_merdeka'],
            (string) $t['non_aktif'],
            (string) $t['menunggu_ukom'],
            (string) $t['tanpa_akm'],
            (string) $t['akm_mismatch'],
            (string) $t['total'],
        ];

        return $this->classReportService->streamExcelExport(
            sprintf('%s - %s', __('academic_dashboard.tables.akm_cohort.heading'), $periodLabel),
            $headers,
            $rows,
            'akm-angkatan.xlsx',
        );
    }

    private function exportAkmUnit(array $f, string $periodLabel): StreamedResponse
    {
        $data = $this->getAkmByUnitData($f);
        $headers = [
            __('academic_dashboard.tables.akm_unit.unit'),
            __('academic_dashboard.tables.akm_unit.total'),
            __('academic_dashboard.status.code_a'),
            __('academic_dashboard.status.code_c'),
            __('academic_dashboard.status.code_g'),
            __('academic_dashboard.status.code_km'),
            __('academic_dashboard.status.code_n'),
            __('academic_dashboard.status.code_u'),
            __('academic_dashboard.status.non_akm'),
            __('academic_dashboard.tables.akm_unit.avg_sks'),
            __('academic_dashboard.tables.akm_unit.avg_ips'),
            __('academic_dashboard.tables.akm_unit.avg_ipk'),
        ];

        $rows = [];
        foreach ($data['rows'] as $row) {
            $prefix = str_repeat('  ', (int) ($row['level'] ?? 0));
            $rows[] = [
                $prefix.(string) $row['unit_label'],
                (string) $row['total'],
                (string) $row['a'],
                (string) $row['c'],
                (string) $row['g'],
                (string) $row['km'],
                (string) $row['n'],
                (string) $row['u'],
                (string) $row['non_akm'],
                (string) $row['avg_sks'],
                (string) $row['avg_ips'],
                (string) $row['avg_ipk'],
            ];
        }

        $t = $data['totals'];
        $rows[] = [
            (string) $t['unit_label'],
            (string) $t['total'],
            (string) $t['a'],
            (string) $t['c'],
            (string) $t['g'],
            (string) $t['km'],
            (string) $t['n'],
            (string) $t['u'],
            (string) $t['non_akm'],
            '',
            '',
            '',
        ];

        return $this->classReportService->streamExcelExport(
            sprintf('%s - %s', __('academic_dashboard.tables.akm_unit.heading'), $periodLabel),
            $headers,
            $rows,
            'akm-unit-prodi.xlsx',
        );
    }

    private function exportNewStudents(array $f, string $periodLabel): StreamedResponse
    {
        $data = $this->getNewStudentsData($f);
        $headers = [
            __('academic_dashboard.tables.new_students.program'),
            __('academic_dashboard.tables.new_students.total'),
            __('academic_dashboard.tables.new_students.pdb'),
            __('academic_dashboard.tables.new_students.rpl'),
            __('academic_dashboard.tables.new_students.other'),
            __('academic_dashboard.tables.new_students.male'),
            __('academic_dashboard.tables.new_students.female'),
        ];

        $rows = [];
        foreach ($data['rows'] as $row) {
            $prefix = str_repeat('  ', (int) ($row['level'] ?? 0));
            $rows[] = [
                $prefix.(string) $row['unit_label'],
                (string) $row['total'],
                (string) $row['pdb'],
                (string) $row['rpl'],
                (string) $row['other'],
                (string) $row['male'],
                (string) $row['female'],
            ];
        }

        $t = $data['totals'];
        $rows[] = [
            (string) $t['unit_label'],
            (string) $t['total'],
            (string) $t['pdb'],
            (string) $t['rpl'],
            (string) $t['other'],
            (string) $t['male'],
            (string) $t['female'],
        ];

        return $this->classReportService->streamExcelExport(
            sprintf('%s - %s', __('academic_dashboard.tables.new_students.heading'), $periodLabel),
            $headers,
            $rows,
            'mahasiswa-baru.xlsx',
        );
    }

    private function exportQuestionnaire(array $f, string $periodLabel, ?string $search): StreamedResponse
    {
        $data = $this->getQuestionnaireLecturerRows($f, $search);
        $headers = [
            __('academic_dashboard.tables.questionnaire.no'),
            __('academic_dashboard.tables.questionnaire.nip_nidn'),
            __('academic_dashboard.tables.questionnaire.name'),
            __('academic_dashboard.tables.questionnaire.course_count'),
            __('academic_dashboard.tables.questionnaire.class_count'),
            __('academic_dashboard.tables.questionnaire.respondents'),
            __('academic_dashboard.tables.questionnaire.score'),
        ];

        $rows = [];
        foreach ($data as $row) {
            $rows[] = [
                (string) $row['no'],
                (string) $row['nip_nidn'],
                (string) $row['name'],
                (string) $row['course_count'],
                (string) $row['class_count'],
                (string) $row['respondent_label'],
                (string) $row['score_label'],
            ];
        }

        return $this->classReportService->streamExcelExport(
            sprintf('%s - %s', __('academic_dashboard.tables.questionnaire.heading'), $periodLabel),
            $headers,
            $rows,
            'kuesioner-dosen.xlsx',
        );
    }

    private function exportGraduates(array $f, string $periodLabel): StreamedResponse
    {
        $data = $this->getGraduatesData($f);
        $headers = [
            __('academic_dashboard.tables.graduates.program'),
            __('academic_dashboard.tables.graduates.graduate_count'),
            __('academic_dashboard.tables.graduates.gpa_min'),
            __('academic_dashboard.tables.graduates.gpa_avg'),
            __('academic_dashboard.tables.graduates.gpa_max'),
            __('academic_dashboard.tables.graduates.avg_study_years'),
        ];

        $rows = [];
        foreach ($data['rows'] as $row) {
            $prefix = str_repeat('  ', (int) ($row['level'] ?? 0));
            $rows[] = [
                $prefix.(string) $row['unit_label'],
                (string) $row['graduate_count'],
                (string) $row['gpa_min'],
                (string) $row['gpa_avg'],
                (string) $row['gpa_max'],
                (string) $row['avg_study_years'],
            ];
        }

        $t = $data['totals'];
        $rows[] = [
            (string) $t['unit_label'],
            (string) $t['graduate_count'],
            '',
            '',
            '',
            '',
        ];

        return $this->classReportService->streamExcelExport(
            sprintf('%s - %s', __('academic_dashboard.tables.graduates.heading'), $periodLabel),
            $headers,
            $rows,
            'lulusan.xlsx',
        );
    }

    /**
     * @param  list<int>  $programIds
     * @return Collection<int, Student>
     */
    private function queryEligibleStudents(
        AcademicPeriod $period,
        array $programIds,
        ?int $admissionPathId,
        ?int $admissionWaveId,
        ?int $studySystemId,
        ?string $studySystemName,
    ): Collection {
        if ($programIds === [] || ! Schema::hasTable('academic_students')) {
            return collect();
        }

        $periodYear = $this->extractPeriodYear($period);

        $priorExitedIds = Schema::hasTable('student_semester_statuses')
            ? StudentSemesterStatus::query()
                ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'student_semester_statuses.ref_academic_period_id')
                ->where('ref_academic_periods.code', '<', (string) $period->code)
                ->whereIn('student_semester_statuses.status', SemesterStatusService::EXIT_STATUSES)
                ->pluck('student_semester_statuses.student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->all()
            : [];

        $query = Student::query()
            ->withoutUnitScope()
            ->with('entryPeriod:id,code')
            ->when($priorExitedIds !== [], static fn (Builder $q): Builder => $q->whereNotIn('id', $priorExitedIds));

        $this->applyStudentScopeFilters($query, $programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName);

        if (Schema::hasColumn('academic_students', 'cohort_year')) {
            $query->where(static function (Builder $q) use ($periodYear): void {
                $q->whereNull('cohort_year')
                    ->orWhere('cohort_year', '<=', $periodYear);
            });
        }

        return $query->get();
    }

    /**
     * @param  Builder<Student>  $query
     * @param  list<int>  $programIds
     */
    private function applyStudentScopeFilters(
        Builder $query,
        array $programIds,
        ?int $admissionPathId,
        ?int $admissionWaveId,
        ?int $studySystemId,
        ?string $studySystemName,
    ): void {
        $query->withoutUnitScope()->whereIn('study_program_id', $programIds);

        if ($admissionPathId !== null && Schema::hasColumn('academic_students', 'admission_track_id')) {
            $query->where('admission_track_id', $admissionPathId);
        }

        if ($admissionWaveId !== null && Schema::hasColumn('academic_students', 'admission_wave_id')) {
            $query->where('admission_wave_id', $admissionWaveId);
        }

        if ($studySystemId !== null) {
            $hasSystemIdCol = Schema::hasColumn('academic_students', 'lecture_system_id');
            $hasSystemStrCol = Schema::hasColumn('academic_students', 'learning_system');

            $query->where(static function (Builder $sub) use ($studySystemId, $studySystemName, $hasSystemIdCol, $hasSystemStrCol): void {
                if ($hasSystemIdCol) {
                    $sub->where('lecture_system_id', $studySystemId);
                }
                if ($hasSystemStrCol && filled($studySystemName)) {
                    $method = $hasSystemIdCol ? 'orWhere' : 'where';
                    $sub->{$method}('learning_system', $studySystemName);
                }
            });
        }
    }

    /**
     * @param  list<int>  $programIds
     */
    private function countNewStudentsForPeriod(
        AcademicPeriod $period,
        array $programIds,
        ?int $admissionPathId,
        ?int $admissionWaveId,
        ?int $studySystemId,
        ?string $studySystemName,
    ): int {
        if ($programIds === [] || ! Schema::hasTable('academic_students')) {
            return 0;
        }

        $query = Student::query()
            ->withoutUnitScope()
            ->where(function (Builder $q) use ($period): void {
                $q->where('entry_period_id', $period->getKey());
                if (Schema::hasColumn('academic_students', 'entry_period_code') && filled($period->code)) {
                    $q->orWhere('entry_period_code', (string) $period->code);
                }
            });

        $this->applyStudentScopeFilters($query, $programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName);

        return $query->count();
    }

    /**
     * Collect deduplicated graduates for the target academic period across yudisium_applications,
     * academic_graduations, and graduated student_semester_statuses.
     *
     * @param  list<int>  $programIds
     * @return list<array{student_id: int, study_program_id: int, gpa: ?float, study_years: ?float}>
     */
    private function collectGraduatesForPeriod(
        AcademicPeriod $period,
        array $programIds,
        ?int $admissionPathId,
        ?int $admissionWaveId,
        ?int $studySystemId,
        ?string $studySystemName,
    ): array {
        if ($programIds === [] || ! Schema::hasTable('academic_students')) {
            return [];
        }

        /** @var array<int, array{student: Student, gpa: ?float, grad_date: ?Carbon}> $byStudent */
        $byStudent = [];

        // Source 1: yudisium_applications (is_participant = true) linked via yudisium_periods
        if (Schema::hasTable('yudisium_applications') && Schema::hasTable('yudisium_periods')) {
            $apps = YudisiumApplication::query()
                ->with(['student.entryPeriod', 'yudisiumPeriod'])
                ->where('is_participant', true)
                ->whereHas('yudisiumPeriod', static fn (Builder $q): Builder => $q->where('ref_academic_period_id', $period->getKey()))
                ->whereHas('student', function (Builder $studentQ) use ($programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName): void {
                    $this->applyStudentScopeFilters($studentQ, $programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName);
                })
                ->get();

            foreach ($apps as $app) {
                $student = $app->student;
                if (! $student instanceof Student) {
                    continue;
                }
                $sid = (int) $student->getKey();
                $gradDate = $app->graduation_date ?? $app->yudisiumPeriod?->yudisium_date;
                $byStudent[$sid] = [
                    'student' => $student,
                    'gpa' => (float) ($student->gpa ?? 0) > 0 ? (float) $student->gpa : null,
                    'grad_date' => $gradDate instanceof Carbon ? $gradDate : ($gradDate ? Carbon::parse($gradDate) : null),
                ];
            }
        }

        // Source 2: academic_graduations (exit_type = graduated)
        if (Schema::hasTable('academic_graduations')) {
            $grads = Graduation::query()
                ->with('student.entryPeriod')
                ->where('academic_period_id', $period->getKey())
                ->where('exit_type', GraduationExitType::Graduated->value)
                ->whereHas('student', function (Builder $studentQ) use ($programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName): void {
                    $this->applyStudentScopeFilters($studentQ, $programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName);
                })
                ->get();

            foreach ($grads as $grad) {
                $student = $grad->student;
                if (! $student instanceof Student) {
                    continue;
                }
                $sid = (int) $student->getKey();
                $finalGpa = (float) ($grad->final_gpa ?? 0) > 0
                    ? (float) $grad->final_gpa
                    : ((float) ($student->gpa ?? 0) > 0 ? (float) $student->gpa : null);

                $gradDate = $grad->graduation_date ?? $grad->decree_date;
                if (! isset($byStudent[$sid])) {
                    $byStudent[$sid] = [
                        'student' => $student,
                        'gpa' => $finalGpa,
                        'grad_date' => $gradDate instanceof Carbon ? $gradDate : ($gradDate ? Carbon::parse($gradDate) : null),
                    ];
                } else {
                    if ($byStudent[$sid]['gpa'] === null && $finalGpa !== null) {
                        $byStudent[$sid]['gpa'] = $finalGpa;
                    }
                    if ($byStudent[$sid]['grad_date'] === null && $gradDate !== null) {
                        $byStudent[$sid]['grad_date'] = $gradDate instanceof Carbon ? $gradDate : Carbon::parse($gradDate);
                    }
                }
            }
        }

        // Source 3: student_semester_statuses (status = graduated)
        if (Schema::hasTable('student_semester_statuses')) {
            $akmGrads = StudentSemesterStatus::query()
                ->with('student.entryPeriod')
                ->where('ref_academic_period_id', $period->getKey())
                ->where('status', StudentSemesterStatus::STATUS_GRADUATED)
                ->whereHas('student', function (Builder $studentQ) use ($programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName): void {
                    $this->applyStudentScopeFilters($studentQ, $programIds, $admissionPathId, $admissionWaveId, $studySystemId, $studySystemName);
                })
                ->get();

            foreach ($akmGrads as $akm) {
                $student = $akm->student;
                if (! $student instanceof Student) {
                    continue;
                }
                $sid = (int) $student->getKey();
                $ipk = (float) ($akm->ipk ?? 0) > 0
                    ? (float) $akm->ipk
                    : ((float) ($student->gpa ?? 0) > 0 ? (float) $student->gpa : null);

                if (! isset($byStudent[$sid])) {
                    $byStudent[$sid] = [
                        'student' => $student,
                        'gpa' => $ipk,
                        'grad_date' => null,
                    ];
                } elseif ($byStudent[$sid]['gpa'] === null && $ipk !== null) {
                    $byStudent[$sid]['gpa'] = $ipk;
                }
            }
        }

        if ($byStudent === []) {
            return [];
        }

        $studentIds = array_keys($byStudent);

        // Optional lookup of student_graduations for graduation_date fallback
        $studentGradDates = Schema::hasTable('student_graduations')
            ? StudentGraduation::query()
                ->whereIn('student_id', $studentIds)
                ->get(['student_id', 'graduated_at', 'graduation_date'])
                ->keyBy('student_id')
            : collect();

        // Optional latest AKM lookup for IPK & semester_number fallback
        $latestAkmByStudent = Schema::hasTable('student_semester_statuses')
            ? StudentSemesterStatus::query()
                ->whereIn('student_id', $studentIds)
                ->orderByDesc('semester_number')
                ->get(['student_id', 'ipk', 'semester_number'])
                ->unique('student_id')
                ->keyBy('student_id')
            : collect();

        $periodYear = $this->extractPeriodYear($period);
        $fallbackGradDate = $period->end_date instanceof Carbon
            ? $period->end_date
            : Carbon::create($periodYear, 8, 31);

        $results = [];
        foreach ($byStudent as $sid => $entry) {
            /** @var Student $student */
            $student = $entry['student'];
            $akm = $latestAkmByStudent->get($sid);

            $gpa = $entry['gpa'];
            if ($gpa === null && $akm instanceof StudentSemesterStatus && (float) ($akm->ipk ?? 0) > 0) {
                $gpa = (float) $akm->ipk;
            }

            $gradDate = $entry['grad_date'];
            if ($gradDate === null) {
                $sg = $studentGradDates->get($sid);
                if ($sg instanceof StudentGraduation) {
                    $rawDate = $sg->graduated_at ?? $sg->graduation_date;
                    $gradDate = $rawDate instanceof Carbon ? $rawDate : ($rawDate ? Carbon::parse($rawDate) : null);
                }
            }
            $gradDate ??= $fallbackGradDate;

            $entryDate = $student->entry_date instanceof Carbon
                ? $student->entry_date
                : null;

            if ($entryDate === null) {
                $cohortYear = $this->resolveStudentCohortYear($student, $periodYear);
                $entryDate = Carbon::create($cohortYear, 9, 1);
            }

            $studyYears = null;
            if ($gradDate instanceof Carbon && $entryDate instanceof Carbon && $gradDate->greaterThan($entryDate)) {
                $studyYears = round($entryDate->diffInDays($gradDate) / 365.25, 2);
            } elseif ($akm instanceof StudentSemesterStatus && (int) $akm->semester_number > 0) {
                $studyYears = round(((int) $akm->semester_number) / 2.0, 2);
            } elseif ((int) ($student->current_semester ?? 0) > 0) {
                $studyYears = round(((int) $student->current_semester) / 2.0, 2);
            }

            $results[] = [
                'student_id' => $sid,
                'study_program_id' => (int) $student->study_program_id,
                'gpa' => $gpa,
                'study_years' => $studyYears,
            ];
        }

        return $results;
    }

    /**
     * Build scoped University -> Faculty -> Study Program hierarchy.
     *
     * @param  Collection<int, StudyProgram>  $scopedPrograms
     * @return array{
     *     show_university: bool,
     *     show_faculties: bool,
     *     university_label: string,
     *     faculties: list<array{faculty: ?Faculty, programs: list<StudyProgram>}>
     * }
     */
    private function buildScopedHierarchy(string $unitKey, Collection $scopedPrograms): array
    {
        [$unitType] = $this->unitSettingService->parseUnitKey($unitKey);

        $showUniversity = $unitType === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY;
        $showFaculties = $unitType !== AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM;

        $meta = $this->unitSettingService->buildUnitMetadataMap();
        $universityLabel = '-';
        foreach ($meta as $key => $info) {
            if (str_starts_with($key, AcademicUnitSetting::UNIT_TYPE_UNIVERSITY.':')) {
                $universityLabel = (string) $info['label'];
                break;
            }
        }

        $grouped = [];
        foreach ($scopedPrograms as $program) {
            $fid = (int) ($program->faculty_id ?? 0);
            if (! isset($grouped[$fid])) {
                $grouped[$fid] = [
                    'faculty' => $program->faculty,
                    'programs' => [],
                ];
            }
            $grouped[$fid]['programs'][] = $program;
        }

        usort($grouped, static function (array $a, array $b): int {
            $codeA = (string) ($a['faculty']?->code ?? 'ZZZ');
            $codeB = (string) ($b['faculty']?->code ?? 'ZZZ');

            return strcasecmp($codeA, $codeB);
        });

        return [
            'show_university' => $showUniversity,
            'show_faculties' => $showFaculties,
            'university_label' => $universityLabel,
            'faculties' => array_values($grouped),
        ];
    }

    private function resolvePreviousPeriod(AcademicPeriod $period): ?AcademicPeriod
    {
        return AcademicPeriod::query()
            ->where('code', '<', (string) $period->code)
            ->orderByDesc('code')
            ->first();
    }

    private function resolveSameSemesterPreviousYearPeriod(AcademicPeriod $period): ?AcademicPeriod
    {
        $code = (string) $period->code;

        if (preg_match('/^(\d{4})(.+)$/', $code, $m) === 1) {
            $prevYearCode = ((int) $m[1] - 1).$m[2];
            $matched = AcademicPeriod::query()->where('code', $prevYearCode)->first();
            if ($matched instanceof AcademicPeriod) {
                return $matched;
            }
        }

        return null;
    }

    private function resolveStudySystemName(?int $studySystemId): ?string
    {
        if ($studySystemId === null || ! Schema::hasTable('ref_learning_systems')) {
            return null;
        }

        $name = RefLearningSystem::query()->whereKey($studySystemId)->value('name');

        return is_string($name) && $name !== '' ? $name : null;
    }

    private function isActiveAkmRecord(StudentSemesterStatus $record): bool
    {
        $code = $this->unwrapEnum($record->status_code);
        $status = $this->unwrapEnum($record->status);

        return $code === StudentStatusCode::Active->value
            || $status === StudentSemesterStatus::STATUS_ACTIVE;
    }

    /**
     * Resolve student's AKM status bucket key for the 7 tracked AKM buckets (or null if exited in period).
     */
    private function resolveAkmStatusBucket(?StudentSemesterStatus $akm): ?string
    {
        if (! $akm instanceof StudentSemesterStatus) {
            return 'tanpa_akm';
        }

        $code = strtoupper($this->unwrapEnum($akm->status_code));
        $status = strtolower($this->unwrapEnum($akm->status));

        if ($code === StudentStatusCode::AwaitingCompetencyExam->value) {
            return 'menunggu_ukom';
        }

        if ($code === StudentStatusCode::Active->value || $status === StudentSemesterStatus::STATUS_ACTIVE) {
            return 'aktif';
        }

        if ($code === StudentStatusCode::Leave->value || $status === StudentSemesterStatus::STATUS_LEAVE) {
            return 'cuti';
        }

        if ($code === StudentStatusCode::DoubleDegree->value || $status === StudentSemesterStatus::STATUS_DOUBLE_DEGREE) {
            return 'double_degree';
        }

        if ($code === StudentStatusCode::KampusMerdeka->value || $status === StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS) {
            return 'kampus_merdeka';
        }

        if ($code === StudentStatusCode::Inactive->value || $status === StudentSemesterStatus::STATUS_INACTIVE) {
            return 'non_aktif';
        }

        // Exited statuses (graduated/dropout/withdrawn) are excluded from the 7 active AKM buckets
        if (in_array($status, SemesterStatusService::EXIT_STATUSES, true)) {
            return null;
        }

        return 'non_aktif';
    }

    private function isAkmMismatched(StudentSemesterStatus $akm): bool
    {
        if ((bool) ($akm->is_akm_mismatched ?? false)) {
            return true;
        }

        $status = strtolower($this->unwrapEnum($akm->status));
        $credits = (int) ($akm->semester_credits ?? 0);

        return in_array($status, [StudentSemesterStatus::STATUS_INACTIVE, StudentSemesterStatus::STATUS_LEAVE], true)
            && $credits > 0;
    }

    private function classifyRegistrationType(Student $student): string
    {
        $regType = $student->relationLoaded('registrationType') ? $student->registrationType : null;
        $track = $student->relationLoaded('admissionTrack') ? $student->admissionTrack : null;

        if ($regType !== null) {
            $code = trim((string) ($regType->feeder_code ?? ''));
            $regName = mb_strtolower(trim((string) ($regType->name ?? '')));

            if (
                in_array($code, ['13', '14', '15', '16'], true)
                || str_contains($regName, 'rpl')
                || str_contains($regName, 'rekognisi')
            ) {
                return 'rpl';
            }

            if (
                $code === '1'
                || str_contains($regName, 'peserta didik baru')
                || str_contains($regName, 'pdb')
            ) {
                return 'pdb';
            }

            return 'other';
        }

        $fallbackText = mb_strtolower(trim(implode(' ', array_filter([
            (string) ($student->transfer_status ?? ''),
            (string) ($student->transfer_type ?? ''),
            (string) ($track?->name ?? ''),
            (string) ($track?->registration_type_label ?? ''),
        ]))));

        if (str_contains($fallbackText, 'rpl') || str_contains($fallbackText, 'rekognisi')) {
            return 'rpl';
        }

        if (
            $fallbackText === ''
            || str_contains($fallbackText, 'peserta didik baru')
            || str_contains($fallbackText, 'pdb')
        ) {
            return 'pdb';
        }

        return 'other';
    }

    private function normalizeGenderCode(mixed $gender): ?string
    {
        $val = strtoupper(trim($this->unwrapEnum($gender)));

        return match ($val) {
            'L', 'M', 'MALE', 'LAKI-LAKI' => 'L',
            'P', 'F', 'FEMALE', 'PEREMPUAN' => 'P',
            default => null,
        };
    }

    private function unwrapEnum(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_scalar($value) ? (string) $value : '';
    }

    private function extractPeriodYear(AcademicPeriod $period): int
    {
        if (preg_match('/^(\d{4})/', (string) $period->code, $m) === 1) {
            return (int) $m[1];
        }

        return (int) now()->year;
    }

    private function resolveStudentCohortYear(Student $student, int $fallbackYear): int
    {
        if ($student->cohort_year !== null && (int) $student->cohort_year >= 1990) {
            return (int) $student->cohort_year;
        }

        if (filled($student->entry_period_code) && preg_match('/^(\d{4})/', (string) $student->entry_period_code, $m) === 1) {
            return (int) $m[1];
        }

        if ($student->relationLoaded('entryPeriod') && $student->entryPeriod instanceof AcademicPeriod) {
            if (preg_match('/^(\d{4})/', (string) $student->entryPeriod->code, $m) === 1) {
                return (int) $m[1];
            }
        }

        return $fallbackYear;
    }

    /**
     * @return array{0: float, 1: string}
     */
    private function computePercentageDelta(int $current, int $previous): array
    {
        if ($previous === 0) {
            if ($current === 0) {
                return [0.0, 'flat'];
            }

            return [100.0, 'up'];
        }

        $pct = round((($current - $previous) / $previous) * 100, 1);
        $dir = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : 'flat');

        return [$pct, $dir];
    }

    private function formatCommaDecimal(float $value, int $decimals): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    private function formatPercentComparison(float $diffPct, string $direction, ?string $periodName): string
    {
        if (blank($periodName)) {
            return __('academic_dashboard.kpi.no_comparison');
        }

        $formattedAbs = $this->formatCommaDecimal(abs($diffPct), 1);
        $delta = match ($direction) {
            'up' => __('academic_dashboard.kpi.pct_up', ['value' => $formattedAbs]),
            'down' => __('academic_dashboard.kpi.pct_down', ['value' => $formattedAbs]),
            default => __('academic_dashboard.kpi.pct_flat'),
        };

        return __('academic_dashboard.kpi.vs_prev_period', [
            'delta' => $delta,
            'period' => $periodName,
        ]);
    }

    private function formatPointsComparison(float $diffAbs, string $direction, ?string $periodName): string
    {
        if (blank($periodName)) {
            return __('academic_dashboard.kpi.no_comparison');
        }

        $formattedAbs = $this->formatCommaDecimal(abs($diffAbs), 2);
        $delta = match ($direction) {
            'up' => __('academic_dashboard.kpi.pts_up', ['value' => $formattedAbs]),
            'down' => __('academic_dashboard.kpi.pts_down', ['value' => $formattedAbs]),
            default => __('academic_dashboard.kpi.pts_flat'),
        };

        return __('academic_dashboard.kpi.vs_prev_period', [
            'delta' => $delta,
            'period' => $periodName,
        ]);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function emptyKpiSummary(): array
    {
        return [
            'active_students' => [
                'label' => __('academic_dashboard.kpi.active_students'),
                'value' => 0,
                'formatted_value' => '0',
                'previous_value' => 0,
                'diff_pct' => 0.0,
                'direction' => 'flat',
                'comparison_period' => null,
                'comparison_text' => __('academic_dashboard.kpi.no_comparison'),
            ],
            'avg_ips' => [
                'label' => __('academic_dashboard.kpi.avg_ips'),
                'value' => 0.0,
                'formatted_value' => '0,00',
                'previous_value' => 0.0,
                'diff_abs' => 0.0,
                'formatted_diff' => '0,00',
                'direction' => 'flat',
                'comparison_period' => null,
                'comparison_text' => __('academic_dashboard.kpi.no_comparison'),
            ],
            'new_students' => [
                'label' => __('academic_dashboard.kpi.new_students'),
                'value' => 0,
                'formatted_value' => '0',
                'previous_value' => 0,
                'diff_pct' => 0.0,
                'direction' => 'flat',
                'comparison_period' => null,
                'comparison_text' => __('academic_dashboard.kpi.no_comparison'),
            ],
            'graduates' => [
                'label' => __('academic_dashboard.kpi.graduates'),
                'value' => 0,
                'formatted_value' => '0',
                'previous_value' => 0,
                'diff_pct' => 0.0,
                'direction' => 'flat',
                'comparison_period' => null,
                'comparison_text' => __('academic_dashboard.kpi.no_comparison'),
            ],
        ];
    }

    /**
     * @param  list<array<string, int|string>>  $buckets
     * @return list<array<string, mixed>>
     */
    private function buildCohortChartDatasets(array $buckets): array
    {
        $series = [
            'aktif' => __('academic_dashboard.status.aktif'),
            'cuti' => __('academic_dashboard.status.cuti'),
            'double_degree' => __('academic_dashboard.status.double_degree'),
            'kampus_merdeka' => __('academic_dashboard.status.kampus_merdeka'),
            'non_aktif' => __('academic_dashboard.status.non_aktif'),
            'menunggu_ukom' => __('academic_dashboard.status.menunggu_ukom'),
            'tanpa_akm' => __('academic_dashboard.status.tanpa_akm'),
        ];

        $datasets = [];
        foreach ($series as $key => $label) {
            $datasets[] = [
                'label' => $label,
                'data' => array_map(static fn (array $b): int => (int) ($b[$key] ?? 0), $buckets),
                'backgroundColor' => self::PALETTE[$key],
                'borderWidth' => 0,
                'borderRadius' => 2,
                'barThickness' => 28,
                'maxBarThickness' => 32,
            ];
        }

        return $datasets;
    }

    /**
     * @param  list<array<string, int|string>>  $items
     * @return list<array<string, mixed>>
     */
    private function buildUnitChartDatasets(array $items): array
    {
        $series = [
            'a' => [__('academic_dashboard.status.code_a'), self::PALETTE['aktif']],
            'c' => [__('academic_dashboard.status.code_c'), self::PALETTE['cuti']],
            'g' => [__('academic_dashboard.status.code_g'), self::PALETTE['double_degree']],
            'km' => [__('academic_dashboard.status.code_km'), self::PALETTE['kampus_merdeka']],
            'n' => [__('academic_dashboard.status.code_n'), self::PALETTE['non_aktif']],
            'u' => [__('academic_dashboard.status.code_u'), self::PALETTE['menunggu_ukom']],
        ];

        $datasets = [];
        foreach ($series as $key => [$label, $color]) {
            $datasets[] = [
                'label' => $label,
                'data' => array_map(static fn (array $item): int => (int) ($item[$key] ?? 0), $items),
                'backgroundColor' => $color,
                'borderWidth' => 0,
                'borderRadius' => 2,
                'barThickness' => 28,
                'maxBarThickness' => 32,
            ];
        }

        return $datasets;
    }

    /**
     * @param  list<array<string, int|string>>  $items
     * @return list<array<string, mixed>>
     */
    private function buildNewStudentsChartDatasets(array $items): array
    {
        $series = [
            'pdb' => [__('academic_dashboard.tables.new_students.pdb'), self::PALETTE['pdb']],
            'rpl' => [__('academic_dashboard.tables.new_students.rpl'), self::PALETTE['rpl']],
            'other' => [__('academic_dashboard.tables.new_students.other'), self::PALETTE['other']],
        ];

        $datasets = [];
        foreach ($series as $key => [$label, $color]) {
            $datasets[] = [
                'label' => $label,
                'data' => array_map(static fn (array $item): int => (int) ($item[$key] ?? 0), $items),
                'backgroundColor' => $color,
                'borderWidth' => 0,
                'borderRadius' => 2,
                'barThickness' => 28,
                'maxBarThickness' => 32,
            ];
        }

        return $datasets;
    }

    /**
     * @param  list<array{label: string, count: int}>  $items
     * @return list<array<string, mixed>>
     */
    private function buildGraduatesChartDatasets(array $items): array
    {
        return [
            [
                'label' => __('academic_dashboard.charts.graduate_series'),
                'data' => array_map(static fn (array $item): int => (int) $item['count'], $items),
                'backgroundColor' => self::PALETTE['graduates'],
                'borderWidth' => 0,
                'borderRadius' => 4,
                'barThickness' => 28,
                'maxBarThickness' => 32,
            ],
        ];
    }

    /**
     * @return array<string, int|float>
     */
    private function emptyAkmUnitAccumulator(): array
    {
        return [
            'total' => 0,
            'a' => 0,
            'c' => 0,
            'g' => 0,
            'km' => 0,
            'n' => 0,
            'u' => 0,
            'non_akm' => 0,
            'sks_sum' => 0,
            'sks_cnt' => 0,
            'ips_sum' => 0.0,
            'ips_cnt' => 0,
            'ipk_sum' => 0.0,
            'ipk_cnt' => 0,
        ];
    }

    /**
     * @param  array<string, int|float>  $target
     * @param  array<string, int|float>  $source
     */
    private function mergeAkmUnitAccumulator(array &$target, array $source): void
    {
        foreach (['total', 'a', 'c', 'g', 'km', 'n', 'u', 'non_akm', 'sks_sum', 'sks_cnt'] as $intKey) {
            $target[$intKey] += (int) $source[$intKey];
        }
        foreach (['ips_sum', 'ipk_sum'] as $floatKey) {
            $target[$floatKey] += (float) $source[$floatKey];
        }
        foreach (['ips_cnt', 'ipk_cnt'] as $cntKey) {
            $target[$cntKey] += (int) $source[$cntKey];
        }
    }

    /**
     * @param  array<string, int|float>  $acc
     * @return array<string, mixed>
     */
    private function formatAkmUnitRow(string $key, int $level, string $label, array $acc): array
    {
        $avgSks = $acc['sks_cnt'] > 0 ? (int) round($acc['sks_sum'] / $acc['sks_cnt']) : 0;
        $avgIps = $acc['ips_cnt'] > 0 ? round($acc['ips_sum'] / $acc['ips_cnt'], 2) : 0.0;
        $avgIpk = $acc['ipk_cnt'] > 0 ? round($acc['ipk_sum'] / $acc['ipk_cnt'], 2) : 0.0;

        return [
            'key' => $key,
            'level' => $level,
            'unit_label' => $label,
            'total' => (int) $acc['total'],
            'a' => (int) $acc['a'],
            'c' => (int) $acc['c'],
            'g' => (int) $acc['g'],
            'km' => (int) $acc['km'],
            'n' => (int) $acc['n'],
            'u' => (int) $acc['u'],
            'non_akm' => (int) $acc['non_akm'],
            'avg_sks' => $avgSks,
            'avg_ips' => $this->formatCommaDecimal($avgIps, 2),
            'avg_ipk' => $this->formatCommaDecimal($avgIpk, 2),
        ];
    }

    /**
     * @return array{total: int, pdb: int, rpl: int, other: int, male: int, female: int}
     */
    private function emptyNewStudentAccumulator(): array
    {
        return [
            'total' => 0,
            'pdb' => 0,
            'rpl' => 0,
            'other' => 0,
            'male' => 0,
            'female' => 0,
        ];
    }

    /**
     * @param  array{total: int, pdb: int, rpl: int, other: int, male: int, female: int}  $target
     * @param  array{total: int, pdb: int, rpl: int, other: int, male: int, female: int}  $source
     */
    private function mergeNewStudentAccumulator(array &$target, array $source): void
    {
        foreach (['total', 'pdb', 'rpl', 'other', 'male', 'female'] as $key) {
            $target[$key] += (int) $source[$key];
        }
    }

    /**
     * Format a graduate hierarchy row computing min/avg/max IPK & avg study years strictly over actual graduates.
     *
     * @param  list<array{gpa: ?float, study_years: ?float}>  $pool
     * @return array<string, mixed>
     */
    private function formatGraduateRow(string $key, int $level, string $label, array $pool): array
    {
        $count = count($pool);
        $gpas = array_values(array_filter(
            array_map(static fn (array $g): ?float => $g['gpa'], $pool),
            static fn (?float $v): bool => $v !== null && $v > 0,
        ));
        $years = array_values(array_filter(
            array_map(static fn (array $g): ?float => $g['study_years'], $pool),
            static fn (?float $v): bool => $v !== null && $v > 0,
        ));

        $gpaMin = $gpas !== [] ? min($gpas) : null;
        $gpaMax = $gpas !== [] ? max($gpas) : null;
        $gpaAvg = $gpas !== [] ? round(array_sum($gpas) / count($gpas), 2) : null;
        $avgYears = $years !== [] ? round(array_sum($years) / count($years), 1) : null;

        return [
            'key' => $key,
            'level' => $level,
            'unit_label' => $label,
            'graduate_count' => $count,
            'gpa_min_raw' => $gpaMin,
            'gpa_avg_raw' => $gpaAvg,
            'gpa_max_raw' => $gpaMax,
            'avg_study_years_raw' => $avgYears,
            'gpa_min' => $gpaMin !== null ? $this->formatCommaDecimal($gpaMin, 2) : '-',
            'gpa_avg' => $gpaAvg !== null ? $this->formatCommaDecimal($gpaAvg, 2) : '-',
            'gpa_max' => $gpaMax !== null ? $this->formatCommaDecimal($gpaMax, 2) : '-',
            'avg_study_years' => $avgYears !== null ? $this->formatCommaDecimal($avgYears, 1) : '-',
        ];
    }
}
