<?php

namespace App\Services\Academic;

use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\StudyPlanStatus;
use App\Filament\Academic\Pages\Monitoring\KrsPreparationMonitoringPage;
use App\Filament\Academic\Pages\SemesterStatusPage;
use App\Filament\Academic\Pages\StudyProgramSettings\ListStudyProgramSettings;
use App\Filament\Academic\Pages\StudyProgramSettings\ViewStudyProgramSetting;
use App\Filament\Academic\Resources\AcademicAdvisors\AcademicAdvisorResource;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudyProgramCurricula\StudyProgramCurriculumResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\KrsMonitoringSnapshot;
use App\Models\Academic\KrsMonitoringSnapshotItem;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyPlan;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Settings\CampusSettings;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Read-only computation, native table query, HTML cell formatter, and 4-tab modal payload service
 * for SIM Akademik (/academic) Monitoring > Persiapan KRS (/academic/monitoring-krs).
 *
 * All methods are public, guard optional tables/columns with Schema::hasTable/hasColumn for
 * SQLite + MySQL parity, and produce Blade-ready payloads (zero @php in Blade).
 */
class KrsPreparationMonitoringService
{
    public const CONCLUSION_READY = 'ready';

    public const CONCLUSION_WARNING = 'warning';

    public const CONCLUSION_NOT_READY = 'not_ready';

    /**
     * Per-request cache of computed row metrics keyed by "{periodId}:{prevPeriodId}:{prodiId}".
     *
     * @var array<string, array<string, mixed>>
     */
    private array $rowMetricsCache = [];

    /**
     * Per-request cache of preloaded period datasets keyed by "{periodId}:{prevPeriodId}".
     *
     * @var array<string, array<string, mixed>>
     */
    private array $periodDatasetCache = [];

    public function __construct(
        public readonly StudyProgramSettingService $unitSettingService,
    ) {}

    /**
     * Exact 2 sequential refresh step labels for the Perbarui Data modal.
     *
     * @return list<string>
     */
    public static function refreshSteps(): array
    {
        return [
            __('krs_preparation.refresh_modal.steps.0'),
            __('krs_preparation.refresh_modal.steps.1'),
        ];
    }

    /**
     * Retrieve the latest persisted KRS preparation snapshot for a given academic period, if present.
     */
    public function getLatestSnapshot(int $academicPeriodId): ?KrsMonitoringSnapshot
    {
        if ($academicPeriodId <= 0 || ! Schema::hasTable('krs_monitoring_snapshots')) {
            return null;
        }

        return KrsMonitoringSnapshot::query()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->orderByDesc('computed_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Execute one step (0 or 1) of the 2-step Livewire refresh workflow, returning updated lightweight context.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function computeStep(int $academicPeriodId, int $stepIndex, array $context = []): array
    {
        $stepStartMs = (int) round(microtime(true) * 1000);
        $stepTimings = is_array($context['step_timings_ms'] ?? null) ? $context['step_timings_ms'] : [];

        if ($stepIndex === 0) {
            $this->rowMetricsCache = [];
            $this->periodDatasetCache = [];

            $prevPeriodId = $academicPeriodId > 0
                ? $this->resolvePreviousComparablePeriodId($academicPeriodId)
                : null;

            $programs = Schema::hasTable('ref_study_programs')
                ? StudyProgram::query()
                    ->withoutUnitScope()
                    ->with('faculty')
                    ->where('is_active', true)
                    ->orderBy('faculty_id')
                    ->orderBy('name')
                    ->get()
                : collect();

            foreach ($programs as $prodi) {
                $this->buildRowMetrics($prodi, $academicPeriodId, $prevPeriodId);
            }

            $context['prodi_count'] = $programs->count();
        } elseif ($stepIndex === 1) {
            $stepElapsed = max(1, (int) round(microtime(true) * 1000) - $stepStartMs);
            $stepTimings[$stepIndex] = $stepElapsed;

            $userId = is_numeric($context['computed_by'] ?? null) ? (int) $context['computed_by'] : null;
            $userName = filled($context['computed_by_name'] ?? null) ? (string) $context['computed_by_name'] : null;

            $snapshot = $this->computeAndStoreSnapshot($academicPeriodId, $userId, $userName, $stepTimings);

            $context['snapshot_id'] = (int) $snapshot->getKey();
            $context['duration_ms'] = (int) $snapshot->duration_ms;
            $context['step_timings_ms'] = $stepTimings;
            $context['last_step_duration_ms'] = $stepElapsed;

            return $context;
        }

        $stepElapsed = max(1, (int) round(microtime(true) * 1000) - $stepStartMs);
        $stepTimings[$stepIndex] = $stepElapsed;
        $context['step_timings_ms'] = $stepTimings;
        $context['last_step_duration_ms'] = $stepElapsed;

        return $context;
    }

    /**
     * Compute live metrics & 4-tab detail payloads for all active study programs and persist them
     * atomically into krs_monitoring_snapshots and krs_monitoring_snapshot_items.
     *
     * @param  array<int, int>  $stepTimingsMs
     */
    public function computeAndStoreSnapshot(
        int $academicPeriodId,
        ?int $userId = null,
        ?string $userName = null,
        array $stepTimingsMs = [],
    ): KrsMonitoringSnapshot {
        $startedAtMs = (int) round(microtime(true) * 1000);
        $this->rowMetricsCache = [];
        $this->periodDatasetCache = [];

        $prevPeriodId = $academicPeriodId > 0
            ? $this->resolvePreviousComparablePeriodId($academicPeriodId)
            : null;

        $programs = Schema::hasTable('ref_study_programs')
            ? StudyProgram::query()
                ->withoutUnitScope()
                ->with('faculty')
                ->where('is_active', true)
                ->orderBy('faculty_id')
                ->orderBy('name')
                ->get()
            : collect();

        $computedRows = [];
        $sumScore = 0.0;
        $readyCount = 0;
        $lessReadyCount = 0;
        $notReadyCount = 0;

        foreach ($programs as $prodi) {
            $pid = (int) $prodi->getKey();
            $rowMetrics = $this->buildRowMetrics($prodi, $academicPeriodId, $prevPeriodId);
            $detailPayload = $this->buildDetailPayload($pid, $academicPeriodId, $prevPeriodId);

            $sumScore += (float) $rowMetrics['readiness_score'];
            $conclusionKey = (string) $rowMetrics['conclusion_key'];

            if ($conclusionKey === self::CONCLUSION_READY) {
                $readyCount++;
            } elseif ($conclusionKey === self::CONCLUSION_WARNING) {
                $lessReadyCount++;
            } else {
                $notReadyCount++;
            }

            $computedRows[$pid] = [
                'row_metrics' => $rowMetrics,
                'detail_payload' => $detailPayload,
            ];
        }

        $totalProdi = count($computedRows);
        $avgReadiness = $totalProdi > 0 ? round($sumScore / $totalProdi, 2) : 0.0;

        $now = now();
        $summaryPreview = $this->assembleSummaryNarrative(
            academicPeriodId: $academicPeriodId,
            rows: array_map(static fn (array $item): array => $item['row_metrics'], $computedRows),
            timestampLabel: $now->copy()->locale(app()->getLocale())->translatedFormat('j M Y, H:i'),
        );

        $computedDuration = $stepTimingsMs !== []
            ? max(1, (int) array_sum($stepTimingsMs))
            : max(1, (int) round(microtime(true) * 1000) - $startedAtMs);

        if ($userId === null && Auth::user() instanceof User) {
            $userId = (int) Auth::user()->getKey();
        }
        if (blank($userName) && Auth::user() instanceof User) {
            $userName = (string) Auth::user()->name;
        }

        /** @var KrsMonitoringSnapshot $snapshot */
        $snapshot = DB::transaction(static function () use (
            $academicPeriodId,
            $now,
            $userId,
            $userName,
            $computedDuration,
            $totalProdi,
            $readyCount,
            $lessReadyCount,
            $notReadyCount,
            $avgReadiness,
            $summaryPreview,
            $computedRows,
        ): KrsMonitoringSnapshot {
            $snap = KrsMonitoringSnapshot::query()->updateOrCreate(
                ['ref_academic_period_id' => $academicPeriodId],
                [
                    'computed_at' => $now,
                    'computed_by' => $userId,
                    'computed_by_name' => $userName ?: __('krs_preparation.system_user'),
                    'duration_ms' => $computedDuration,
                    'total_prodi_count' => $totalProdi,
                    'ready_count' => $readyCount,
                    'less_ready_count' => $lessReadyCount,
                    'not_ready_count' => $notReadyCount,
                    'avg_readiness_score' => $avgReadiness,
                    'summary_payload' => [
                        'conditions' => $summaryPreview['conditions'],
                        'attention_items' => $summaryPreview['attention_items'],
                        'recommendations' => $summaryPreview['recommendations'],
                        'copy_text' => $summaryPreview['copy_text'],
                    ],
                ],
            );

            KrsMonitoringSnapshotItem::query()
                ->where('krs_monitoring_snapshot_id', $snap->getKey())
                ->delete();

            foreach ($computedRows as $prodiId => $payload) {
                KrsMonitoringSnapshotItem::query()->create([
                    'krs_monitoring_snapshot_id' => (int) $snap->getKey(),
                    'study_program_id' => (int) $prodiId,
                    'row_metrics' => $payload['row_metrics'],
                    'detail_payload' => $payload['detail_payload'],
                    'computed_at' => $now,
                ]);
            }

            return $snap;
        });

        return $snapshot;
    }

    /**
     * Build selectable academic period options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return [];
        }

        return $this->unitSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default academic period ID (active regular first, else latest regular, else latest).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return null;
        }

        $activeRegular = AcademicPeriod::query()
            ->where('is_active', true)
            ->whereIn('semester_type', [SemesterType::Odd->value, SemesterType::Even->value])
            ->orderByDesc('code')
            ->value('id');

        if ($activeRegular !== null) {
            return (int) $activeRegular;
        }

        $activeAny = AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->value('id');

        if ($activeAny !== null) {
            return (int) $activeAny;
        }

        $latestRegular = AcademicPeriod::query()
            ->whereIn('semester_type', [SemesterType::Odd->value, SemesterType::Even->value])
            ->orderByDesc('code')
            ->value('id');

        if ($latestRegular !== null) {
            return (int) $latestRegular;
        }

        $latest = AcademicPeriod::query()->orderByDesc('code')->value('id');

        return $latest !== null ? (int) $latest : null;
    }

    /**
     * Resolve the previous comparable regular academic period ID for "vs periode lalu" comparisons.
     */
    public function resolvePreviousComparablePeriodId(int $academicPeriodId): ?int
    {
        if ($academicPeriodId <= 0 || ! Schema::hasTable('ref_academic_periods')) {
            return null;
        }

        $current = AcademicPeriod::query()->find($academicPeriodId);
        if (! $current instanceof AcademicPeriod) {
            return null;
        }

        $previousRegular = AcademicPeriod::query()
            ->where('code', '<', (string) $current->code)
            ->whereIn('semester_type', [SemesterType::Odd->value, SemesterType::Even->value])
            ->orderByDesc('code')
            ->value('id');

        if ($previousRegular !== null) {
            return (int) $previousRegular;
        }

        $previousAny = AcademicPeriod::query()
            ->where('code', '<', (string) $current->code)
            ->orderByDesc('code')
            ->value('id');

        return $previousAny !== null ? (int) $previousAny : null;
    }

    /**
     * Build selectable education level (Jenjang) filter options from ref_education_levels.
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

        $hasHigherEdCol = Schema::hasColumn('ref_education_levels', 'is_higher_education');

        $levels = RefEducationLevel::query()
            ->when(
                $hasHigherEdCol && $usedDegreeCodes !== [],
                static fn ($q) => $q->where(static function ($sub) use ($usedDegreeCodes): void {
                    $sub->where('is_higher_education', true)
                        ->orWhereIn(DB::raw('UPPER(code)'), $usedDegreeCodes);
                }),
                static fn ($q) => $hasHigherEdCol ? $q->where('is_higher_education', true) : $q,
            )
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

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
     * Build conclusion filter options matching the single authoritative resolveConclusion() rule.
     *
     * @return array<string, string>
     */
    public function getConclusionFilterOptions(): array
    {
        return [
            self::CONCLUSION_READY => __('krs_preparation.conclusions.ready'),
            self::CONCLUSION_WARNING => __('krs_preparation.conclusions.warning'),
            self::CONCLUSION_NOT_READY => __('krs_preparation.conclusions.not_ready'),
        ];
    }

    /**
     * Single authoritative readiness-score conclusion resolver used across KPI, filters, table, and modal.
     *
     * @return array{key: string, label: string, color: string}
     */
    public function resolveConclusion(float $score): array
    {
        if ($score >= 80.0) {
            return [
                'key' => self::CONCLUSION_READY,
                'label' => __('krs_preparation.conclusions.ready'),
                'color' => 'success',
            ];
        }

        if ($score >= 60.0) {
            return [
                'key' => self::CONCLUSION_WARNING,
                'label' => __('krs_preparation.conclusions.warning'),
                'color' => 'warning',
            ];
        }

        return [
            'key' => self::CONCLUSION_NOT_READY,
            'label' => __('krs_preparation.conclusions.not_ready'),
            'color' => 'danger',
        ];
    }

    /**
     * Resolve semantic Filament color for percentage badges (< 60 danger, 60..79.9 warning, >= 80 success).
     */
    public function resolvePercentColor(float $pct): string
    {
        if ($pct >= 80.0) {
            return 'success';
        }

        if ($pct >= 60.0) {
            return 'warning';
        }

        return 'danger';
    }

    /**
     * Build summary KPI banner stats computed live from scoped study programs.
     *
     * @return array<string, mixed>
     */
    public function buildSummaryStats(
        int $academicPeriodId,
        ?int $educationLevelId,
        ?string $conclusionFilter,
    ): array {
        $period = $academicPeriodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;
        $prevPeriodId = $academicPeriodId > 0
            ? $this->resolvePreviousComparablePeriodId($academicPeriodId)
            : null;

        $programs = $this->getScopedPrograms($educationLevelId);

        $sumScore = 0.0;
        $totalCount = 0;
        $readyCount = 0;
        $lessReadyCount = 0;
        $notReadyCount = 0;

        foreach ($programs as $prodi) {
            $metrics = $this->buildRowMetrics($prodi, $academicPeriodId, $prevPeriodId);
            $key = (string) $metrics['conclusion_key'];

            if (filled($conclusionFilter) && $key !== $conclusionFilter) {
                continue;
            }

            $totalCount++;
            $sumScore += (float) $metrics['readiness_score'];

            if ($key === self::CONCLUSION_READY) {
                $readyCount++;
            } elseif ($key === self::CONCLUSION_WARNING) {
                $lessReadyCount++;
            } else {
                $notReadyCount++;
            }
        }

        $avgReadiness = $totalCount > 0 ? round($sumScore / $totalCount, 1) : 0.0;
        $snapshot = $this->getLatestSnapshot($academicPeriodId);
        $dataAt = $snapshot?->computed_at ?? now();

        return [
            'period_code' => $period?->code ?: '-',
            'period_name' => $period?->name ?: '-',
            'data_timestamp' => $dataAt->copy()->locale(app()->getLocale())->translatedFormat('j M Y, H:i'),
            'has_snapshot' => $snapshot instanceof KrsMonitoringSnapshot,
            'progress_pct' => $this->formatPercent($avgReadiness),
            'progress_value' => $avgReadiness,
            'total_prodi_count' => $totalCount,
            'ready_count' => $readyCount,
            'less_ready_count' => $lessReadyCount,
            'not_ready_count' => $notReadyCount,
        ];
    }

    /**
     * Build the SQLite + MySQL compatible Eloquent query for the native Filament 5 grouped Table.
     *
     * @return Builder<StudyProgram>
     */
    public function buildTableQuery(
        int $academicPeriodId,
        ?int $educationLevelId,
        ?string $conclusionFilter,
    ): Builder {
        $query = StudyProgram::query()
            ->leftJoin('ref_faculties', 'ref_faculties.id', '=', 'ref_study_programs.faculty_id')
            ->select([
                'ref_study_programs.*',
                DB::raw("COALESCE(ref_faculties.name, '') as faculty_group_name"),
            ])
            ->where('ref_study_programs.is_active', true);

        $this->applyEducationLevelFilter($query, $educationLevelId);

        if (filled($conclusionFilter)) {
            $prevPeriodId = $academicPeriodId > 0
                ? $this->resolvePreviousComparablePeriodId($academicPeriodId)
                : null;

            $matchingIds = [];
            foreach ($this->getScopedPrograms($educationLevelId) as $prodi) {
                $metrics = $this->buildRowMetrics($prodi, $academicPeriodId, $prevPeriodId);
                if ((string) $metrics['conclusion_key'] === $conclusionFilter) {
                    $matchingIds[] = (int) $prodi->getKey();
                }
            }

            if ($matchingIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('ref_study_programs.id', $matchingIds);
            }
        }

        return $query
            ->orderBy('faculty_group_name', 'asc')
            ->orderBy('ref_study_programs.name', 'asc');
    }

    /**
     * Compute structured metrics for all 11 columns for a single RefStudyProgram and period.
     *
     * @return array<string, mixed>
     */
    public function buildRowMetrics(
        StudyProgram $prodi,
        int $academicPeriodId,
        ?int $prevPeriodId = null,
    ): array {
        $prodiId = (int) $prodi->getKey();
        $resolvedPrevId = $prevPeriodId ?? ($academicPeriodId > 0 ? $this->resolvePreviousComparablePeriodId($academicPeriodId) : null);
        $cacheKey = sprintf('%d:%d:%d', $academicPeriodId, (int) ($resolvedPrevId ?? 0), $prodiId);

        if (isset($this->rowMetricsCache[$cacheKey])) {
            return $this->rowMetricsCache[$cacheKey];
        }

        $dataset = $this->getPeriodDataset($academicPeriodId, $resolvedPrevId);

        // Column 1: Prodi label & code
        $prodiLabel = $this->formatProgramLabel($prodi);
        $prodiCode = filled($prodi->code) ? (string) $prodi->code : '-';

        // Column 2: Classes current vs previous
        $currClassesRows = $dataset['current_classes_by_prodi'][$prodiId] ?? [];
        $currentClasses = count($currClassesRows);
        $prevClasses = (int) ($dataset['prev_class_counts'][$prodiId] ?? 0);

        if ($prevClasses > 0) {
            $classRatioPct = round(($currentClasses / $prevClasses) * 100.0, 1);
            $classScorePct = min(100.0, $classRatioPct);
        } else {
            $classRatioPct = $currentClasses > 0 ? 100.0 : 0.0;
            $classScorePct = $classRatioPct;
        }

        // Column 3: Curricula (class vs active students)
        $classCurriculaList = [];
        $classesWithLecturer = 0;
        $totalClassCapacity = 0;
        $fullClasses = 0;
        $classSystemNamesMap = [];

        foreach ($currClassesRows as $cls) {
            $year = trim((string) ($cls['curriculum_year'] ?? ''));
            if ($year !== '') {
                $classCurriculaList[$year] = $year;
            }
            if ((bool) ($cls['has_lecturer'] ?? false)) {
                $classesWithLecturer++;
            }
            $cap = (int) ($cls['capacity'] ?? 0);
            $enrolled = (int) ($cls['enrolled_count'] ?? 0);
            $totalClassCapacity += $cap;
            if ($cap > 0 && $enrolled >= $cap) {
                $fullClasses++;
            }
            foreach ((array) ($cls['study_systems'] ?? []) as $sysName) {
                $cleanSys = trim((string) $sysName);
                if ($cleanSys !== '') {
                    $classSystemNamesMap[$cleanSys] = $cleanSys;
                }
            }
        }

        ksort($classCurriculaList);
        $classCurriculaValues = array_values($classCurriculaList);

        ksort($classSystemNamesMap);
        $classStudySystemsList = array_values($classSystemNamesMap);

        // Students & AKM
        $activeStudents = $dataset['active_students_by_prodi'][$prodiId] ?? [];
        $akmRecords = $dataset['akm_by_prodi'][$prodiId] ?? [];

        $activeStudentCurriculaMap = [];
        $studentStudySystemsMap = [];
        $activeStudentIdsMap = [];

        foreach ($activeStudents as $st) {
            $sid = (int) $st['id'];
            $activeStudentIdsMap[$sid] = $st;

            $cy = trim((string) ($st['curriculum_year'] ?? ''));
            if ($cy !== '') {
                $activeStudentCurriculaMap[$cy] = $cy;
            }
            $sys = trim((string) ($st['study_system'] ?? ''));
            if ($sys !== '') {
                $studentStudySystemsMap[$sys] = $sys;
            }
        }

        // Also include curricula/systems of students who have AKM in this period
        $akmTotal = 0;
        $akmActive = 0;
        $akmInactive = 0;
        $akmLeave = 0;
        $akmStudentIdsMap = [];
        $activeWithAkm = 0;

        foreach ($akmRecords as $akm) {
            $akmTotal++;
            $sid = (int) $akm['student_id'];
            $akmStudentIdsMap[$sid] = $akm;

            if (isset($activeStudentIdsMap[$sid])) {
                $activeWithAkm++;
            }

            $slug = (string) ($akm['status_slug'] ?? StudentSemesterStatus::STATUS_INACTIVE);
            if ($slug === StudentSemesterStatus::STATUS_ACTIVE) {
                $akmActive++;
            } elseif ($slug === StudentSemesterStatus::STATUS_LEAVE) {
                $akmLeave++;
            } else {
                $akmInactive++;
            }

            $cy = trim((string) ($akm['curriculum_year'] ?? ''));
            if ($cy !== '') {
                $activeStudentCurriculaMap[$cy] = $cy;
            }
            $sys = trim((string) ($akm['study_system'] ?? ''));
            if ($sys !== '') {
                $studentStudySystemsMap[$sys] = $sys;
            }
        }

        ksort($activeStudentCurriculaMap);
        $activeStudentCurriculaValues = array_values($activeStudentCurriculaMap);

        ksort($studentStudySystemsMap);
        $studentStudySystemsList = array_values($studentStudySystemsMap);

        $activeStudentsCount = count($activeStudents);
        $activeWithoutAkm = max(0, $activeStudentsCount - $activeWithAkm);

        // Curriculum alignment score (weight 15%)
        $matchedCurricula = array_values(array_intersect($classCurriculaValues, $activeStudentCurriculaValues));
        $unmatchedStudentCurricula = array_values(array_diff($activeStudentCurriculaValues, $classCurriculaValues));
        $unmatchedClassCurricula = array_values(array_diff($classCurriculaValues, $activeStudentCurriculaValues));
        $unionCurricula = array_values(array_unique(array_merge($classCurriculaValues, $activeStudentCurriculaValues)));

        $curriculumMatchedCount = count($matchedCurricula);
        $curriculumTotalCount = count($unionCurricula);
        $curriculumScorePct = $curriculumTotalCount > 0
            ? round(($curriculumMatchedCount / $curriculumTotalCount) * 100.0, 1)
            : 0.0;

        // Study systems mismatch
        $unmatchedStudentStudySystems = array_values(array_diff($studentStudySystemsList, $classStudySystemsList));

        // Column 4: Setting Buka KRS
        $setting = $dataset['unit_settings'][$prodiId] ?? null;
        $krsIsOpen = (bool) ($setting['is_krs_open'] ?? false);
        $krsStartDate = $setting['krs_start_date'] ?? null;
        $krsEndDate = $setting['krs_end_date'] ?? null;
        $krsOpenScorePct = $krsIsOpen ? 100.0 : 0.0;

        // Scoped student pool for payment, advisor, and KRS execution metrics
        $scopedStudentIds = $akmTotal > 0
            ? array_keys($akmStudentIdsMap)
            : array_keys($activeStudentIdsMap);
        $scopedTotal = count($scopedStudentIds);

        $unpaidBillStudents = $dataset['unpaid_bill_student_ids'];
        $unpaidInvoiceStudents = $dataset['unpaid_krs_invoice_student_ids'];
        $enrolledStatusByStudent = $dataset['enrolled_status_by_student'];
        $studyPlanStatusByStudent = $dataset['study_plan_status_by_student'];

        $paymentCompliant = 0;
        $blockedFinance = 0;
        $blockedAcademic = 0;
        $advisorAssigned = 0;
        $advisorLoads = [];
        $krsFilled = 0;
        $krsSubmitted = 0;
        $krsApproved = 0;

        foreach ($scopedStudentIds as $sid) {
            $akm = $akmStudentIdsMap[$sid] ?? null;
            $st = $activeStudentIdsMap[$sid] ?? ($dataset['all_students_lookup'][$sid] ?? null);

            $isHeldFinance = (bool) ($akm['is_held_finance'] ?? false)
                || isset($unpaidBillStudents[$sid])
                || isset($unpaidInvoiceStudents[$sid]);

            if ($isHeldFinance) {
                $blockedFinance++;
            } else {
                $paymentCompliant++;
            }

            $isHeldAcademic = (bool) ($akm['is_held_academic'] ?? false)
                || (bool) ($akm['is_exceeding_study_limit'] ?? false);
            if ($isHeldAcademic) {
                $blockedAcademic++;
            }

            $advisorKey = $this->resolveAdvisorKey($akm, $st);
            if ($advisorKey !== null) {
                $advisorAssigned++;
                $advisorLoads[$advisorKey] = ($advisorLoads[$advisorKey] ?? 0) + 1;
            }

            $planStatus = $studyPlanStatusByStudent[$sid] ?? null;
            $enrollStatus = $enrolledStatusByStudent[$sid] ?? null;

            $isApproved = (bool) ($akm['is_krs_approved'] ?? false)
                || (($akm['krs_status'] ?? null) === StudentSemesterStatus::KRS_APPROVED)
                || $planStatus === StudyPlanStatus::Approved->value
                || $enrollStatus === LectureClassEnrollment::KRS_STATUS_APPROVED;

            $isSubmitted = $isApproved
                || (bool) ($akm['is_krs_submitted'] ?? false)
                || (($akm['krs_status'] ?? null) === StudentSemesterStatus::KRS_PENDING)
                || $planStatus === StudyPlanStatus::Submitted->value
                || $enrollStatus !== null;

            $isFilled = $isSubmitted
                || $planStatus !== null
                || ((int) ($akm['semester_credits'] ?? 0) > 0);

            if ($isFilled) {
                $krsFilled++;
            }
            if ($isSubmitted) {
                $krsSubmitted++;
            }
            if ($isApproved) {
                $krsApproved++;
            }
        }

        $paymentTotal = $scopedTotal;
        $paymentPct = $paymentTotal > 0 ? round(($paymentCompliant / $paymentTotal) * 100.0, 1) : 0.0;

        $advisorTotal = $scopedTotal;
        $advisorPct = $advisorTotal > 0 ? round(($advisorAssigned / $advisorTotal) * 100.0, 1) : 0.0;
        $advisorCount = count($advisorLoads);
        $avgStudentsPerAdvisor = $advisorCount > 0 ? round($advisorAssigned / $advisorCount, 1) : 0.0;
        $maxAdvisorLoad = $advisorLoads !== [] ? max($advisorLoads) : 0;

        // Weighted readiness score: Class 45% + Setting buka KRS 20% + Aturan bayar 20% + Kurikulum 15%
        $readinessScore = round(
            ($classScorePct * 0.45)
            + ($krsOpenScorePct * 0.20)
            + ($paymentPct * 0.20)
            + ($curriculumScorePct * 0.15),
            1,
        );

        $conclusion = $this->resolveConclusion($readinessScore);

        // Column 11: Concise actionable To Do List chips
        $todoItems = [];
        if (! $krsIsOpen) {
            $todoItems[] = __('krs_preparation.table.todo.open_krs_setting');
        }
        if ($prevClasses > 0 && $currentClasses < $prevClasses) {
            $todoItems[] = __('krs_preparation.table.todo.check_classes_drop', ['diff' => $prevClasses - $currentClasses]);
        } elseif ($currentClasses === 0) {
            $todoItems[] = __('krs_preparation.table.todo.check_classes_empty');
        }
        if ($unmatchedStudentCurricula !== []) {
            $todoItems[] = __('krs_preparation.table.todo.open_curriculum_classes', ['years' => implode(', ', $unmatchedStudentCurricula)]);
        }
        if ($unmatchedClassCurricula !== []) {
            $todoItems[] = __('krs_preparation.table.todo.validate_curriculum', ['years' => implode(', ', $unmatchedClassCurricula)]);
        }
        if ($paymentTotal > 0 && $paymentCompliant < $paymentTotal) {
            $todoItems[] = __('krs_preparation.table.todo.payment_not_compliant', ['pct' => $this->formatPercent($paymentPct)]);
        }
        if ($advisorTotal > 0 && $advisorAssigned < $advisorTotal) {
            $todoItems[] = __('krs_preparation.table.todo.assign_advisor', ['pct' => $this->formatPercent($advisorPct)]);
        }
        if ($activeWithoutAkm > 0) {
            $todoItems[] = __('krs_preparation.table.todo.generate_akm', ['count' => $activeWithoutAkm]);
        }

        $result = [
            'study_program_id' => $prodiId,
            'prodi_label' => $prodiLabel,
            'prodi_code' => $prodiCode,

            'current_classes' => $currentClasses,
            'prev_classes' => $prevClasses,
            'class_ratio_pct' => $classRatioPct,
            'class_score_pct' => $classScorePct,
            'class_badge_color' => $this->resolvePercentColor($classScorePct),
            'classes_with_lecturer' => $classesWithLecturer,
            'classes_without_lecturer' => max(0, $currentClasses - $classesWithLecturer),
            'total_class_capacity' => $totalClassCapacity,
            'full_classes' => $fullClasses,

            'class_curricula' => $classCurriculaValues !== [] ? implode(', ', $classCurriculaValues) : '-',
            'class_curricula_list' => $classCurriculaValues,
            'active_student_curricula' => $activeStudentCurriculaValues !== [] ? implode(', ', $activeStudentCurriculaValues) : '-',
            'active_student_curricula_list' => $activeStudentCurriculaValues,
            'unmatched_student_curricula_list' => $unmatchedStudentCurricula,
            'unmatched_class_curricula_list' => $unmatchedClassCurricula,
            'curriculum_matched_count' => $curriculumMatchedCount,
            'curriculum_total_count' => $curriculumTotalCount,
            'curriculum_score_pct' => $curriculumScorePct,

            'krs_is_open' => $krsIsOpen,
            'krs_start_date' => $krsStartDate,
            'krs_end_date' => $krsEndDate,
            'krs_open_score_pct' => $krsOpenScorePct,

            'akm_total' => $akmTotal,
            'akm_active' => $akmActive,
            'akm_inactive' => $akmInactive,
            'akm_leave' => $akmLeave,
            'active_students_count' => $activeStudentsCount,
            'active_with_akm' => $activeWithAkm,
            'active_without_akm' => $activeWithoutAkm,

            'payment_compliant' => $paymentCompliant,
            'payment_total' => $paymentTotal,
            'payment_pct' => $paymentPct,
            'payment_badge_color' => $this->resolvePercentColor($paymentPct),
            'blocked_finance' => $blockedFinance,
            'blocked_academic' => $blockedAcademic,

            'advisor_assigned' => $advisorAssigned,
            'advisor_total' => $advisorTotal,
            'advisor_pct' => $advisorPct,
            'advisor_badge_color' => $this->resolvePercentColor($advisorPct),
            'advisor_count' => $advisorCount,
            'avg_students_per_advisor' => $avgStudentsPerAdvisor,
            'max_advisor_load' => $maxAdvisorLoad,

            'study_systems' => $classStudySystemsList !== [] ? implode(', ', $classStudySystemsList) : '-',
            'class_study_systems_list' => $classStudySystemsList,
            'unmatched_student_study_systems_list' => $unmatchedStudentStudySystems,

            'scoped_student_total' => $scopedTotal,
            'krs_filled' => $krsFilled,
            'krs_submitted' => $krsSubmitted,
            'krs_approved' => $krsApproved,

            'readiness_score' => $readinessScore,
            'conclusion_key' => $conclusion['key'],
            'conclusion_label' => $conclusion['label'],
            'conclusion_color' => $conclusion['color'],

            'todo_items' => $todoItems,
        ];

        $this->rowMetricsCache[$cacheKey] = $result;

        return $result;
    }

    /**
     * Build the complete 100% view-ready payload for the 4-tab Detail Persiapan KRS modal.
     *
     * @return array<string, mixed>
     */
    public function buildDetailPayload(
        int $studyProgramId,
        int $academicPeriodId,
        ?int $prevPeriodId = null,
    ): array {
        if ($studyProgramId <= 0 || ! Schema::hasTable('ref_study_programs')) {
            return ['found' => false];
        }

        $prodi = StudyProgram::query()->with('faculty')->find($studyProgramId);
        if (! $prodi instanceof StudyProgram) {
            return ['found' => false];
        }

        $period = $academicPeriodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;
        $resolvedPrevId = $prevPeriodId ?? ($academicPeriodId > 0 ? $this->resolvePreviousComparablePeriodId($academicPeriodId) : null);
        $prevPeriod = $resolvedPrevId !== null && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($resolvedPrevId)
            : null;

        $m = $this->buildRowMetrics($prodi, $academicPeriodId, $resolvedPrevId);
        $links = $this->buildDestinationLinks($studyProgramId, $academicPeriodId);

        // Tab 1: Kesiapan — Exact 3 flat groups (NO rowspan) & 10 indicator rows
        $krsOpenPct = (float) $m['krs_open_score_pct'];
        $classScorePct = (float) $m['class_score_pct'];
        $paymentPct = (float) $m['payment_pct'];
        $curriculumPct = (float) $m['curriculum_score_pct'];

        $activeHasAkmPct = (int) $m['active_students_count'] > 0
            ? round(((int) $m['active_with_akm'] / (int) $m['active_students_count']) * 100.0, 1)
            : 0.0;
        $advisorPct = (float) $m['advisor_pct'];
        $classHasLecturerPct = (int) $m['current_classes'] > 0
            ? round(((int) $m['classes_with_lecturer'] / (int) $m['current_classes']) * 100.0, 1)
            : 0.0;
        $advisingAvgPct = round(($activeHasAkmPct + $advisorPct + $classHasLecturerPct) / 3.0, 1);

        $funnelBase = (int) $m['scoped_student_total'];
        $krsFilledPct = $funnelBase > 0 ? round(((int) $m['krs_filled'] / $funnelBase) * 100.0, 1) : 0.0;
        $krsSubmittedPct = $funnelBase > 0 ? round(((int) $m['krs_submitted'] / $funnelBase) * 100.0, 1) : 0.0;
        $krsApprovedPct = $funnelBase > 0 ? round(((int) $m['krs_approved'] / $funnelBase) * 100.0, 1) : 0.0;
        $executionAvgPct = round(($krsFilledPct + $krsSubmittedPct + $krsApprovedPct) / 3.0, 1);

        $kesiapanGroups = [
            [
                'key' => 'preparation',
                'title' => __('krs_preparation.modal.kesiapan.group_preparation'),
                'note' => __('krs_preparation.modal.kesiapan.group_preparation_note'),
                'score_label' => $this->formatPercent((float) $m['readiness_score']),
                'score_color' => (string) $m['conclusion_color'],
                'rows' => [
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_krs_open'),
                        'fulfilled' => $m['krs_is_open'] ? 1 : 0,
                        'total' => 1,
                        'pct_label' => $this->formatPercent($krsOpenPct),
                        'pct_color' => $this->resolvePercentColor($krsOpenPct),
                        'link_label' => __('krs_preparation.modal.links.study_program_setting'),
                        'link_url' => $links['study_program_setting'],
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_classes_vs_prev'),
                        'fulfilled' => (int) $m['current_classes'],
                        'total' => (int) $m['prev_classes'] > 0 ? (int) $m['prev_classes'] : (int) $m['current_classes'],
                        'pct_label' => $this->formatPercent($classScorePct),
                        'pct_color' => $this->resolvePercentColor($classScorePct),
                        'link_label' => __('krs_preparation.modal.links.lecture_classes'),
                        'link_url' => $links['lecture_classes'],
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_payment_rule'),
                        'fulfilled' => (int) $m['payment_compliant'],
                        'total' => (int) $m['payment_total'],
                        'pct_label' => $this->formatPercent($paymentPct),
                        'pct_color' => $this->resolvePercentColor($paymentPct),
                        'link_label' => __('krs_preparation.modal.links.academic_rules_monitoring'),
                        'link_url' => $links['academic_rules_monitoring'],
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_curriculum_match'),
                        'fulfilled' => (int) $m['curriculum_matched_count'],
                        'total' => (int) $m['curriculum_total_count'],
                        'pct_label' => $this->formatPercent($curriculumPct),
                        'pct_color' => $this->resolvePercentColor($curriculumPct),
                        'link_label' => __('krs_preparation.modal.links.student_curriculum'),
                        'link_url' => $links['student_curriculum'],
                    ],
                ],
            ],
            [
                'key' => 'advising',
                'title' => __('krs_preparation.modal.kesiapan.group_advising'),
                'note' => null,
                'score_label' => $this->formatPercent($advisingAvgPct),
                'score_color' => $this->resolvePercentColor($advisingAvgPct),
                'rows' => [
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_active_has_akm'),
                        'fulfilled' => (int) $m['active_with_akm'],
                        'total' => (int) $m['active_students_count'],
                        'pct_label' => $this->formatPercent($activeHasAkmPct),
                        'pct_color' => $this->resolvePercentColor($activeHasAkmPct),
                        'link_label' => __('krs_preparation.modal.links.from_student_advising'),
                        'link_url' => null,
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_has_advisor'),
                        'fulfilled' => (int) $m['advisor_assigned'],
                        'total' => (int) $m['advisor_total'],
                        'pct_label' => $this->formatPercent($advisorPct),
                        'pct_color' => $this->resolvePercentColor($advisorPct),
                        'link_label' => __('krs_preparation.modal.links.advisor_setting'),
                        'link_url' => $links['advisor_setting'],
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_class_has_lecturer'),
                        'fulfilled' => (int) $m['classes_with_lecturer'],
                        'total' => (int) $m['current_classes'],
                        'pct_label' => $this->formatPercent($classHasLecturerPct),
                        'pct_color' => $this->resolvePercentColor($classHasLecturerPct),
                        'link_label' => __('krs_preparation.modal.links.lecture_classes'),
                        'link_url' => $links['lecture_classes'],
                    ],
                ],
            ],
            [
                'key' => 'execution',
                'title' => __('krs_preparation.modal.kesiapan.group_execution'),
                'note' => null,
                'score_label' => $this->formatPercent($executionAvgPct),
                'score_color' => $this->resolvePercentColor($executionAvgPct),
                'rows' => [
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_krs_filled'),
                        'fulfilled' => (int) $m['krs_filled'],
                        'total' => $funnelBase,
                        'pct_label' => $this->formatPercent($krsFilledPct),
                        'pct_color' => $this->resolvePercentColor($krsFilledPct),
                        'link_label' => __('krs_preparation.modal.links.from_student_advising'),
                        'link_url' => null,
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_krs_submitted'),
                        'fulfilled' => (int) $m['krs_submitted'],
                        'total' => $funnelBase,
                        'pct_label' => $this->formatPercent($krsSubmittedPct),
                        'pct_color' => $this->resolvePercentColor($krsSubmittedPct),
                        'link_label' => __('krs_preparation.modal.links.from_student_advising'),
                        'link_url' => null,
                    ],
                    [
                        'indicator' => __('krs_preparation.modal.kesiapan.ind_krs_approved'),
                        'fulfilled' => (int) $m['krs_approved'],
                        'total' => $funnelBase,
                        'pct_label' => $this->formatPercent($krsApprovedPct),
                        'pct_color' => $this->resolvePercentColor($krsApprovedPct),
                        'link_label' => __('krs_preparation.modal.links.advisor_setting'),
                        'link_url' => $links['advisor_setting'],
                    ],
                ],
            ],
        ];

        // Tab 2: Mahasiswa — 6-step funnel, AKM status, Advisor & Blocks, Prev comparison
        $rawFunnel = [
            ['label' => __('krs_preparation.modal.mahasiswa.step_akm'), 'count' => (int) $m['akm_total']],
            ['label' => __('krs_preparation.modal.mahasiswa.step_advisor'), 'count' => (int) $m['advisor_assigned']],
            ['label' => __('krs_preparation.modal.mahasiswa.step_payment'), 'count' => (int) $m['payment_compliant']],
            ['label' => __('krs_preparation.modal.mahasiswa.step_filled'), 'count' => (int) $m['krs_filled']],
            ['label' => __('krs_preparation.modal.mahasiswa.step_submitted'), 'count' => (int) $m['krs_submitted']],
            ['label' => __('krs_preparation.modal.mahasiswa.step_approved'), 'count' => (int) $m['krs_approved']],
        ];

        $funnelDenom = max((int) $m['akm_total'], $funnelBase);
        $funnelSteps = [];
        $prevCount = null;
        foreach ($rawFunnel as $step) {
            $cnt = $step['count'];
            $pct = $funnelDenom > 0 ? min(100.0, round(($cnt / $funnelDenom) * 100.0, 1)) : 0.0;
            $delta = $prevCount !== null ? ($cnt - $prevCount) : null;
            $funnelSteps[] = [
                'label' => $step['label'],
                'count' => $cnt,
                'pct_label' => $this->formatPercent($pct),
                'bar_width_pct' => $pct,
                'delta' => $delta,
                'has_negative_delta' => $delta !== null && $delta < 0,
            ];
            $prevCount = $cnt;
        }

        // Previous period comparison for Tab 2
        $prevMetrics = $resolvedPrevId !== null
            ? $this->buildRowMetrics($prodi, $resolvedPrevId, null)
            : null;
        $prevAkm = (int) ($prevMetrics['akm_total'] ?? 0);
        $currAkm = (int) $m['akm_total'];
        $akmRatioPct = $prevAkm > 0
            ? round(($currAkm / $prevAkm) * 100.0, 1)
            : ($currAkm > 0 ? 100.0 : 0.0);

        $prevUnpaid = $prevMetrics !== null
            ? max(0, (int) $prevMetrics['payment_total'] - (int) $prevMetrics['payment_compliant'])
            : 0;
        $currUnpaid = max(0, (int) $m['payment_total'] - (int) $m['payment_compliant']);
        $unpaidRatioPct = $prevUnpaid > 0
            ? round(($currUnpaid / $prevUnpaid) * 100.0, 1)
            : ($currUnpaid > 0 ? 100.0 : 0.0);
        $unpaidIncreased = $prevMetrics !== null && $currUnpaid > $prevUnpaid;

        $prevComparison = [
            [
                'indicator' => __('krs_preparation.modal.mahasiswa.prev_akm'),
                'prev' => $prevMetrics !== null ? (string) $prevAkm : '-',
                'curr' => (string) $currAkm,
                'ratio_label' => $prevMetrics !== null ? $this->formatPercent($akmRatioPct) : '-',
                'ratio_color' => $prevMetrics !== null ? $this->resolvePercentColor($akmRatioPct) : 'gray',
                'increased' => false,
            ],
            [
                'indicator' => __('krs_preparation.modal.mahasiswa.prev_unpaid'),
                'prev' => $prevMetrics !== null ? (string) $prevUnpaid : '-',
                'curr' => (string) $currUnpaid,
                'ratio_label' => $prevMetrics !== null ? $this->formatPercent($unpaidRatioPct) : '-',
                'ratio_color' => $prevMetrics === null
                    ? 'gray'
                    : ($unpaidIncreased ? 'danger' : ($currUnpaid === 0 ? 'success' : 'warning')),
                'increased' => $unpaidIncreased,
            ],
        ];

        // Tab 3: Kelas & Kurikulum
        $krsDateRange = (filled($m['krs_start_date']) && filled($m['krs_end_date']))
            ? sprintf('%s – %s', $m['krs_start_date'], $m['krs_end_date'])
            : (filled($m['krs_start_date'])
                ? (string) $m['krs_start_date']
                : __('krs_preparation.modal.kelas_kurikulum.not_configured'));

        $unmatchedStudentCurricula = (array) $m['unmatched_student_curricula_list'];
        $unmatchedStudentSystems = (array) $m['unmatched_student_study_systems_list'];

        $kelasKurikulum = [
            'kelas' => [
                'classes_prev_curr' => sprintf('%d → %d', (int) $m['prev_classes'], (int) $m['current_classes']),
                'classes_ratio_pct' => $this->formatPercent((float) $m['class_ratio_pct']),
                'classes_ratio_color' => (string) $m['class_badge_color'],
                'classes_without_lecturer' => (int) $m['classes_without_lecturer'],
                'capacity_vs_akm' => __('krs_preparation.modal.kelas_kurikulum.seats_vs_akm', [
                    'capacity' => number_format((int) $m['total_class_capacity'], 0, ',', '.'),
                    'akm' => number_format((int) $m['akm_total'], 0, ',', '.'),
                ]),
                'full_classes' => (int) $m['full_classes'],
                'krs_date_range' => $krsDateRange,
            ],
            'kurikulum' => [
                'class_curricula' => (string) $m['class_curricula'],
                'advised_student_curricula' => (string) $m['active_student_curricula'],
                'unmatched_student_curricula' => $unmatchedStudentCurricula !== []
                    ? implode(', ', $unmatchedStudentCurricula)
                    : __('krs_preparation.modal.kelas_kurikulum.none'),
                'has_unmatched_student_curricula' => $unmatchedStudentCurricula !== [],
                'class_study_systems' => (string) $m['study_systems'],
                'unmatched_student_study_systems' => $unmatchedStudentSystems !== []
                    ? implode(', ', $unmatchedStudentSystems)
                    : __('krs_preparation.modal.kelas_kurikulum.none'),
                'has_unmatched_student_study_systems' => $unmatchedStudentSystems !== [],
            ],
        ];

        // Tab 4: Tindakan (numbered action cards from real findings)
        $actions = $this->buildActionRecommendations($m, $links, $period?->code ?: '-');

        $periodCode = $period?->code ?: '-';

        return [
            'found' => true,
            'study_program_id' => $studyProgramId,
            'title' => __('krs_preparation.modal.title', ['program' => $m['prodi_label']]),
            'subtitle' => __('krs_preparation.modal.subtitle', [
                'period' => $periodCode,
                'code' => $m['prodi_code'],
            ]),
            'prev_period_code' => $prevPeriod?->code,
            'conclusion_label' => (string) $m['conclusion_label'],
            'conclusion_color' => (string) $m['conclusion_color'],
            'summary_inline' => __('krs_preparation.modal.summary_inline', [
                'pct' => $this->formatPercent((float) $m['readiness_score']),
                'akm' => (int) $m['akm_total'],
                'approved' => (int) $m['krs_approved'],
                'classes' => (int) $m['current_classes'],
            ]),
            'action_count' => count($actions),
            'kesiapan' => [
                'groups' => $kesiapanGroups,
                'footnote' => __('krs_preparation.modal.kesiapan.footnote'),
            ],
            'mahasiswa' => [
                'funnel_steps' => $funnelSteps,
                'akm_status' => [
                    'active' => (int) $m['akm_active'],
                    'inactive' => (int) $m['akm_inactive'],
                    'leave' => (int) $m['akm_leave'],
                    'active_without_akm' => (int) $m['active_without_akm'],
                ],
                'advisor_and_blocks' => [
                    'advisor_count' => (int) $m['advisor_count'],
                    'avg_students_per_advisor' => (int) $m['advisor_count'] > 0
                        ? number_format((float) $m['avg_students_per_advisor'], 1, ',', '.')
                        : '-',
                    'max_advisor_load' => (int) $m['max_advisor_load'],
                    'blocked_finance' => (int) $m['blocked_finance'],
                    'blocked_academic' => (int) $m['blocked_academic'],
                ],
                'prev_comparison' => $prevComparison,
            ],
            'kelas_kurikulum' => $kelasKurikulum,
            'tindakan' => $actions,
        ];
    }

    /**
     * Build numbered actionable recommendations for Tab 4 (Tindakan) from live findings.
     *
     * @param  array<string, mixed>  $m
     * @param  array<string, ?string>  $links
     * @return list<array{number: int, title: string, description: string, link_label: string, link_url: ?string}>
     */
    public function buildActionRecommendations(array $m, array $links, string $periodCode): array
    {
        $items = [];

        if (! (bool) $m['krs_is_open']) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_open_krs_title'),
                'description' => __('krs_preparation.modal.tindakan.act_open_krs_desc'),
                'link_label' => __('krs_preparation.modal.links.study_program_setting'),
                'link_url' => $links['study_program_setting'],
            ];
        }

        $currClasses = (int) $m['current_classes'];
        $prevClasses = (int) $m['prev_classes'];
        if ($currClasses === 0) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_create_classes_title'),
                'description' => __('krs_preparation.modal.tindakan.act_create_classes_desc', ['period' => $periodCode]),
                'link_label' => __('krs_preparation.modal.links.lecture_classes'),
                'link_url' => $links['lecture_classes'],
            ];
        } elseif ($prevClasses > 0 && $currClasses < $prevClasses) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_check_classes_title'),
                'description' => __('krs_preparation.modal.tindakan.act_check_classes_desc', [
                    'curr' => $currClasses,
                    'prev' => $prevClasses,
                ]),
                'link_label' => __('krs_preparation.modal.links.lecture_classes'),
                'link_url' => $links['lecture_classes'],
            ];
        }

        $unmatchedStudentCurricula = (array) $m['unmatched_student_curricula_list'];
        if ($unmatchedStudentCurricula !== []) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_open_student_curr_title'),
                'description' => __('krs_preparation.modal.tindakan.act_open_student_curr_desc', [
                    'years' => implode(', ', $unmatchedStudentCurricula),
                ]),
                'link_label' => __('krs_preparation.modal.links.lecture_classes'),
                'link_url' => $links['lecture_classes'],
            ];
        }

        $unmatchedClassCurricula = (array) $m['unmatched_class_curricula_list'];
        if ($unmatchedClassCurricula !== []) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_validate_class_curr_title'),
                'description' => __('krs_preparation.modal.tindakan.act_validate_class_curr_desc', [
                    'years' => implode(', ', $unmatchedClassCurricula),
                ]),
                'link_label' => __('krs_preparation.modal.links.student_curriculum'),
                'link_url' => $links['student_curriculum'],
            ];
        }

        $paymentTotal = (int) $m['payment_total'];
        $paymentCompliant = (int) $m['payment_compliant'];
        if ($paymentTotal > 0 && $paymentCompliant < $paymentTotal) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_coordinate_finance_title'),
                'description' => __('krs_preparation.modal.tindakan.act_coordinate_finance_desc', [
                    'unpaid' => $paymentTotal - $paymentCompliant,
                    'total' => $paymentTotal,
                    'pct' => $this->formatPercent((float) $m['payment_pct']),
                ]),
                'link_label' => __('krs_preparation.modal.links.academic_rules_monitoring'),
                'link_url' => $links['academic_rules_monitoring'],
            ];
        }

        if ((int) $m['active_without_akm'] > 0) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_generate_akm_title'),
                'description' => __('krs_preparation.modal.tindakan.act_generate_akm_desc', [
                    'count' => (int) $m['active_without_akm'],
                ]),
                'link_label' => __('krs_preparation.modal.links.semester_status'),
                'link_url' => $links['semester_status'],
            ];
        }

        $advisorTotal = (int) $m['advisor_total'];
        $advisorAssigned = (int) $m['advisor_assigned'];
        if ($advisorTotal > 0 && $advisorAssigned < $advisorTotal) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_assign_advisor_title'),
                'description' => __('krs_preparation.modal.tindakan.act_assign_advisor_desc', [
                    'missing' => $advisorTotal - $advisorAssigned,
                    'total' => $advisorTotal,
                ]),
                'link_label' => __('krs_preparation.modal.links.advisor_setting'),
                'link_url' => $links['advisor_setting'],
            ];
        }

        if ((int) $m['classes_without_lecturer'] > 0) {
            $items[] = [
                'title' => __('krs_preparation.modal.tindakan.act_assign_lecturer_title'),
                'description' => __('krs_preparation.modal.tindakan.act_assign_lecturer_desc', [
                    'count' => (int) $m['classes_without_lecturer'],
                ]),
                'link_label' => __('krs_preparation.modal.links.lecture_classes'),
                'link_url' => $links['lecture_classes'],
            ];
        }

        $numbered = [];
        foreach ($items as $idx => $item) {
            $num = $idx + 1;
            $numbered[] = [
                'number' => $num,
                'title' => $item['title'],
                'numbered_title' => sprintf('%d. %s', $num, $item['title']),
                'description' => $item['description'],
                'link_label' => $item['link_label'],
                'link_url' => $item['link_url'],
            ];
        }

        return $numbered;
    }

    /**
     * Resolve clickable Filament destination URLs explicitly using panel: 'academic' with safe null fallback.
     *
     * @return array<string, ?string>
     */
    public function buildDestinationLinks(int $studyProgramId, int $academicPeriodId): array
    {
        return [
            'study_program_setting' => $academicPeriodId > 0
                ? $this->resolveSafeAcademicUrl(
                    static fn (): string => ViewStudyProgramSetting::getUrl([
                        'period' => $academicPeriodId,
                        'unitType' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                        'unitId' => $studyProgramId,
                    ], panel: 'academic'),
                    static fn (): string => ListStudyProgramSettings::getUrl([], panel: 'academic'),
                )
                : $this->resolveSafeAcademicUrl(
                    static fn (): string => ListStudyProgramSettings::getUrl([], panel: 'academic'),
                ),
            'lecture_classes' => $this->resolveSafeAcademicUrl(
                static fn (): string => LectureClassResource::getUrl('index', [], panel: 'academic'),
            ),
            'student_curriculum' => $this->resolveSafeAcademicUrl(
                static fn (): string => StudyProgramCurriculumResource::getUrl('index', [], panel: 'academic'),
            ),
            'advisor_setting' => $this->resolveSafeAcademicUrl(
                static fn (): string => AcademicAdvisorResource::getUrl('index', [], panel: 'academic'),
            ),
            'semester_status' => $this->resolveSafeAcademicUrl(
                static fn (): string => SemesterStatusPage::getUrl([], panel: 'academic'),
            ),
            // Monitoring Aturan Akademik is not registered under /academic panel -> safe muted plain text fallback.
            'academic_rules_monitoring' => null,
        ];
    }

    /**
     * Safely resolve a Filament academic panel URL without throwing RouteNotFoundException.
     */
    public function resolveSafeAcademicUrl(callable $primary, ?callable $fallback = null): ?string
    {
        try {
            $url = (string) $primary();
            if ($url !== '') {
                return $url;
            }
        } catch (Throwable) {
            // Fall through to fallback resolver.
        }

        if ($fallback !== null) {
            try {
                $url = (string) $fallback();

                return $url !== '' ? $url : null;
            } catch (Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Render compact 2-line column header HTML (title + optional muted sublabel) for the native Filament Table.
     */
    public function renderColumnHeaderHtml(string $title, ?string $sublabel = null, string $align = 'left'): HtmlString
    {
        $alignItems = match ($align) {
            'center' => 'center',
            'right' => 'flex-end',
            default => 'flex-start',
        };

        $html = '<span style="display: inline-flex; flex-direction: column; align-items: '.$alignItems.'; gap: 0.12rem; line-height: 1.25;">'
            .'<span style="font-size: 0.72rem; font-weight: 700; letter-spacing: 0.02em;">'.e($title).'</span>';

        if (filled($sublabel)) {
            $html .= '<span style="font-size: 0.68rem; font-weight: 400; opacity: 0.68; text-transform: none;">'.e((string) $sublabel).'</span>';
        }

        $html .= '</span>';

        return new HtmlString($html);
    }

    /**
     * Column 1: PROGRAM STUDI.
     *
     * @param  array<string, mixed>  $m
     */
    public function renderProgramCellHtml(array $m): HtmlString
    {
        return new HtmlString(
            '<div style="display: grid; gap: 0.15rem; min-width: 10rem;">'
            .'<span style="font-weight: 700; font-size: 0.8125rem; line-height: 1.3;">'.e((string) $m['prodi_label']).'</span>'
            .'<span style="font-size: 0.72rem; opacity: 0.68; font-variant-numeric: tabular-nums;">'.e((string) $m['prodi_code']).'</span>'
            .'</div>'
        );
    }

    /**
     * Column 2: JUMLAH KELAS (saat ini vs periode lalu + colored ratio badge).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderClassCountCellHtml(array $m): HtmlString
    {
        $pill = $this->renderSemanticPillHtml(
            $this->formatPercent((float) $m['class_ratio_pct']),
            (string) $m['class_badge_color'],
        );

        return new HtmlString(
            '<div style="display: grid; gap: 0.22rem; min-width: 6.5rem;">'
            .'<div style="display: inline-flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">'
            .'<span style="font-weight: 700; font-size: 0.85rem; font-variant-numeric: tabular-nums;">'.e((string) $m['current_classes']).'</span>'
            .$pill
            .'</div>'
            .'<span style="font-size: 0.71rem; opacity: 0.7; font-variant-numeric: tabular-nums;">'
            .e(__('krs_preparation.table.labels.prev_classes', ['count' => (int) $m['prev_classes']]))
            .'</span>'
            .'</div>'
        );
    }

    /**
     * Column 3: KURIKULUM (kelas & mhs aktif).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderCurriculumCellHtml(array $m): HtmlString
    {
        return new HtmlString(
            '<div style="display: grid; gap: 0.2rem; min-width: 7.5rem; font-size: 0.76rem; line-height: 1.35;">'
            .'<div><span style="opacity: 0.68;">'.e(__('krs_preparation.table.labels.class_curr_prefix')).'</span> '
            .'<span style="font-weight: 600; font-variant-numeric: tabular-nums;">'.e((string) $m['class_curricula']).'</span></div>'
            .'<div><span style="opacity: 0.68;">'.e(__('krs_preparation.table.labels.student_curr_prefix')).'</span> '
            .'<span style="font-weight: 600; font-variant-numeric: tabular-nums;">'.e((string) $m['active_student_curricula']).'</span></div>'
            .'</div>'
        );
    }

    /**
     * Column 4: SETTING BUKA KRS (Buka/Tutup badge + date range).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderKrsSettingCellHtml(array $m): HtmlString
    {
        $isOpen = (bool) $m['krs_is_open'];
        $pill = $this->renderSemanticPillHtml(
            $isOpen ? __('krs_preparation.table.labels.krs_open') : __('krs_preparation.table.labels.krs_closed'),
            $isOpen ? 'success' : 'danger',
        );

        $dateLine = (filled($m['krs_start_date']) && filled($m['krs_end_date']))
            ? sprintf('%s – %s', $m['krs_start_date'], $m['krs_end_date'])
            : (filled($m['krs_start_date']) ? (string) $m['krs_start_date'] : __('krs_preparation.table.labels.date_not_set'));

        return new HtmlString(
            '<div style="display: grid; gap: 0.22rem; min-width: 7.5rem;">'
            .'<div>'.$pill.'</div>'
            .'<span style="font-size: 0.7rem; opacity: 0.7; line-height: 1.3;">'.e($dateLine).'</span>'
            .'</div>'
        );
    }

    /**
     * Column 5: JUMLAH AKM (TOTAL / AKTIF / NON AKTIF, plus CUTI only when > 0).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderAkmCellHtml(array $m): HtmlString
    {
        $rows = [
            [__('krs_preparation.table.labels.akm_total'), (string) $m['akm_total'], true],
            [__('krs_preparation.table.labels.akm_active'), (string) $m['akm_active'], false],
            [__('krs_preparation.table.labels.akm_inactive'), (string) $m['akm_inactive'], false],
        ];

        if ((int) $m['akm_leave'] > 0) {
            $rows[] = [__('krs_preparation.table.labels.akm_leave'), (string) $m['akm_leave'], false];
        }

        return $this->renderMicroRowsHtml($rows, '6.5rem');
    }

    /**
     * Column 6: PEMBAYARAN SESUAI ATURAN KRS.
     *
     * @param  array<string, mixed>  $m
     */
    public function renderPaymentCellHtml(array $m): HtmlString
    {
        $pill = $this->renderSemanticPillHtml(
            $this->formatPercent((float) $m['payment_pct']),
            (string) $m['payment_badge_color'],
        );

        return new HtmlString(
            '<div style="display: grid; gap: 0.22rem; min-width: 6rem;">'
            .'<div>'.$pill.'</div>'
            .'<span style="font-size: 0.72rem; opacity: 0.75; font-variant-numeric: tabular-nums; white-space: nowrap;">'
            .e(sprintf('%d / %d', (int) $m['payment_compliant'], (int) $m['payment_total']))
            .'</span>'
            .'</div>'
        );
    }

    /**
     * Column 7: DOSEN PA (sudah di-plot).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderAdvisorCellHtml(array $m): HtmlString
    {
        $pill = $this->renderSemanticPillHtml(
            $this->formatPercent((float) $m['advisor_pct']),
            (string) $m['advisor_badge_color'],
        );

        return new HtmlString(
            '<div style="display: grid; gap: 0.22rem; min-width: 6rem;">'
            .'<div>'.$pill.'</div>'
            .'<span style="font-size: 0.72rem; opacity: 0.75; font-variant-numeric: tabular-nums; white-space: nowrap;">'
            .e(sprintf('%d / %d', (int) $m['advisor_assigned'], (int) $m['advisor_total']))
            .'</span>'
            .'</div>'
        );
    }

    /**
     * Column 8: SEBARAN SISTEM KULIAH.
     *
     * @param  array<string, mixed>  $m
     */
    public function renderStudySystemsCellHtml(array $m): HtmlString
    {
        return new HtmlString(
            '<div style="min-width: 7.5rem; font-size: 0.76rem; line-height: 1.38;">'
            .e((string) $m['study_systems'])
            .'</div>'
        );
    }

    /**
     * Column 9: STATUS KRS (MENGISI / DIAJUKAN / DISETUJUI with white-space: nowrap on labels).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderKrsStatusCellHtml(array $m): HtmlString
    {
        $rows = [
            [__('krs_preparation.table.labels.krs_filled'), (string) $m['krs_filled'], false],
            [__('krs_preparation.table.labels.krs_submitted'), (string) $m['krs_submitted'], false],
            [__('krs_preparation.table.labels.krs_approved'), (string) $m['krs_approved'], true],
        ];

        return $this->renderMicroRowsHtml($rows, '6.75rem');
    }

    /**
     * Column 10: KESIMPULAN (conclusion pill + readiness score below).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderConclusionCellHtml(array $m): HtmlString
    {
        $pill = $this->renderSemanticPillHtml(
            (string) $m['conclusion_label'],
            (string) $m['conclusion_color'],
        );

        return new HtmlString(
            '<div style="display: grid; gap: 0.22rem; min-width: 7.5rem;">'
            .'<div>'.$pill.'</div>'
            .'<span style="font-size: 0.71rem; opacity: 0.75; font-variant-numeric: tabular-nums; white-space: nowrap;">'
            .e(__('krs_preparation.table.labels.readiness_score', ['pct' => $this->formatPercent((float) $m['readiness_score'])]))
            .'</span>'
            .'</div>'
        );
    }

    /**
     * Column 11: TO DO LIST (concise amber/warning outlined non-button chips, light & dark safe).
     *
     * @param  array<string, mixed>  $m
     */
    public function renderTodoListCellHtml(array $m): HtmlString
    {
        $items = (array) ($m['todo_items'] ?? []);

        if ($items === []) {
            return new HtmlString(
                '<span style="font-size: 0.74rem; color: #15803D; font-weight: 600;">'
                .e(__('krs_preparation.table.labels.all_ready'))
                .'</span>'
            );
        }

        $chips = '';
        foreach ($items as $item) {
            $chips .= '<span style="display: inline-block; padding: 0.16rem 0.48rem; border-radius: 0.375rem; border: 1px solid rgba(217, 119, 6, 0.42); background: rgba(245, 158, 11, 0.09); color: #B45309; font-size: 0.71rem; font-weight: 600; line-height: 1.35;">'
                .e((string) $item)
                .'</span>';
        }

        return new HtmlString(
            '<div class="krs-todo-chips" style="display: flex; flex-wrap: wrap; gap: 0.28rem; min-width: 11rem;">'
            .$chips
            .'</div>'
        );
    }

    /**
     * Render aligned 2-column micro-rows with nowrap labels so short uppercase tokens never wrap vertically.
     *
     * @param  list<array{0: string, 1: string, 2?: bool}>  $rows
     */
    public function renderMicroRowsHtml(array $rows, string $minWidth = '6.5rem'): HtmlString
    {
        $html = '<div style="display: grid; gap: 0.16rem; min-width: '.$minWidth.'; font-size: 0.72rem; line-height: 1.35;">';

        foreach ($rows as $row) {
            $bold = (bool) ($row[2] ?? false);
            $weight = $bold ? '700' : '600';
            $html .= '<div style="display: flex; align-items: baseline; justify-content: space-between; gap: 0.5rem;">'
                .'<span style="opacity: 0.72; white-space: nowrap;">'.e($row[0]).'</span>'
                .'<span style="font-weight: '.$weight.'; font-variant-numeric: tabular-nums; white-space: nowrap;">'.e($row[1]).'</span>'
                .'</div>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Render a compact semantic pill compatible with both light and dark Filament surfaces.
     */
    public function renderSemanticPillHtml(string $label, string $color): string
    {
        [$bg, $fg, $border] = match ($color) {
            'success' => ['rgba(22, 163, 74, 0.14)', '#15803D', 'rgba(22, 163, 74, 0.3)'],
            'warning' => ['rgba(245, 158, 11, 0.15)', '#B45309', 'rgba(245, 158, 11, 0.35)'],
            'danger' => ['rgba(220, 38, 38, 0.14)', '#B91C1C', 'rgba(220, 38, 38, 0.3)'],
            'info' => ['rgba(37, 99, 235, 0.14)', '#1D4ED8', 'rgba(37, 99, 235, 0.3)'],
            default => ['rgba(100, 116, 139, 0.14)', '#475569', 'rgba(100, 116, 139, 0.28)'],
        };

        return '<span style="display: inline-flex; align-items: center; padding: 0.12rem 0.5rem; border-radius: 9999px; border: 1px solid '.$border.'; background: '.$bg.'; color: '.$fg.'; font-size: 0.71rem; font-weight: 700; white-space: nowrap; line-height: 1.3;">'
            .e($label)
            .'</span>';
    }

    /**
     * Format a percentage value with localized decimal separator (e.g. "79,1%" in id).
     */
    public function formatPercent(float $value): string
    {
        $dec = app()->getLocale() === 'en' ? '.' : ',';
        $thousands = app()->getLocale() === 'en' ? ',' : '.';

        return number_format($value, 1, $dec, $thousands).'%';
    }

    /**
     * Format "{Jenjang} · {Prodi}" headline safely.
     */
    public function formatProgramLabel(StudyProgram $prodi): string
    {
        $degree = trim((string) ($prodi->degree_level ?? ''));
        $name = trim((string) ($prodi->name ?? ''));

        if ($degree !== '' && $name !== '') {
            return sprintf('%s · %s', $degree, $name);
        }

        return $name !== '' ? $name : ($prodi->code ?: '-');
    }

    /**
     * Retrieve scoped active StudyProgram models filtered by optional education level.
     *
     * @return Collection<int, StudyProgram>
     */
    public function getScopedPrograms(?int $educationLevelId): Collection
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return collect();
        }

        $query = StudyProgram::query()
            ->with('faculty')
            ->where('is_active', true);

        $this->applyEducationLevelFilter($query, $educationLevelId);

        return $query
            ->orderBy('faculty_id')
            ->orderBy('name')
            ->get();
    }

    /**
     * Apply education level filter safely using RefEducationLevel code -> ref_study_programs.degree_level.
     *
     * @param  Builder<StudyProgram>  $query
     */
    public function applyEducationLevelFilter(Builder $query, ?int $educationLevelId): void
    {
        if ($educationLevelId === null || $educationLevelId <= 0 || ! Schema::hasTable('ref_education_levels')) {
            return;
        }

        $level = RefEducationLevel::query()->find($educationLevelId);
        if (! $level instanceof RefEducationLevel || blank($level->code)) {
            return;
        }

        $query->whereRaw('UPPER(ref_study_programs.degree_level) = ?', [strtoupper(trim((string) $level->code))]);
    }

    /**
     * Preload and memoize all per-period academic datasets in bulk so table rendering stays zero-N+1.
     *
     * @return array<string, mixed>
     */
    public function getPeriodDataset(int $academicPeriodId, ?int $prevPeriodId): array
    {
        $key = sprintf('%d:%d', $academicPeriodId, (int) ($prevPeriodId ?? 0));
        if (isset($this->periodDatasetCache[$key])) {
            return $this->periodDatasetCache[$key];
        }

        $learningSystemsById = Schema::hasTable('ref_learning_systems')
            ? RefLearningSystem::query()->pluck('name', 'id')->map(static fn (mixed $v): string => (string) $v)->all()
            : [];

        // 1. Unit settings (KRS open/close & dates)
        $unitSettings = [];
        if ($academicPeriodId > 0 && Schema::hasTable('academic_unit_settings')) {
            $settings = AcademicUnitSetting::query()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                ->get();

            foreach ($settings as $setting) {
                $unitSettings[(int) $setting->unit_id] = [
                    'is_krs_open' => (bool) $setting->is_krs_open,
                    'krs_start_date' => AcademicPeriod::formatLocalizedDate($setting->krs_start_date),
                    'krs_end_date' => AcademicPeriod::formatLocalizedDate($setting->krs_end_date),
                ];
            }
        }

        // 2. Current & previous period classes
        $currentClassesByProdi = [];
        $prevClassCounts = [];
        $currentClassIds = [];

        if ($academicPeriodId > 0 && Schema::hasTable('lecture_classes')) {
            $hasLecturerTable = Schema::hasTable('lecture_class_lecturers');
            $hasClassSysPivot = Schema::hasTable('lecture_class_lecture_systems');
            $hasCapacityCol = Schema::hasColumn('lecture_classes', 'capacity');
            $hasEnrolledCol = Schema::hasColumn('lecture_classes', 'enrolled_count');
            $hasLectureSysCol = Schema::hasColumn('lecture_classes', 'lecture_system_id');
            $hasCurriculumYearCol = Schema::hasColumn('lecture_classes', 'curriculum_year');

            $selectCols = ['id', 'study_program_id'];
            if ($hasCurriculumYearCol) {
                $selectCols[] = 'curriculum_year';
            }
            if ($hasCapacityCol) {
                $selectCols[] = 'capacity';
            }
            if ($hasEnrolledCol) {
                $selectCols[] = 'enrolled_count';
            }
            if ($hasLectureSysCol) {
                $selectCols[] = 'lecture_system_id';
            }

            $classes = LectureClass::query()
                ->withoutUnitScope()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->get($selectCols);

            $currentClassIds = $classes->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            $classIdsWithLecturer = ($hasLecturerTable && $currentClassIds !== [])
                ? LectureClassLecturer::query()
                    ->whereIn('lecture_class_id', $currentClassIds)
                    ->distinct()
                    ->pluck('lecture_class_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->flip()
                    ->all()
                : [];

            $pivotSystemsByClass = [];
            if ($hasClassSysPivot && $currentClassIds !== []) {
                $pivots = DB::table('lecture_class_lecture_systems')
                    ->whereIn('lecture_class_id', $currentClassIds)
                    ->get(['lecture_class_id', 'lecture_system_id']);

                foreach ($pivots as $pivot) {
                    $cid = (int) $pivot->lecture_class_id;
                    $sysName = $learningSystemsById[(int) $pivot->lecture_system_id] ?? null;
                    if (filled($sysName)) {
                        $pivotSystemsByClass[$cid][] = $sysName;
                    }
                }
            }

            foreach ($classes as $cls) {
                $cid = (int) $cls->getKey();
                $pid = (int) $cls->study_program_id;

                $systems = $pivotSystemsByClass[$cid] ?? [];
                if ($hasLectureSysCol && $cls->lecture_system_id !== null) {
                    $primarySys = $learningSystemsById[(int) $cls->lecture_system_id] ?? null;
                    if (filled($primarySys)) {
                        $systems[] = $primarySys;
                    }
                }

                $currentClassesByProdi[$pid][] = [
                    'id' => $cid,
                    'curriculum_year' => $hasCurriculumYearCol ? (string) ($cls->curriculum_year ?? '') : '',
                    'capacity' => $hasCapacityCol ? (int) ($cls->capacity ?? 0) : 0,
                    'enrolled_count' => $hasEnrolledCol ? (int) ($cls->enrolled_count ?? 0) : 0,
                    'has_lecturer' => isset($classIdsWithLecturer[$cid]),
                    'study_systems' => array_values(array_unique($systems)),
                ];
            }

            if ($prevPeriodId !== null && $prevPeriodId > 0) {
                $prevClassCounts = LectureClass::query()
                    ->withoutUnitScope()
                    ->where('ref_academic_period_id', $prevPeriodId)
                    ->selectRaw('study_program_id, COUNT(*) as cnt')
                    ->groupBy('study_program_id')
                    ->pluck('cnt', 'study_program_id')
                    ->map(static fn (mixed $v): int => (int) $v)
                    ->all();
            }
        }

        // 3. Students & AKM
        $activeStudentsByProdi = [];
        $allStudentsLookup = [];

        if (Schema::hasTable('academic_students')) {
            $hasCurrYearCol = Schema::hasColumn('academic_students', 'curriculum_year');
            $hasLecSysIdCol = Schema::hasColumn('academic_students', 'lecture_system_id');
            $hasLearningSysCol = Schema::hasColumn('academic_students', 'learning_system');
            $hasAcadAdvCol = Schema::hasColumn('academic_students', 'academic_advisor_id');
            $hasAdvLecCol = Schema::hasColumn('academic_students', 'advisor_lecturer_id');
            $hasStatusCodeCol = Schema::hasColumn('academic_students', 'status_code');

            $studentCols = ['id', 'study_program_id', 'status'];
            if ($hasStatusCodeCol) {
                $studentCols[] = 'status_code';
            }
            if ($hasCurrYearCol) {
                $studentCols[] = 'curriculum_year';
            }
            if ($hasLecSysIdCol) {
                $studentCols[] = 'lecture_system_id';
            }
            if ($hasLearningSysCol) {
                $studentCols[] = 'learning_system';
            }
            if ($hasAcadAdvCol) {
                $studentCols[] = 'academic_advisor_id';
            }
            if ($hasAdvLecCol) {
                $studentCols[] = 'advisor_lecturer_id';
            }

            $students = Student::query()->withoutUnitScope()->get($studentCols);

            foreach ($students as $student) {
                $sid = (int) $student->getKey();
                $pid = (int) $student->study_program_id;
                $statusVal = $this->unwrapEnumValue($student->status);
                $statusCodeVal = $hasStatusCodeCol ? $this->unwrapEnumValue($student->status_code) : null;

                $sysName = '';
                if ($hasLecSysIdCol && $student->lecture_system_id !== null) {
                    $sysName = (string) ($learningSystemsById[(int) $student->lecture_system_id] ?? '');
                }
                if ($sysName === '' && $hasLearningSysCol && filled($student->learning_system)) {
                    $sysName = trim((string) $student->learning_system);
                }

                $entry = [
                    'id' => $sid,
                    'study_program_id' => $pid,
                    'curriculum_year' => $hasCurrYearCol ? trim((string) ($student->curriculum_year ?? '')) : '',
                    'study_system' => $sysName,
                    'advisor_lecturer_id' => $hasAdvLecCol ? $student->advisor_lecturer_id : null,
                    'academic_advisor_id' => $hasAcadAdvCol ? $student->academic_advisor_id : null,
                ];

                $allStudentsLookup[$sid] = $entry;

                $isActive = $statusVal === StudentStatus::Active->value
                    || $statusCodeVal === StudentStatusCode::Active->value;

                if ($isActive) {
                    $activeStudentsByProdi[$pid][] = $entry;
                }
            }
        }

        // 4. StudentSemesterStatus (AKM) for current period
        $akmByProdi = [];
        if ($academicPeriodId > 0 && Schema::hasTable('student_semester_statuses')) {
            $akmRows = StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->get();

            foreach ($akmRows as $akm) {
                $sid = (int) $akm->student_id;
                $st = $allStudentsLookup[$sid] ?? null;
                if ($st === null) {
                    continue;
                }

                $pid = (int) $st['study_program_id'];
                $statusSlug = filled($akm->status)
                    ? (string) $akm->status
                    : StudentSemesterStatus::statusCodeToSlug($akm->status_code);

                $akmByProdi[$pid][] = [
                    'student_id' => $sid,
                    'status_slug' => $statusSlug,
                    'krs_status' => $this->unwrapEnumValue($akm->krs_status),
                    'is_krs_submitted' => (bool) ($akm->is_krs_submitted ?? false),
                    'is_krs_approved' => (bool) ($akm->is_krs_approved ?? false),
                    'semester_credits' => (int) ($akm->semester_credits ?? 0),
                    'advisor_employee_id' => $akm->advisor_employee_id,
                    'academic_advisor_id' => $akm->academic_advisor_id,
                    'is_held_finance' => (bool) ($akm->is_held_finance ?? false),
                    'is_held_academic' => (bool) ($akm->is_held_academic ?? false),
                    'is_exceeding_study_limit' => (bool) ($akm->is_exceeding_study_limit ?? false),
                    'curriculum_year' => $st['curriculum_year'],
                    'study_system' => $st['study_system'],
                ];
            }
        }

        // 5. Unpaid bills / KRS-blocking invoices for payment compliance
        $unpaidBillStudentIds = [];
        if ($academicPeriodId > 0 && Schema::hasTable('student_bills')) {
            $unpaidBillStudentIds = StudentBill::query()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->where('is_paid', false)
                ->distinct()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();
        }

        $unpaidKrsInvoiceStudentIds = [];
        if (
            $academicPeriodId > 0
            && Schema::hasTable('finance_invoices')
            && Schema::hasColumn('finance_invoices', 'blocking_stage')
        ) {
            $unpaidKrsInvoiceStudentIds = Invoice::query()
                ->where('academic_period_id', $academicPeriodId)
                ->where('blocking_stage', 'krs')
                ->where('status', 'unpaid')
                ->whereNotNull('student_id')
                ->distinct()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();
        }

        // 6. LectureClassEnrollment & StudyPlan status lookup for current period
        $enrolledStatusByStudent = [];
        if ($currentClassIds !== [] && Schema::hasTable('lecture_class_enrollments')) {
            $hasKrsStatusCol = Schema::hasColumn('lecture_class_enrollments', 'krs_status');
            $enrollCols = $hasKrsStatusCol ? ['student_id', 'krs_status'] : ['student_id'];

            $enrolls = LectureClassEnrollment::query()
                ->whereIn('lecture_class_id', $currentClassIds)
                ->whereNotNull('student_id')
                ->get($enrollCols);

            foreach ($enrolls as $enroll) {
                $sid = (int) $enroll->student_id;
                $stVal = $hasKrsStatusCol
                    ? (string) ($this->unwrapEnumValue($enroll->krs_status) ?: LectureClassEnrollment::KRS_STATUS_APPROVED)
                    : LectureClassEnrollment::KRS_STATUS_APPROVED;

                if (! isset($enrolledStatusByStudent[$sid]) || $stVal === LectureClassEnrollment::KRS_STATUS_APPROVED) {
                    $enrolledStatusByStudent[$sid] = $stVal;
                }
            }
        }

        $studyPlanStatusByStudent = [];
        if ($academicPeriodId > 0 && Schema::hasTable('academic_study_plans')) {
            $plans = StudyPlan::query()
                ->where('academic_period_id', $academicPeriodId)
                ->get(['student_id', 'status']);

            foreach ($plans as $plan) {
                $sid = (int) $plan->student_id;
                $stVal = (string) ($this->unwrapEnumValue($plan->status) ?? '');
                if ($stVal !== '') {
                    $studyPlanStatusByStudent[$sid] = $stVal;
                }
            }
        }

        $dataset = [
            'unit_settings' => $unitSettings,
            'current_classes_by_prodi' => $currentClassesByProdi,
            'prev_class_counts' => $prevClassCounts,
            'active_students_by_prodi' => $activeStudentsByProdi,
            'all_students_lookup' => $allStudentsLookup,
            'akm_by_prodi' => $akmByProdi,
            'unpaid_bill_student_ids' => $unpaidBillStudentIds,
            'unpaid_krs_invoice_student_ids' => $unpaidKrsInvoiceStudentIds,
            'enrolled_status_by_student' => $enrolledStatusByStudent,
            'study_plan_status_by_student' => $studyPlanStatusByStudent,
        ];

        $this->periodDatasetCache[$key] = $dataset;

        return $dataset;
    }

    /**
     * Resolve a normalized advisor identifier string for distinct advisor counts and load calculations.
     *
     * @param  array<string, mixed>|null  $akm
     * @param  array<string, mixed>|null  $student
     */
    public function resolveAdvisorKey(?array $akm, ?array $student): ?string
    {
        if (is_numeric($akm['advisor_employee_id'] ?? null)) {
            return 'emp:'.(int) $akm['advisor_employee_id'];
        }
        if (is_numeric($student['academic_advisor_id'] ?? null)) {
            return 'emp:'.(int) $student['academic_advisor_id'];
        }
        if (is_numeric($student['advisor_lecturer_id'] ?? null)) {
            return 'emp:'.(int) $student['advisor_lecturer_id'];
        }
        if (is_numeric($akm['academic_advisor_id'] ?? null)) {
            return 'usr:'.(int) $akm['academic_advisor_id'];
        }

        return null;
    }

    /**
     * Build Ringkasan Persiapan KRS modal & A4 portrait summary print payload respecting active filters.
     *
     * @return array<string, mixed>
     */
    public function buildSummaryModalData(
        int $academicPeriodId,
        ?int $educationLevelId = null,
        ?string $conclusionFilter = null,
    ): array {
        $period = $academicPeriodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;
        $prevPeriodId = $academicPeriodId > 0
            ? $this->resolvePreviousComparablePeriodId($academicPeriodId)
            : null;

        $snapshot = $this->getLatestSnapshot($academicPeriodId);
        $dataAt = $snapshot?->computed_at ?? now();
        $timestampLabel = $dataAt->copy()->locale(app()->getLocale())->translatedFormat('j M Y, H:i');

        $programs = $this->getScopedPrograms($educationLevelId);
        $rows = [];
        foreach ($programs as $prodi) {
            $metrics = $this->buildRowMetrics($prodi, $academicPeriodId, $prevPeriodId);
            if (filled($conclusionFilter) && (string) $metrics['conclusion_key'] !== $conclusionFilter) {
                continue;
            }
            $rows[] = $metrics;
        }

        $narrative = $this->assembleSummaryNarrative($academicPeriodId, $rows, $timestampLabel);
        $periodCode = $period?->code ?: '-';
        $scopeLabel = $this->formatFilterScopeLabel($educationLevelId, $conclusionFilter);
        $kop = $this->resolveInstitutionHeader();
        $user = Auth::user();
        $preparedBy = $user instanceof User ? (string) $user->name : __('krs_preparation.system_user');
        $printedAt = now()->locale(app()->getLocale())->translatedFormat('j M Y, H:i');

        $queryParams = array_filter([
            'period_id' => $academicPeriodId > 0 ? $academicPeriodId : null,
            'education_level_id' => $educationLevelId,
            'conclusion' => filled($conclusionFilter) ? $conclusionFilter : null,
        ], static fn (mixed $v): bool => filled($v));

        return [
            'title' => __('krs_preparation.summary_modal.title'),
            'subtitle' => __('krs_preparation.summary_modal.subtitle', [
                'period' => $periodCode,
                'timestamp' => $timestampLabel,
            ]),
            'period_code' => $periodCode,
            'scope_label' => $scopeLabel,
            'data_timestamp' => $timestampLabel,
            'printed_at' => $printedAt,
            'prepared_by' => $preparedBy,
            'kop' => $kop,
            'kpis' => $narrative['kpis'],
            'conditions' => $narrative['conditions'],
            'attention_count' => $narrative['attention_count'],
            'total_prodi_count' => $narrative['total_prodi_count'],
            'attention_heading' => __('krs_preparation.summary_modal.attention_heading', [
                'count' => $narrative['attention_count'],
                'total' => $narrative['total_prodi_count'],
            ]),
            'attention_items' => $narrative['attention_items'],
            'attention_empty' => __('krs_preparation.summary_modal.attention_empty'),
            'recommendations' => $narrative['recommendations'],
            'recommendations_empty' => __('krs_preparation.summary_modal.recommendations_empty'),
            'copy_text' => $narrative['copy_text'],
            'back_url' => $this->resolveSafeAcademicUrl(
                static fn (): string => KrsPreparationMonitoringPage::getUrl($queryParams, panel: 'academic'),
            ) ?? '/academic/monitoring-krs',
            'print_summary_url' => route('academic.monitoring.krs.print-summary', $queryParams),
            'footer_prepared_line' => __('krs_preparation.report.footer_prepared', [
                'user' => $preparedBy,
                'printed_at' => $printedAt,
            ]),
            'footer_source_line' => __('krs_preparation.report.footer_source', [
                'institution' => $kop['institution_name'],
                'period' => $periodCode,
            ]),
        ];
    }

    /**
     * Assemble dynamic Kondisi umum, Perlu perhatian, Saran utama, KPIs, and clipboard copy text from metrics rows.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    public function assembleSummaryNarrative(int $academicPeriodId, array $rows, string $timestampLabel): array
    {
        $period = $academicPeriodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;
        $periodCode = $period?->code ?: '-';

        $totalProdi = count($rows);
        $sumScore = 0.0;
        $readyCount = 0;
        $lessReadyCount = 0;
        $notReadyCount = 0;
        $closedKrsCount = 0;
        $akmSum = 0;
        $paymentCompliantSum = 0;
        $paymentTotalSum = 0;
        $advisorAssignedSum = 0;
        $advisorTotalSum = 0;
        $activeWithoutAkmSum = 0;

        $prodiClosedKrs = 0;
        $prodiClassDrop = 0;
        $prodiNoClasses = 0;
        $prodiPaymentIssue = 0;
        $prodiAdvisorIssue = 0;
        $prodiMissingAkm = 0;
        $prodiCurriculumMismatch = 0;

        $nonReadyRows = [];

        foreach ($rows as $row) {
            $score = (float) ($row['readiness_score'] ?? 0);
            $sumScore += $score;
            $key = (string) ($row['conclusion_key'] ?? self::CONCLUSION_NOT_READY);

            if ($key === self::CONCLUSION_READY) {
                $readyCount++;
            } elseif ($key === self::CONCLUSION_WARNING) {
                $lessReadyCount++;
                $nonReadyRows[] = $row;
            } else {
                $notReadyCount++;
                $nonReadyRows[] = $row;
            }

            if (! (bool) ($row['krs_is_open'] ?? false)) {
                $closedKrsCount++;
                $prodiClosedKrs++;
            }

            $currClasses = (int) ($row['current_classes'] ?? 0);
            $prevClasses = (int) ($row['prev_classes'] ?? 0);
            if ($currClasses === 0) {
                $prodiNoClasses++;
            } elseif ($prevClasses > 0 && $currClasses < $prevClasses) {
                $prodiClassDrop++;
            }

            $akmSum += (int) ($row['akm_total'] ?? 0);
            $pComp = (int) ($row['payment_compliant'] ?? 0);
            $pTot = (int) ($row['payment_total'] ?? 0);
            $paymentCompliantSum += $pComp;
            $paymentTotalSum += $pTot;
            if ($pTot > 0 && $pComp < $pTot) {
                $prodiPaymentIssue++;
            }

            $aAss = (int) ($row['advisor_assigned'] ?? 0);
            $aTot = (int) ($row['advisor_total'] ?? 0);
            $advisorAssignedSum += $aAss;
            $advisorTotalSum += $aTot;
            if ($aTot > 0 && $aAss < $aTot) {
                $prodiAdvisorIssue++;
            }

            $noAkm = (int) ($row['active_without_akm'] ?? 0);
            $activeWithoutAkmSum += $noAkm;
            if ($noAkm > 0) {
                $prodiMissingAkm++;
            }

            if (
                ! empty($row['unmatched_student_curricula_list'])
                || ! empty($row['unmatched_class_curricula_list'])
            ) {
                $prodiCurriculumMismatch++;
            }
        }

        $avgScore = $totalProdi > 0 ? round($sumScore / $totalProdi, 1) : 0.0;
        $paymentOverallPct = $paymentTotalSum > 0 ? round(($paymentCompliantSum / $paymentTotalSum) * 100.0, 1) : 0.0;
        $advisorOverallPct = $advisorTotalSum > 0 ? round(($advisorAssignedSum / $advisorTotalSum) * 100.0, 1) : 0.0;

        $conditions = [
            __('krs_preparation.summary_modal.cond_1', [
                'total' => $totalProdi,
                'ready' => $readyCount,
                'less_ready' => $lessReadyCount,
                'not_ready' => $notReadyCount,
                'avg' => $this->formatPercent($avgScore),
            ]),
            __('krs_preparation.summary_modal.cond_2', [
                'closed' => $closedKrsCount,
            ]),
            __('krs_preparation.summary_modal.cond_3', [
                'akm' => number_format($akmSum, 0, ',', '.'),
                'payment_pct' => $this->formatPercent($paymentOverallPct),
                'advisor_pct' => $this->formatPercent($advisorOverallPct),
                'no_akm' => number_format($activeWithoutAkmSum, 0, ',', '.'),
            ]),
        ];

        usort(
            $nonReadyRows,
            static fn (array $a, array $b): int => ((float) ($a['readiness_score'] ?? 0) <=> (float) ($b['readiness_score'] ?? 0))
                ?: strcmp((string) ($a['prodi_label'] ?? ''), (string) ($b['prodi_label'] ?? '')),
        );

        $attentionItems = [];
        foreach ($nonReadyRows as $nr) {
            $todos = (array) ($nr['todo_items'] ?? []);
            if ($todos !== []) {
                $attentionItems[] = __('krs_preparation.summary_modal.attention_line', [
                    'prodi' => (string) ($nr['prodi_label'] ?? '-'),
                    'score' => $this->formatPercent((float) ($nr['readiness_score'] ?? 0)),
                    'conclusion' => (string) ($nr['conclusion_label'] ?? '-'),
                    'todos' => implode('; ', $todos),
                ]);
            } else {
                $attentionItems[] = __('krs_preparation.summary_modal.attention_line_no_todo', [
                    'prodi' => (string) ($nr['prodi_label'] ?? '-'),
                    'score' => $this->formatPercent((float) ($nr['readiness_score'] ?? 0)),
                    'conclusion' => (string) ($nr['conclusion_label'] ?? '-'),
                ]);
            }
        }

        $recommendations = [];
        if ($prodiClosedKrs > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_open_krs', ['count' => $prodiClosedKrs]);
        }
        if ($prodiClassDrop > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_check_classes', ['count' => $prodiClassDrop]);
        }
        if ($prodiNoClasses > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_create_classes', ['count' => $prodiNoClasses]);
        }
        if ($prodiCurriculumMismatch > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_curriculum', ['count' => $prodiCurriculumMismatch]);
        }
        if ($prodiPaymentIssue > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_finance', ['count' => $prodiPaymentIssue]);
        }
        if ($prodiAdvisorIssue > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_advisor', ['count' => $prodiAdvisorIssue]);
        }
        if ($prodiMissingAkm > 0) {
            $recommendations[] = __('krs_preparation.summary_modal.rec_akm', ['count' => $prodiMissingAkm]);
        }

        $lines = [
            __('krs_preparation.summary_modal.title'),
            __('krs_preparation.summary_modal.subtitle', ['period' => $periodCode, 'timestamp' => $timestampLabel]),
            '',
            __('krs_preparation.summary_modal.conditions_heading').':',
        ];
        foreach ($conditions as $c) {
            $lines[] = '- '.$c;
        }

        $lines[] = '';
        $lines[] = __('krs_preparation.summary_modal.attention_heading', [
            'count' => count($attentionItems),
            'total' => $totalProdi,
        ]).':';
        if ($attentionItems !== []) {
            foreach ($attentionItems as $item) {
                $lines[] = '- '.$item;
            }
        } else {
            $lines[] = '- '.__('krs_preparation.summary_modal.attention_empty');
        }

        $lines[] = '';
        $lines[] = __('krs_preparation.summary_modal.recommendations_heading').':';
        if ($recommendations !== []) {
            foreach ($recommendations as $rec) {
                $lines[] = '- '.$rec;
            }
        } else {
            $lines[] = '- '.__('krs_preparation.summary_modal.recommendations_empty');
        }

        return [
            'kpis' => [
                'progress_pct' => $this->formatPercent($avgScore),
                'total_prodi' => $totalProdi,
                'ready' => $readyCount,
                'less_ready' => $lessReadyCount,
                'not_ready' => $notReadyCount,
            ],
            'conditions' => $conditions,
            'attention_count' => count($attentionItems),
            'total_prodi_count' => $totalProdi,
            'attention_items' => $attentionItems,
            'recommendations' => $recommendations,
            'copy_text' => implode("\n", $lines),
        ];
    }

    /**
     * Build 100% view-ready A4 landscape Laporan Kesiapan Persiapan KRS payload (Sections 1-4, A1-A5, Lampiran B).
     *
     * @return array<string, mixed>
     */
    public function buildPrintableReportData(
        int $academicPeriodId,
        ?int $educationLevelId = null,
        ?string $conclusionFilter = null,
        ?int $userId = null,
        ?string $userName = null,
    ): array {
        $period = $academicPeriodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;
        $prevPeriodId = $academicPeriodId > 0
            ? $this->resolvePreviousComparablePeriodId($academicPeriodId)
            : null;

        $summary = $this->buildSummaryModalData($academicPeriodId, $educationLevelId, $conclusionFilter);
        $kop = $this->resolveInstitutionHeader();

        $user = Auth::user();
        $preparedBy = filled($userName)
            ? (string) $userName
            : ($user instanceof User ? (string) $user->name : __('krs_preparation.system_user'));
        $printedAt = now()->locale(app()->getLocale())->translatedFormat('j M Y, H:i');

        $snapshot = $this->getLatestSnapshot($academicPeriodId);
        $snapshotItemsByProdi = ($snapshot instanceof KrsMonitoringSnapshot && Schema::hasTable('krs_monitoring_snapshot_items'))
            ? KrsMonitoringSnapshotItem::query()
                ->where('krs_monitoring_snapshot_id', $snapshot->getKey())
                ->get()
                ->keyBy('study_program_id')
            : collect();

        $programs = $this->getScopedPrograms($educationLevelId);

        // Group scoped programs by faculty name sorted alphabetically
        $grouped = [];
        foreach ($programs as $prodi) {
            $pid = (int) $prodi->getKey();
            /** @var KrsMonitoringSnapshotItem|null $snapItem */
            $snapItem = $snapshotItemsByProdi->get($pid);

            $rowMetrics = ($snapItem instanceof KrsMonitoringSnapshotItem && is_array($snapItem->row_metrics))
                ? $snapItem->row_metrics
                : $this->buildRowMetrics($prodi, $academicPeriodId, $prevPeriodId);

            if (filled($conclusionFilter) && (string) ($rowMetrics['conclusion_key'] ?? '') !== $conclusionFilter) {
                continue;
            }

            $detailPayload = ($snapItem instanceof KrsMonitoringSnapshotItem && is_array($snapItem->detail_payload))
                ? $snapItem->detail_payload
                : $this->buildDetailPayload($pid, $academicPeriodId, $prevPeriodId);

            $facultyName = filled($prodi->faculty?->name)
                ? (string) $prodi->faculty->name
                : __('krs_preparation.table.no_faculty');

            $grouped[$facultyName][] = [
                'prodi' => $prodi,
                'metrics' => $rowMetrics,
                'detail' => $detailPayload,
            ];
        }

        ksort($grouped);

        $section2Groups = [];
        $section3Groups = [];
        $a1Groups = [];
        $a2Groups = [];
        $a3Groups = [];
        $a4Groups = [];
        $a5Groups = [];

        foreach ($grouped as $facultyName => $entries) {
            usort(
                $entries,
                static fn (array $a, array $b): int => strcmp((string) ($a['metrics']['prodi_label'] ?? ''), (string) ($b['metrics']['prodi_label'] ?? '')),
            );

            $s2Rows = [];
            $s3Rows = [];
            $a1Rows = [];
            $a2Rows = [];
            $a3Rows = [];
            $a4Rows = [];
            $a5Rows = [];

            foreach ($entries as $entry) {
                $m = $entry['metrics'];
                $d = $entry['detail'];

                $prodiLabel = (string) ($m['prodi_label'] ?? '-');
                $readinessScore = (float) ($m['readiness_score'] ?? 0);
                $paymentPct = (float) ($m['payment_pct'] ?? 0);
                $advisorPct = (float) ($m['advisor_pct'] ?? 0);

                // Section 2 (14 leaf cols)
                $s2Rows[] = [
                    'prodi_label' => $prodiLabel,
                    'curr_classes' => (int) ($m['current_classes'] ?? 0),
                    'prev_classes' => (int) ($m['prev_classes'] ?? 0),
                    'krs_status_label' => (bool) ($m['krs_is_open'] ?? false)
                        ? __('krs_preparation.table.labels.krs_open')
                        : __('krs_preparation.table.labels.krs_closed'),
                    'krs_status_tone' => (bool) ($m['krs_is_open'] ?? false) ? 'success' : 'danger',
                    'krs_start_date' => filled($m['krs_start_date'] ?? null) ? (string) $m['krs_start_date'] : '-',
                    'krs_end_date' => filled($m['krs_end_date'] ?? null) ? (string) $m['krs_end_date'] : '-',
                    'akm_total' => (int) ($m['akm_total'] ?? 0),
                    'payment_pct_label' => $this->formatPercent($paymentPct),
                    'payment_tone' => $this->resolveReportPercentTone($paymentPct),
                    'advisor_pct_label' => $this->formatPercent($advisorPct),
                    'advisor_tone' => $this->resolveReportPercentTone($advisorPct),
                    'krs_filled' => (int) ($m['krs_filled'] ?? 0),
                    'krs_submitted' => (int) ($m['krs_submitted'] ?? 0),
                    'krs_approved' => (int) ($m['krs_approved'] ?? 0),
                    'readiness_label' => $this->formatPercent($readinessScore),
                    'readiness_tone' => $this->resolveReportPercentTone($readinessScore),
                    'conclusion_label' => (string) ($m['conclusion_label'] ?? '-'),
                    'conclusion_color' => (string) ($m['conclusion_color'] ?? 'danger'),
                ];

                // Section 3 (3 cols)
                $todos = (array) ($m['todo_items'] ?? []);
                $s3Rows[] = [
                    'prodi_label' => $prodiLabel,
                    'conclusion_label' => (string) ($m['conclusion_label'] ?? '-'),
                    'conclusion_color' => (string) ($m['conclusion_color'] ?? 'danger'),
                    'todo_summary' => $todos !== []
                        ? implode('; ', $todos)
                        : __('krs_preparation.table.labels.all_ready'),
                    'has_todos' => $todos !== [],
                ];

                // A1. Indikator Kesiapan (14 leaf cols)
                $kesGroups = (array) ($d['kesiapan']['groups'] ?? []);
                $prepGroup = $kesGroups[0] ?? [];
                $advGroup = $kesGroups[1] ?? [];
                $execGroup = $kesGroups[2] ?? [];

                $prepRows = (array) ($prepGroup['rows'] ?? []);
                $advRows = (array) ($advGroup['rows'] ?? []);
                $execRows = (array) ($execGroup['rows'] ?? []);

                $a1Cells = [
                    $this->extractIndicatorCell($prepRows[0] ?? []),
                    $this->extractIndicatorCell($prepRows[1] ?? []),
                    $this->extractIndicatorCell($prepRows[2] ?? []),
                    $this->extractIndicatorCell($prepRows[3] ?? []),
                    $this->extractScoreCell((string) ($prepGroup['score_label'] ?? '0,0%')),
                    $this->extractIndicatorCell($advRows[0] ?? []),
                    $this->extractIndicatorCell($advRows[1] ?? []),
                    $this->extractIndicatorCell($advRows[2] ?? []),
                    $this->extractScoreCell((string) ($advGroup['score_label'] ?? '0,0%')),
                    $this->extractIndicatorCell($execRows[0] ?? []),
                    $this->extractIndicatorCell($execRows[1] ?? []),
                    $this->extractIndicatorCell($execRows[2] ?? []),
                    $this->extractScoreCell((string) ($execGroup['score_label'] ?? '0,0%')),
                ];

                $a1Rows[] = [
                    'prodi_label' => $prodiLabel,
                    'cells' => $a1Cells,
                ];

                // A2. Alur Mahasiswa Menuju KRS Disetujui (7 cols)
                $funnel = (array) ($d['mahasiswa']['funnel_steps'] ?? []);
                $funnelCells = [];
                for ($i = 0; $i < 6; $i++) {
                    $st = $funnel[$i] ?? [];
                    $cnt = (int) ($st['count'] ?? 0);
                    $pctLbl = (string) ($st['pct_label'] ?? '0,0%');
                    $funnelCells[] = [
                        'display' => sprintf('%d (%s)', $cnt, $pctLbl),
                        'tone' => $this->resolveReportPercentTone($this->parsePercentLabel($pctLbl)),
                    ];
                }
                $a2Rows[] = [
                    'prodi_label' => $prodiLabel,
                    'steps' => $funnelCells,
                ];

                // A3. Mahasiswa, Dosen PA, dan Cekal (13 leaf cols)
                $akmSt = (array) ($d['mahasiswa']['akm_status'] ?? []);
                $advBlk = (array) ($d['mahasiswa']['advisor_and_blocks'] ?? []);
                $prevComp = (array) ($d['mahasiswa']['prev_comparison'] ?? []);
                $akmComp = $prevComp[0] ?? [];
                $unpaidComp = $prevComp[1] ?? [];

                $akmStatusCompact = sprintf(
                    'A:%d / N:%d%s',
                    (int) ($akmSt['active'] ?? 0),
                    (int) ($akmSt['inactive'] ?? 0),
                    ((int) ($akmSt['leave'] ?? 0) > 0 ? sprintf(' / C:%d', (int) $akmSt['leave']) : ''),
                );

                $akmRatioLabel = (string) ($akmComp['ratio_label'] ?? '-');
                $a3Rows[] = [
                    'prodi_label' => $prodiLabel,
                    'akm_status_compact' => $akmStatusCompact,
                    'active_without_akm' => (int) ($akmSt['active_without_akm'] ?? 0),
                    'advisor_count' => (int) ($advBlk['advisor_count'] ?? 0),
                    'advisor_avg' => (string) ($advBlk['avg_students_per_advisor'] ?? '-'),
                    'advisor_max' => (int) ($advBlk['max_advisor_load'] ?? 0),
                    'blocked_finance' => (int) ($advBlk['blocked_finance'] ?? 0),
                    'blocked_academic' => (int) ($advBlk['blocked_academic'] ?? 0),
                    'prev_akm' => (string) ($akmComp['prev'] ?? '-'),
                    'curr_akm' => (string) ($akmComp['curr'] ?? '0'),
                    'akm_ratio_label' => $akmRatioLabel,
                    'akm_ratio_tone' => $akmRatioLabel === '-'
                        ? 'gray'
                        : $this->resolveReportPercentTone($this->parsePercentLabel($akmRatioLabel)),
                    'prev_unpaid' => (string) ($unpaidComp['prev'] ?? '-'),
                    'curr_unpaid' => (string) ($unpaidComp['curr'] ?? '0'),
                    'unpaid_increased' => (bool) ($unpaidComp['increased'] ?? false),
                ];

                // A4. Kelas dan Kurikulum (11 leaf cols)
                $kkKelas = (array) ($d['kelas_kurikulum']['kelas'] ?? []);
                $kkKur = (array) ($d['kelas_kurikulum']['kurikulum'] ?? []);

                $a4Rows[] = [
                    'prodi_label' => $prodiLabel,
                    'classes_prev_curr' => sprintf('%d / %d', (int) ($m['prev_classes'] ?? 0), (int) ($m['current_classes'] ?? 0)),
                    'without_lecturer' => (int) ($kkKelas['classes_without_lecturer'] ?? 0),
                    'capacity' => number_format((int) ($m['total_class_capacity'] ?? 0), 0, ',', '.'),
                    'akm' => number_format((int) ($m['akm_total'] ?? 0), 0, ',', '.'),
                    'full_classes' => (int) ($kkKelas['full_classes'] ?? 0),
                    'class_curricula' => (string) ($kkKur['class_curricula'] ?? '-'),
                    'advised_curricula' => (string) ($kkKur['advised_student_curricula'] ?? '-'),
                    'unmatched_curricula' => (string) ($kkKur['unmatched_student_curricula'] ?? '-'),
                    'has_unmatched_curricula' => (bool) ($kkKur['has_unmatched_student_curricula'] ?? false),
                    'class_systems' => (string) ($kkKur['class_study_systems'] ?? '-'),
                    'unmatched_systems' => (string) ($kkKur['unmatched_student_study_systems'] ?? '-'),
                    'has_unmatched_systems' => (bool) ($kkKur['has_unmatched_student_study_systems'] ?? false),
                ];

                // A5. Tindakan yang Dibutuhkan (4 cols, flattened with show_prodi_name on first row, omit 0-action prodi)
                $actions = (array) ($d['tindakan'] ?? []);
                foreach ($actions as $idx => $act) {
                    $a5Rows[] = [
                        'prodi_label' => $prodiLabel,
                        'show_prodi_name' => $idx === 0,
                        'number' => (int) ($act['number'] ?? ($idx + 1)),
                        'title' => (string) ($act['title'] ?? ''),
                        'description' => (string) ($act['description'] ?? ''),
                    ];
                }
            }

            $facultyUpper = strtoupper($facultyName);
            $section2Groups[] = ['faculty' => $facultyUpper, 'rows' => $s2Rows];
            $section3Groups[] = ['faculty' => $facultyUpper, 'rows' => $s3Rows];
            $a1Groups[] = ['faculty' => $facultyUpper, 'rows' => $a1Rows];
            $a2Groups[] = ['faculty' => $facultyUpper, 'rows' => $a2Rows];
            $a3Groups[] = ['faculty' => $facultyUpper, 'rows' => $a3Rows];
            $a4Groups[] = ['faculty' => $facultyUpper, 'rows' => $a4Rows];
            if ($a5Rows !== []) {
                $a5Groups[] = ['faculty' => $facultyUpper, 'rows' => $a5Rows];
            }
        }

        $periodCode = $period?->code ?: '-';
        $queryParams = array_filter([
            'period_id' => $academicPeriodId > 0 ? $academicPeriodId : null,
            'education_level_id' => $educationLevelId,
            'conclusion' => filled($conclusionFilter) ? $conclusionFilter : null,
        ], static fn (mixed $v): bool => filled($v));

        $kpiBoxes = [
            [
                'label' => __('krs_preparation.report.kpi.progress'),
                'value' => $summary['kpis']['progress_pct'],
                'accent' => '#0E4D82',
            ],
            [
                'label' => __('krs_preparation.report.kpi.total_prodi'),
                'value' => (string) $summary['kpis']['total_prodi'],
                'accent' => '#334155',
            ],
            [
                'label' => __('krs_preparation.report.kpi.ready'),
                'value' => (string) $summary['kpis']['ready'],
                'accent' => '#15803D',
            ],
            [
                'label' => __('krs_preparation.report.kpi.less_ready'),
                'value' => (string) $summary['kpis']['less_ready'],
                'accent' => '#B45309',
            ],
            [
                'label' => __('krs_preparation.report.kpi.not_ready'),
                'value' => (string) $summary['kpis']['not_ready'],
                'accent' => '#DC2626',
            ],
        ];

        return [
            'title' => __('krs_preparation.report.title'),
            'subtitle' => __('krs_preparation.report.subtitle', [
                'period' => $periodCode,
                'scope' => $summary['scope_label'],
            ]),
            'back_url' => $this->resolveSafeAcademicUrl(
                static fn (): string => KrsPreparationMonitoringPage::getUrl($queryParams, panel: 'academic'),
            ) ?? '/academic/monitoring-krs',
            'institution_name' => $kop['institution_name'],
            'institution_address_line' => $kop['institution_address_line'],
            'institution_logo_url' => $kop['institution_logo_url'],
            'period_code' => $periodCode,
            'scope_label' => $summary['scope_label'],
            'prodi_count' => $summary['total_prodi_count'],
            'prodi_count_label' => __('krs_preparation.report.meta.prodi_count_value', ['count' => $summary['total_prodi_count']]),
            'data_timestamp' => $summary['data_timestamp'],
            'printed_at' => $printedAt,
            'prepared_by' => $preparedBy,

            'kpi_boxes' => $kpiBoxes,
            'conditions' => $summary['conditions'],
            'attention_heading' => $summary['attention_heading'],
            'attention_items' => $summary['attention_items'],
            'attention_empty' => $summary['attention_empty'],
            'recommendations' => $summary['recommendations'],
            'recommendations_empty' => $summary['recommendations_empty'],

            'section2_groups' => $section2Groups,
            'section3_groups' => $section3Groups,
            'a1_groups' => $a1Groups,
            'a2_groups' => $a2Groups,
            'a3_groups' => $a3Groups,
            'a4_groups' => $a4Groups,
            'a5_groups' => $a5Groups,

            'appendix_b_bullets' => [
                __('krs_preparation.report.appendix_b_bullets.b1'),
                __('krs_preparation.report.appendix_b_bullets.b2'),
                __('krs_preparation.report.appendix_b_bullets.b3'),
                __('krs_preparation.report.appendix_b_bullets.b4'),
            ],
            'footer_prepared_line' => __('krs_preparation.report.footer_prepared', [
                'user' => $preparedBy,
                'printed_at' => $printedAt,
            ]),
            'footer_source_line' => __('krs_preparation.report.footer_source', [
                'institution' => $kop['institution_name'],
                'period' => $periodCode,
            ]),
        ];
    }

    /**
     * Resolve printed report percentage color tone per Lampiran B rule (>= 90 green, < 60 red, else amber).
     */
    public function resolveReportPercentTone(float $pct): string
    {
        if ($pct >= 90.0) {
            return 'success';
        }

        if ($pct < 60.0) {
            return 'danger';
        }

        return 'warning';
    }

    /**
     * Extract formatted percentage + Lampiran B semantic tone from an indicator row payload.
     *
     * @param  array<string, mixed>  $row
     * @return array{label: string, tone: string, bold: bool}
     */
    public function extractIndicatorCell(array $row): array
    {
        $label = (string) ($row['pct_label'] ?? '0,0%');

        return [
            'label' => $label,
            'tone' => $this->resolveReportPercentTone($this->parsePercentLabel($label)),
            'bold' => false,
        ];
    }

    /**
     * Extract formatted bold group score + Lampiran B semantic tone from a percentage label.
     *
     * @return array{label: string, tone: string, bold: bool}
     */
    public function extractScoreCell(string $label): array
    {
        return [
            'label' => $label,
            'tone' => $this->resolveReportPercentTone($this->parsePercentLabel($label)),
            'bold' => true,
        ];
    }

    /**
     * Parse localized percentage string (e.g. "79,1%" or "79.1%") into float.
     */
    public function parsePercentLabel(string $label): float
    {
        $cleaned = str_replace(['%', ' '], '', $label);
        if (str_contains($cleaned, ',') && str_contains($cleaned, '.')) {
            $cleaned = str_replace('.', '', $cleaned);
            $cleaned = str_replace(',', '.', $cleaned);
        } else {
            $cleaned = str_replace(',', '.', $cleaned);
        }

        return is_numeric($cleaned) ? (float) $cleaned : 0.0;
    }

    /**
     * Format human-readable filter scope label for modal & report headers.
     */
    public function formatFilterScopeLabel(?int $educationLevelId, ?string $conclusionFilter): string
    {
        $parts = [];
        if ($educationLevelId !== null && $educationLevelId > 0) {
            $levels = $this->getEducationLevelOptions();
            if (isset($levels[$educationLevelId])) {
                $parts[] = $levels[$educationLevelId];
            }
        }
        if (filled($conclusionFilter)) {
            $conclusions = $this->getConclusionFilterOptions();
            if (isset($conclusions[$conclusionFilter])) {
                $parts[] = $conclusions[$conclusionFilter];
            }
        }

        return $parts !== []
            ? implode(' · ', $parts)
            : __('krs_preparation.summary_modal.scope_all');
    }

    /**
     * Resolve institution letterhead metadata safely from CampusSettings with config fallback.
     *
     * @return array{institution_name: string, institution_address_line: ?string, institution_logo_url: ?string}
     */
    public function resolveInstitutionHeader(): array
    {
        $name = (string) config('app.name', 'SIAKAD');
        $addressLine = null;
        $logoUrl = null;

        try {
            if (Schema::hasTable('settings')) {
                $settings = app(CampusSettings::class);
                if (filled($settings->institution_name)) {
                    $name = (string) $settings->institution_name;
                }

                $addrParts = array_filter([
                    filled($settings->address) ? trim((string) $settings->address) : null,
                    filled($settings->phone) ? 'Telp. '.trim((string) $settings->phone) : null,
                    filled($settings->website) ? trim((string) $settings->website) : null,
                ]);
                if ($addrParts !== []) {
                    $addressLine = implode(' · ', $addrParts);
                }

                if (filled($settings->logo_path)) {
                    $normalized = ltrim(str_replace('\\', '/', (string) $settings->logo_path), '/');
                    if (Storage::disk('public')->exists($normalized)) {
                        $logoUrl = asset('storage/'.$normalized);
                    }
                }
            }
        } catch (Throwable) {
            // Safe fallback when CampusSettings are not seeded yet.
        }

        return [
            'institution_name' => $name,
            'institution_address_line' => $addressLine,
            'institution_logo_url' => $logoUrl,
        ];
    }

    /**
     * Safely unwrap BackedEnum or scalar values to string|null.
     */
    public function unwrapEnumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
