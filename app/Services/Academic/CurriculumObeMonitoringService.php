<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseEvaluationComponent;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\CourseRps;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\StudyProgramGraduateProfile;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Read-only computation, table query, and modal view-model service for SIM Akademik
 * Monitoring > Kurikulum OBE (/academic/monitoring-kurikulum).
 * All methods are public, guard optional OBE tables with Schema::hasTable(...),
 * and produce Blade-ready payloads (zero @php in Blade).
 */
class CurriculumObeMonitoringService
{
    public const STATUS_OBE = 'obe';

    public const STATUS_NON_OBE = 'non_obe';

    public const STAGE_NOT_STARTED = 'not_started';

    public const STAGE_DESIGN = 'design';

    public const STAGE_IMPLEMENTATION = 'implementation';

    public const STAGE_READY = 'ready';

    /**
     * Per-request cache of computed row metrics keyed by study_program_curricula.id.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $rowMetricsCache = [];

    public function __construct(
        public readonly StudyProgramSettingService $unitSettingService,
    ) {}

    /**
     * Safely unwrap any PHP enum or scalar value to a plain string without direct enum casting.
     */
    public function stringifyEnumOrScalar(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }

        return (string) $value;
    }

    /**
     * Build hierarchical Unit Kerja filter options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->unitSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default University unit filter key.
     */
    public function resolveDefaultUnitKey(): string
    {
        $options = $this->getUnitFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : '';
    }

    /**
     * Build distinct curriculum year options ordered descending.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = collect();

        if (Schema::hasTable('study_program_curricula')) {
            $years = $years->merge(
                StudyProgramCurriculum::query()
                    ->withoutUnitScope()
                    ->whereNotNull('curriculum_year')
                    ->distinct()
                    ->pluck('curriculum_year'),
            );
        }

        if (Schema::hasTable('ref_curriculum_years')) {
            $years = $years->merge(
                RefCurriculumYear::query()
                    ->whereNotNull('year')
                    ->distinct()
                    ->pluck('year'),
            );
        }

        $sorted = $years
            ->map(static fn (mixed $v): string => trim((string) $v))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($sorted as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Build selectable education level (Jenjang) options from ref_education_levels.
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

        $levels = RefEducationLevel::query()
            ->when(
                $usedDegreeCodes !== [],
                static fn ($q) => $q->where(static function ($sub) use ($usedDegreeCodes): void {
                    $sub->where('is_higher_education', true)
                        ->orWhereIn(DB::raw('UPPER(code)'), $usedDegreeCodes);
                }),
                static fn ($q) => $q->where('is_higher_education', true),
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
     * Build Status Kurikulum filter options (OBE, Non OBE, and 4 readiness stages).
     *
     * @return array<string, string>
     */
    public function getStatusFilterOptions(): array
    {
        return [
            self::STATUS_OBE => __('curriculum_obe.statuses.obe'),
            self::STATUS_NON_OBE => __('curriculum_obe.statuses.non_obe'),
            self::STAGE_NOT_STARTED => __('curriculum_obe.statuses.not_started'),
            self::STAGE_DESIGN => __('curriculum_obe.statuses.design'),
            self::STAGE_IMPLEMENTATION => __('curriculum_obe.statuses.implementation'),
            self::STAGE_READY => __('curriculum_obe.statuses.ready'),
        ];
    }

    /**
     * Build the SQLite + MySQL safe Eloquent query for the native Filament 5 grouped Table.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<StudyProgramCurriculum>
     */
    public function buildTableQuery(array $filters): Builder
    {
        if (! Schema::hasTable('study_program_curricula') || ! Schema::hasTable('ref_study_programs')) {
            return StudyProgramCurriculum::query()->withoutUnitScope()->whereRaw('1 = 0');
        }

        $query = $this->buildBaseCurriculumQuery($filters);

        $statusFilter = $this->stringifyEnumOrScalar($filters['status'] ?? null);
        if ($statusFilter !== '') {
            $matchingIds = [];
            $candidates = (clone $query)->get();

            foreach ($candidates as $curriculum) {
                $metrics = $this->buildRowMetrics($curriculum);
                if ($this->matchesStatusFilter($metrics, $statusFilter)) {
                    $matchingIds[] = (int) $curriculum->getKey();
                }
            }

            if ($matchingIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('study_program_curricula.id', $matchingIds);
            }
        }

        return $query
            ->orderBy('faculty_group_name', 'asc')
            ->orderBy('prodi_sort_name', 'asc')
            ->orderBy('study_program_curricula.curriculum_year', 'desc');
    }

    /**
     * Compute top-banner KPI summary stats for the active filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     avg_readiness_pct: string,
     *     obe_prodi_count: int,
     *     total_prodi_count: int,
     *     prodi_without_curriculum_count: int,
     *     data_timestamp: string,
     *     curriculum_count: int
     * }
     */
    public function buildSummaryStats(array $filters): array
    {
        $scopedPrograms = $this->resolveScopedStudyPrograms(
            unitKey: $this->stringifyEnumOrScalar($filters['unit_key'] ?? null),
            educationLevelId: is_numeric($filters['education_level_id'] ?? null)
                ? (int) $filters['education_level_id']
                : null,
        );

        $totalProdiCount = $scopedPrograms->count();
        $scopedProgramIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $curricula = Schema::hasTable('study_program_curricula')
            ? $this->buildTableQuery($filters)->get()
            : collect();

        $readinessSum = 0.0;
        $obeProgramIds = [];
        $programsWithCurriculum = [];

        foreach ($curricula as $curriculum) {
            $metrics = $this->buildRowMetrics($curriculum);
            $readinessSum += (float) $metrics['readiness_score'];
            $pid = (int) $curriculum->study_program_id;
            $programsWithCurriculum[$pid] = true;

            if ((bool) $metrics['is_obe']) {
                $obeProgramIds[$pid] = true;
            }
        }

        // Count study programs in scope without any curriculum matching the year filter.
        $yearFilter = $this->stringifyEnumOrScalar($filters['curriculum_year'] ?? null);
        if ($scopedProgramIds !== [] && Schema::hasTable('study_program_curricula')) {
            $existingProdiWithCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $scopedProgramIds)
                ->when($yearFilter !== '', static fn ($q) => $q->where('curriculum_year', $yearFilter))
                ->distinct()
                ->pluck('study_program_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();
        } else {
            $existingProdiWithCurriculum = [];
        }

        $prodiWithoutCurriculumCount = 0;
        foreach ($scopedProgramIds as $pid) {
            if (! isset($existingProdiWithCurriculum[$pid])) {
                $prodiWithoutCurriculumCount++;
            }
        }

        $avgReadiness = $curricula->isNotEmpty()
            ? round($readinessSum / $curricula->count(), 1)
            : 0.0;

        return [
            'avg_readiness_pct' => $this->formatPercent($avgReadiness),
            'obe_prodi_count' => count($obeProgramIds),
            'total_prodi_count' => $totalProdiCount,
            'prodi_without_curriculum_count' => $prodiWithoutCurriculumCount,
            'data_timestamp' => $this->formatIndonesianTimestamp(Carbon::now()),
            'curriculum_count' => $curricula->count(),
        ];
    }

    /**
     * Compute structured read-only OBE metrics for all 8 table columns of a single curriculum.
     *
     * @return array<string, mixed>
     */
    public function buildRowMetrics(StudyProgramCurriculum $curriculum): array
    {
        $curriculumId = (int) $curriculum->getKey();
        if (isset($this->rowMetricsCache[$curriculumId])) {
            return $this->rowMetricsCache[$curriculumId];
        }

        $studyProgramId = (int) $curriculum->study_program_id;
        $curriculumYear = trim((string) $curriculum->curriculum_year);

        // 1. Graduate Profiles (PL)
        $plCount = Schema::hasTable('study_program_graduate_profiles')
            ? StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $curriculumId)
                ->count()
            : 0;

        // 2. Program Learning Outcomes (CPL)
        $cpls = Schema::hasTable('study_program_cpls')
            ? StudyProgramCpl::query()
                ->where('study_program_id', $studyProgramId)
                ->where('curriculum_year', $curriculumYear)
                ->get()
            : collect();
        $cplCount = $cpls->count();
        $cplIds = $cpls->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        // Optional CPL -> PL mapping table
        $cplToPlMapped = 0;
        if ($cplIds !== [] && Schema::hasTable('study_program_cpl_graduate_profiles')) {
            $cplToPlMapped = (int) DB::table('study_program_cpl_graduate_profiles')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->distinct()
                ->count('study_program_cpl_id');
        } elseif ($cplIds !== [] && Schema::hasTable('cpl_graduate_profile_mappings')) {
            $cplToPlMapped = (int) DB::table('cpl_graduate_profile_mappings')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->distinct()
                ->count('study_program_cpl_id');
        }

        // CPL realistic target count (either direct target_score column or linked university_cpls.target_score)
        $cplTargeted = 0;
        if ($cplCount > 0) {
            $hasDirectTarget = Schema::hasColumn('study_program_cpls', 'target_score');
            $universityTargets = [];
            if (Schema::hasTable('university_cpls') && Schema::hasColumn('university_cpls', 'target_score')) {
                $univIds = $cpls->pluck('university_cpl_id')->filter()->unique()->all();
                if ($univIds !== []) {
                    $universityTargets = DB::table('university_cpls')
                        ->whereIn('id', $univIds)
                        ->where('target_score', '>', 0)
                        ->pluck('target_score', 'id')
                        ->all();
                }
            }

            foreach ($cpls as $cpl) {
                $directVal = $hasDirectTarget ? (float) ($cpl->getAttribute('target_score') ?? 0) : 0.0;
                $univId = $cpl->university_cpl_id;
                if ($directVal > 0 || ($univId !== null && isset($universityTargets[$univId]))) {
                    $cplTargeted++;
                }
            }
        }

        // 3. Active Curriculum Courses & Mandatory Courses
        $activeCourses = Schema::hasTable('study_program_curriculum_courses')
            ? StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculumId)
                ->where('is_active', true)
                ->get(['id', 'course_id', 'semester', 'is_mandatory'])
            : collect();

        $totalMkCount = $activeCourses->count();
        $mandatoryCourses = $activeCourses->where('is_mandatory', true)->values();
        $mandatoryMkCount = $mandatoryCourses->count();
        $mandatoryCourseIds = $mandatoryCourses
            ->pluck('course_id')
            ->unique()
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        // 4. CPL <-> Mandatory Course Mappings
        $cplToMandatoryMkMapped = 0;
        $mkWithCplCount = 0;
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_cpl_mappings')) {
            $mkWithCplCount = (int) CourseCplMapping::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->when($cplIds !== [], static fn ($q) => $q->whereIn('study_program_cpl_id', $cplIds))
                ->distinct()
                ->count('course_id');

            if ($cplIds !== []) {
                $cplToMandatoryMkMapped = (int) CourseCplMapping::query()
                    ->whereIn('course_id', $mandatoryCourseIds)
                    ->whereIn('study_program_cpl_id', $cplIds)
                    ->distinct()
                    ->count('study_program_cpl_id');
            }
        }

        // 5. CPMK on Mandatory Courses
        $mkWithCpmkCount = 0;
        $totalCpmkCount = 0;
        $cpmkIds = [];
        $cpmkTargetedCount = 0;
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_cpmks')) {
            $cpmkRows = CourseCpmk::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->get();

            $totalCpmkCount = $cpmkRows->count();
            $mkWithCpmkCount = $cpmkRows->pluck('course_id')->unique()->count();
            $cpmkIds = $cpmkRows->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            if (Schema::hasColumn('course_cpmks', 'target_score')) {
                $cpmkTargetedCount = $cpmkRows
                    ->filter(static fn (CourseCpmk $row): bool => (float) ($row->getAttribute('target_score') ?? 0) > 0)
                    ->count();
            }
        }

        // Optional CPMK -> CPL mapping table
        $cpmkToCplCount = 0;
        if ($cpmkIds !== [] && Schema::hasTable('course_cpmk_cpls')) {
            $cpmkToCplCount = (int) DB::table('course_cpmk_cpls')
                ->whereIn('course_cpmk_id', $cpmkIds)
                ->distinct()
                ->count('course_cpmk_id');
        } elseif ($cpmkIds !== [] && Schema::hasTable('course_cpmk_cpl_mappings')) {
            $cpmkToCplCount = (int) DB::table('course_cpmk_cpl_mappings')
                ->whereIn('course_cpmk_id', $cpmkIds)
                ->distinct()
                ->count('course_cpmk_id');
        }

        // 6. Optional Sub-CPMK tables
        $mkWithSubCpmkCount = 0;
        $totalSubCpmkCount = 0;
        $subCpmkToCplCount = 0;
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_sub_cpmks')) {
            $subRows = DB::table('course_sub_cpmks')
                ->whereIn('course_id', $mandatoryCourseIds)
                ->get();
            $totalSubCpmkCount = $subRows->count();
            $mkWithSubCpmkCount = $subRows->pluck('course_id')->unique()->count();

            if (Schema::hasTable('course_sub_cpmk_cpls')) {
                $subIds = $subRows->pluck('id')->all();
                if ($subIds !== []) {
                    $subCpmkToCplCount = (int) DB::table('course_sub_cpmk_cpls')
                        ->whereIn('course_sub_cpmk_id', $subIds)
                        ->distinct()
                        ->count('course_sub_cpmk_id');
                }
            }
        }

        // 7. RPS on Mandatory Courses (course_rps or course_learning_plans)
        $rpsCourseIds = [];
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_rps')) {
            foreach (CourseRps::query()->whereIn('course_id', $mandatoryCourseIds)->pluck('course_id') as $cid) {
                $rpsCourseIds[(int) $cid] = true;
            }
        }
        if ($mandatoryCourseIds !== [] && Schema::hasTable('course_learning_plans')) {
            foreach (CourseLearningPlan::query()->whereIn('course_id', $mandatoryCourseIds)->distinct()->pluck('course_id') as $cid) {
                $rpsCourseIds[(int) $cid] = true;
            }
        }
        $mkWithRpsCount = count($rpsCourseIds);

        // 8. CPMK Assessments (requires CPMK + evaluation components or dedicated CPMK assessment table)
        $cpmkAssessedCount = 0;
        if ($cpmkIds !== [] && Schema::hasTable('course_cpmk_assessments')) {
            $cpmkAssessedCount = (int) DB::table('course_cpmk_assessments')
                ->whereIn('course_cpmk_id', $cpmkIds)
                ->distinct()
                ->count('course_cpmk_id');
        } elseif ($cpmkIds !== [] && $mandatoryCourseIds !== [] && Schema::hasTable('course_evaluation_components')) {
            $evalCourseIds = CourseEvaluationComponent::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->where('weight', '>', 0)
                ->distinct()
                ->pluck('course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if ($evalCourseIds !== []) {
                $cpmkAssessedCount = CourseCpmk::query()
                    ->whereIn('course_id', $evalCourseIds)
                    ->count();
            }
        }

        // 9. Implementation Metrics (Lecture Classes & Graded Enrollments)
        $implementedSemesters = 0;
        $evaluatedCoursesCount = 0;
        $assessedStudents = 0;

        if ($mandatoryCourseIds !== [] && Schema::hasTable('lecture_classes')) {
            $classRows = LectureClass::query()
                ->withoutUnitScope()
                ->where('study_program_id', $studyProgramId)
                ->whereIn('course_id', $mandatoryCourseIds)
                ->when(
                    $curriculumYear !== '' && Schema::hasColumn('lecture_classes', 'curriculum_year'),
                    static fn ($q) => $q->where('curriculum_year', $curriculumYear),
                )
                ->get(['id', 'course_id', 'ref_academic_period_id']);

            $implementedSemesters = $classRows->pluck('ref_academic_period_id')->filter()->unique()->count();
            $classIds = $classRows->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            if ($classIds !== [] && Schema::hasTable('lecture_class_enrollments')) {
                $gradedEnrollments = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', $classIds)
                    ->whereNotNull('final_score')
                    ->get(['lecture_class_id', 'student_id']);

                $assessedStudents = $gradedEnrollments->pluck('student_id')->filter()->unique()->count();
                $gradedClassIds = $gradedEnrollments->pluck('lecture_class_id')->unique()->flip()->all();

                $evaluatedCourseIds = [];
                foreach ($classRows as $cls) {
                    if (isset($gradedClassIds[(int) $cls->getKey()])) {
                        $evaluatedCourseIds[(int) $cls->course_id] = true;
                    }
                }
                $evaluatedCoursesCount = count($evaluatedCourseIds);
            }
        }

        // 10. Optional CPL Attainment Score
        $cplAttainmentScore = null;
        if ($cplIds !== [] && Schema::hasTable('student_cpl_scores')) {
            $avgVal = DB::table('student_cpl_scores')
                ->whereIn('study_program_cpl_id', $cplIds)
                ->avg('score');
            if ($avgVal !== null) {
                $cplAttainmentScore = round((float) $avgVal, 1);
            }
        }

        // Compute percentage indicators
        $cplToPlPct = $this->safePercent($cplToPlMapped, $cplCount);
        $cplToMandatoryMkPct = $this->safePercent($cplToMandatoryMkMapped, $cplCount);
        $mkWithCplPct = $this->safePercent($mkWithCplCount, $mandatoryMkCount);
        $mkWithCpmkPct = $this->safePercent($mkWithCpmkCount, $mandatoryMkCount);
        $cpmkToCplPct = $this->safePercent($cpmkToCplCount, $totalCpmkCount);
        $mkWithRpsPct = $this->safePercent($mkWithRpsCount, $mandatoryMkCount);

        $cplTargetedPct = $this->safePercent($cplTargeted, $cplCount);
        $cpmkTargetedPct = $this->safePercent($cpmkTargetedCount, $totalCpmkCount);
        $cpmkAssessedPct = $this->safePercent($cpmkAssessedCount, $totalCpmkCount);
        $evaluatedCoursesPct = $this->safePercent($evaluatedCoursesCount, $mandatoryMkCount);

        $mkWithSubCpmkPct = $this->safePercent($mkWithSubCpmkCount, $mandatoryMkCount);
        $subCpmkToCplPct = $this->safePercent($subCpmkToCplCount, $totalSubCpmkCount);

        // Compute Design Score (6 indicators), Assessment Score (4 indicators), and Readiness Score
        $designScore = round((
            ($cplToPlPct ?? 0.0)
            + ($cplToMandatoryMkPct ?? 0.0)
            + ($mkWithCplPct ?? 0.0)
            + ($mkWithCpmkPct ?? 0.0)
            + ($cpmkToCplPct ?? 0.0)
            + ($mkWithRpsPct ?? 0.0)
        ) / 6.0, 1);

        $assessmentScore = round((
            ($cplTargetedPct ?? 0.0)
            + ($cpmkTargetedPct ?? 0.0)
            + ($cpmkAssessedPct ?? 0.0)
            + ($evaluatedCoursesPct ?? 0.0)
        ) / 4.0, 1);

        $isObe = $plCount > 0
            || $cplCount > 0
            || $mkWithCplCount > 0
            || $mkWithCpmkCount > 0;

        $readinessScore = round(($designScore * 0.6) + ($assessmentScore * 0.4), 1);

        $stageKey = match (true) {
            $readinessScore >= 80.0 => self::STAGE_READY,
            $assessmentScore > 0.0 || ($implementedSemesters > 0 && $designScore >= 50.0) => self::STAGE_IMPLEMENTATION,
            $isObe || $designScore > 0.0 => self::STAGE_DESIGN,
            default => self::STAGE_NOT_STARTED,
        };

        $stageLabel = match ($stageKey) {
            self::STAGE_READY => __('curriculum_obe.statuses.ready'),
            self::STAGE_IMPLEMENTATION => __('curriculum_obe.statuses.implementation'),
            self::STAGE_DESIGN => __('curriculum_obe.statuses.design'),
            default => __('curriculum_obe.statuses.not_started'),
        };

        $stageColor = match ($stageKey) {
            self::STAGE_READY => 'success',
            self::STAGE_IMPLEMENTATION => 'info',
            self::STAGE_DESIGN => 'warning',
            default => 'gray',
        };

        $nextActions = $this->resolveNextActionsList(
            isObe: $isObe,
            plCount: $plCount,
            cplCount: $cplCount,
            mandatoryMkCount: $mandatoryMkCount,
            cplToPlPct: $cplToPlPct,
            cplToMandatoryMkPct: $cplToMandatoryMkPct,
            mkWithCplPct: $mkWithCplPct,
            mkWithCpmkPct: $mkWithCpmkPct,
            cpmkToCplPct: $cpmkToCplPct,
            mkWithRpsPct: $mkWithRpsPct,
            cplTargetedPct: $cplTargetedPct,
            cpmkTargetedPct: $cpmkTargetedPct,
            cpmkAssessedPct: $cpmkAssessedPct,
            evaluatedCoursesPct: $evaluatedCoursesPct,
        );

        $metrics = [
            'is_obe' => $isObe,
            'obe_label' => $isObe ? __('curriculum_obe.statuses.obe') : __('curriculum_obe.statuses.non_obe'),
            'obe_color' => $isObe ? 'success' : 'gray',

            'pl_count' => $plCount,
            'cpl_count' => $cplCount,
            'cpl_to_pl_mapped' => $cplToPlMapped,
            'cpl_to_mandatory_mk_mapped' => $cplToMandatoryMkMapped,
            'cpl_targeted' => $cplTargeted,

            'mandatory_mk_count' => $mandatoryMkCount,
            'total_mk_count' => $totalMkCount,
            'mk_with_cpl_count' => $mkWithCplCount,
            'mk_with_cpmk_count' => $mkWithCpmkCount,
            'total_cpmk_count' => $totalCpmkCount,
            'cpmk_to_cpl_count' => $cpmkToCplCount,
            'mk_with_sub_cpmk_count' => $mkWithSubCpmkCount,
            'total_sub_cpmk_count' => $totalSubCpmkCount,
            'sub_cpmk_to_cpl_count' => $subCpmkToCplCount,
            'mk_with_rps_count' => $mkWithRpsCount,
            'cpmk_targeted_count' => $cpmkTargetedCount,
            'cpmk_assessed_count' => $cpmkAssessedCount,
            'evaluated_courses_count' => $evaluatedCoursesCount,

            'cpl_to_pl_pct' => $cplToPlPct ?? 0.0,
            'cpl_to_mandatory_mk_pct' => $cplToMandatoryMkPct ?? 0.0,
            'mk_with_cpl_pct' => $mkWithCplPct ?? 0.0,
            'mk_with_cpmk_pct' => $mkWithCpmkPct ?? 0.0,
            'cpmk_to_cpl_pct' => $cpmkToCplPct ?? 0.0,
            'mk_with_sub_cpmk_pct' => $mkWithSubCpmkPct ?? 0.0,
            'sub_cpmk_to_cpl_pct' => $subCpmkToCplPct ?? 0.0,
            'mk_with_rps_pct' => $mkWithRpsPct ?? 0.0,
            'cpl_targeted_pct' => $cplTargetedPct ?? 0.0,
            'cpmk_targeted_pct' => $cpmkTargetedPct ?? 0.0,
            'cpmk_assessed_pct' => $cpmkAssessedPct ?? 0.0,

            // Nullable raw percents for '-' vs '0,0%' chip distinction inside Detail Modal
            'raw_pcts' => [
                'cpl_to_pl' => $cplToPlPct,
                'cpl_to_mandatory_mk' => $cplToMandatoryMkPct,
                'mk_with_cpl' => $mkWithCplPct,
                'mk_with_cpmk' => $mkWithCpmkPct,
                'cpmk_to_cpl' => $cpmkToCplPct,
                'mk_with_rps' => $mkWithRpsPct,
                'cpl_targeted' => $cplTargetedPct,
                'cpmk_targeted' => $cpmkTargetedPct,
                'cpmk_assessed' => $cpmkAssessedPct,
                'evaluated_courses' => $evaluatedCoursesPct,
                'mk_with_sub_cpmk' => $mkWithSubCpmkPct,
                'sub_cpmk_to_cpl' => $subCpmkToCplPct,
            ],

            'implemented_semesters' => $implementedSemesters,
            'evaluated_courses_pct' => $evaluatedCoursesPct ?? 0.0,
            'assessed_students' => $assessedStudents,

            'cpl_attainment_score' => $cplAttainmentScore,
            'cpl_attainment_label' => $cplAttainmentScore !== null
                ? $this->formatPercent($cplAttainmentScore)
                : __('curriculum_obe.table.no_cpl_score'),

            'stage_key' => $stageKey,
            'stage_label' => $stageLabel,
            'stage_color' => $stageColor,
            'readiness_score' => $readinessScore,
            'design_score' => $designScore,
            'assessment_score' => $assessmentScore,
            'readiness_formatted' => $this->formatPercent($readinessScore),
            'design_formatted' => $this->formatPercent($designScore),
            'assessment_formatted' => $this->formatPercent($assessmentScore),

            'next_action_primary' => $nextActions[0] ?? __('curriculum_obe.next_actions.ready'),
            'next_action_extra_count' => max(0, count($nextActions) - 1),
        ];

        $this->rowMetricsCache[$curriculumId] = $metrics;

        return $metrics;
    }

    /**
     * Build the complete 7-tab view-ready payload for the Detail Kurikulum modal.
     *
     * @return array<string, mixed>
     */
    public function buildCurriculumDetailPayload(int $curriculumId): array
    {
        if ($curriculumId <= 0 || ! Schema::hasTable('study_program_curricula')) {
            return ['found' => false];
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty'])
            ->find($curriculumId);

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return ['found' => false];
        }

        $metrics = $this->buildRowMetrics($curriculum);
        $program = $curriculum->studyProgram;
        $programDisplay = $this->formatProgramHeadline($program);
        $programCode = (string) ($program?->code ?: '-');

        $readinessGroups = $this->buildReadinessIndicatorGroups($metrics);
        $perSemester = $this->buildPerSemesterTabRows($curriculum);
        $capaianCpl = $this->buildCapaianCplTabRows($curriculum);
        $pengukuranCpl = $this->buildPengukuranCplTabRows($curriculum);
        $capaianPl = $this->buildCapaianPlTabRows($curriculum);
        $temuanTindakan = $this->buildFindingsTabRows($metrics, $readinessGroups);
        $analisisLengkap = $this->buildFullAnalysisTabData($metrics);

        return [
            'found' => true,
            'curriculum_id' => $curriculumId,
            'title' => __('curriculum_obe.modal.title_format', ['program' => $programDisplay]),
            'subtitle' => __('curriculum_obe.modal.subtitle_format', [
                'year' => $curriculum->curriculum_year,
                'code' => $programCode,
            ]),
            'obe_label' => $metrics['obe_label'],
            'obe_color' => $metrics['obe_color'],
            'stage_key' => $metrics['stage_key'],
            'stage_label' => $metrics['stage_label'],
            'stage_color' => $metrics['stage_color'],
            'readiness_formatted' => $metrics['readiness_formatted'],
            'design_formatted' => $metrics['design_formatted'],
            'assessment_formatted' => $metrics['assessment_formatted'],
            'score_summary' => __('curriculum_obe.modal.score_summary', [
                'readiness' => $metrics['readiness_formatted'],
                'design' => $metrics['design_formatted'],
                'assessment' => $metrics['assessment_formatted'],
            ]),
            'findings_count' => count($temuanTindakan),

            // 7 Modal Tab Payloads
            'readiness_groups' => $readinessGroups,
            'per_semester' => $perSemester,
            'capaian_cpl' => $capaianCpl,
            'pengukuran_cpl' => $pengukuranCpl,
            'capaian_pl' => $capaianPl,
            'analisis_lengkap' => $analisisLengkap,
            'temuan_tindakan' => $temuanTindakan,
        ];
    }

    /**
     * Render a compact 2-line column header (title + optional muted sublabel) for the native Filament Table.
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
     * Column 1: PROGRAM STUDI (bold "{Jenjang} · {Prodi}" + muted code below).
     */
    public function renderProgramCellHtml(StudyProgramCurriculum $curriculum): HtmlString
    {
        $program = $curriculum->studyProgram;
        $headline = $this->formatProgramHeadline($program);
        $code = (string) ($program?->code ?: $curriculum->getAttribute('prodi_code') ?: '-');

        return new HtmlString(
            '<div style="display: grid; gap: 0.15rem; min-width: 10.5rem;">'
            .'<span style="font-weight: 700; font-size: 0.8125rem; line-height: 1.3;">'.e($headline).'</span>'
            .'<span style="font-size: 0.72rem; opacity: 0.68; font-variant-numeric: tabular-nums;">'.e($code).'</span>'
            .'</div>'
        );
    }

    /**
     * Column 2: KURIKULUM (bold year + soft OBE / Non OBE pill).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderCurriculumCellHtml(StudyProgramCurriculum $curriculum, array $metrics): HtmlString
    {
        $isObe = (bool) ($metrics['is_obe'] ?? false);
        $badgeBg = $isObe ? 'rgba(22, 163, 74, 0.14)' : 'rgba(100, 116, 139, 0.14)';
        $badgeFg = $isObe ? '#15803D' : '#64748B';

        return new HtmlString(
            '<div style="display: inline-flex; flex-direction: column; align-items: flex-start; gap: 0.25rem; min-width: 4.5rem;">'
            .'<span style="font-weight: 700; font-size: 0.85rem; font-variant-numeric: tabular-nums;">'.e((string) $curriculum->curriculum_year).'</span>'
            .'<span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; background: '.$badgeBg.'; color: '.$badgeFg.'; white-space: nowrap;">'.e((string) $metrics['obe_label']).'</span>'
            .'</div>'
        );
    }

    /**
     * Column 3: PROFIL LULUSAN & CPL (5 aligned micro-rows).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderPlCplCellHtml(array $metrics): HtmlString
    {
        $cplCount = (int) ($metrics['cpl_count'] ?? 0);
        $rows = [
            [__('curriculum_obe.table.micro.pl'), (string) ($metrics['pl_count'] ?? 0)],
            [__('curriculum_obe.table.micro.cpl'), (string) $cplCount],
            [__('curriculum_obe.table.micro.cpl_to_pl'), sprintf('%d / %d', (int) ($metrics['cpl_to_pl_mapped'] ?? 0), $cplCount)],
            [__('curriculum_obe.table.micro.cpl_to_mk'), sprintf('%d / %d', (int) ($metrics['cpl_to_mandatory_mk_mapped'] ?? 0), $cplCount)],
            [__('curriculum_obe.table.micro.cpl_targeted'), sprintf('%d / %d', (int) ($metrics['cpl_targeted'] ?? 0), $cplCount)],
        ];

        return $this->renderMicroRowsHtml($rows, '9.5rem');
    }

    /**
     * Column 4: MK WAJIB (8 aligned micro-rows).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderMandatoryMkCellHtml(array $metrics): HtmlString
    {
        $rows = [
            [__('curriculum_obe.table.micro.mandatory_total'), sprintf('%d / %d', (int) ($metrics['mandatory_mk_count'] ?? 0), (int) ($metrics['total_mk_count'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_cpl'), $this->formatPercent((float) ($metrics['mk_with_cpl_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_cpmk'), $this->formatPercent((float) ($metrics['mk_with_cpmk_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.cpmk_to_cpl'), $this->formatPercent((float) ($metrics['cpmk_to_cpl_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_sub_cpmk'), $this->formatPercent((float) ($metrics['mk_with_sub_cpmk_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.sub_cpmk_to_cpl'), $this->formatPercent((float) ($metrics['sub_cpmk_to_cpl_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.mk_with_rps'), $this->formatPercent((float) ($metrics['mk_with_rps_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.cpmk_assessed'), $this->formatPercent((float) ($metrics['cpmk_assessed_pct'] ?? 0))],
        ];

        return $this->renderMicroRowsHtml($rows, '11.5rem');
    }

    /**
     * Column 5: IMPLEMENTASI (3 aligned micro-rows).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderImplementationCellHtml(array $metrics): HtmlString
    {
        $rows = [
            [__('curriculum_obe.table.micro.semesters'), (string) ($metrics['implemented_semesters'] ?? 0)],
            [__('curriculum_obe.table.micro.evaluated_mk'), $this->formatPercent((float) ($metrics['evaluated_courses_pct'] ?? 0))],
            [__('curriculum_obe.table.micro.assessed_students'), (string) ($metrics['assessed_students'] ?? 0)],
        ];

        return $this->renderMicroRowsHtml($rows, '8.5rem');
    }

    /**
     * Column 6: CAPAIAN CPL ("Belum ada nilai CPL" or formatted score badge).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderCplAttainmentCellHtml(array $metrics): HtmlString
    {
        $score = $metrics['cpl_attainment_score'] ?? null;
        if ($score === null) {
            return new HtmlString(
                '<span style="font-size: 0.75rem; opacity: 0.65; line-height: 1.35;">'.e((string) $metrics['cpl_attainment_label']).'</span>'
            );
        }

        $scoreFloat = (float) $score;
        $bg = $scoreFloat >= 80.0 ? 'rgba(22, 163, 74, 0.14)' : ($scoreFloat >= 60.0 ? 'rgba(217, 119, 6, 0.14)' : 'rgba(220, 38, 38, 0.14)');
        $fg = $scoreFloat >= 80.0 ? '#15803D' : ($scoreFloat >= 60.0 ? '#B45309' : '#DC2626');

        return new HtmlString(
            '<span style="display: inline-flex; align-items: center; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; font-variant-numeric: tabular-nums; background: '.$bg.'; color: '.$fg.';">'
            .e((string) $metrics['cpl_attainment_label'])
            .'</span>'
        );
    }

    /**
     * Column 7: TAHAP & KESIAPAN (stage badge + % + slim progress bar + Desain & Asesmen %).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderStageReadinessCellHtml(array $metrics): HtmlString
    {
        $stageKey = (string) ($metrics['stage_key'] ?? self::STAGE_NOT_STARTED);
        [$badgeBg, $badgeFg, $barColor] = match ($stageKey) {
            self::STAGE_READY => ['rgba(22, 163, 74, 0.14)', '#15803D', '#16A34A'],
            self::STAGE_IMPLEMENTATION => ['rgba(37, 99, 235, 0.14)', '#1D4ED8', '#2563EB'],
            self::STAGE_DESIGN => ['rgba(217, 119, 6, 0.14)', '#B45309', '#D97706'],
            default => ['rgba(100, 116, 139, 0.14)', '#64748B', '#94A3B8'],
        };

        $readinessWidth = max(0, min(100, (int) round((float) ($metrics['readiness_score'] ?? 0))));
        $designLabel = __('curriculum_obe.table.micro.design_short');
        $assessmentLabel = __('curriculum_obe.table.micro.assessment_short');

        return new HtmlString(
            '<div style="display: grid; gap: 0.3rem; min-width: 9rem;">'
            .'<div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem;">'
            .'<span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; background: '.$badgeBg.'; color: '.$badgeFg.'; white-space: nowrap;">'.e((string) $metrics['stage_label']).'</span>'
            .'<span style="font-size: 0.78rem; font-weight: 700; font-variant-numeric: tabular-nums;">'.e((string) $metrics['readiness_formatted']).'</span>'
            .'</div>'
            .'<div style="width: 100%; height: 0.35rem; border-radius: 9999px; background: rgba(148, 163, 184, 0.25); overflow: hidden;">'
            .'<div style="width: '.$readinessWidth.'%; height: 100%; border-radius: 9999px; background: '.$barColor.';"></div>'
            .'</div>'
            .'<div style="display: flex; flex-wrap: wrap; gap: 0.45rem; font-size: 0.69rem; opacity: 0.75; font-variant-numeric: tabular-nums;">'
            .'<span>'.e($designLabel).' '.e((string) $metrics['design_formatted']).'</span>'
            .'<span>·</span>'
            .'<span>'.e($assessmentLabel).' '.e((string) $metrics['assessment_formatted']).'</span>'
            .'</div>'
            .'</div>'
        );
    }

    /**
     * Column 8: TINDAKAN BERIKUTNYA (muted primary-colored recommendation label + optional "+N tindakan lain", non-clickable).
     *
     * @param  array<string, mixed>  $metrics
     */
    public function renderNextActionCellHtml(array $metrics): HtmlString
    {
        $primary = (string) ($metrics['next_action_primary'] ?? __('curriculum_obe.next_actions.ready'));
        $extraCount = (int) ($metrics['next_action_extra_count'] ?? 0);

        $html = '<div style="display: grid; gap: 0.2rem; min-width: 9rem;">'
            .'<span style="font-size: 0.76rem; font-weight: 600; color: var(--primary-600); opacity: 0.82; line-height: 1.35;">'
            .e($primary)
            .'</span>';

        if ($extraCount > 0) {
            $html .= '<span style="font-size: 0.69rem; opacity: 0.65;">'
                .e(__('curriculum_obe.table.micro.more_actions', ['count' => $extraCount]))
                .'</span>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Format a floating-point percentage using Indonesian decimal comma ("0,0%").
     */
    public function formatPercent(float $value): string
    {
        return number_format($value, 1, ',', '.').'%';
    }

    /**
     * Format a Carbon timestamp into Indonesian display format (e.g. "30 Des 2026, 15.55 WIB").
     */
    public function formatIndonesianTimestamp(Carbon $timestamp): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $monthLabel = $months[(int) $timestamp->format('n')] ?? $timestamp->format('M');

        return sprintf(
            '%s %s %s, %s WIB',
            $timestamp->format('d'),
            $monthLabel,
            $timestamp->format('Y'),
            $timestamp->format('H.i'),
        );
    }

    /**
     * Format "{Jenjang} · {Prodi}" headline cleanly from a StudyProgram model.
     */
    public function formatProgramHeadline(?StudyProgram $program): string
    {
        if (! $program instanceof StudyProgram) {
            return '-';
        }

        $degree = trim((string) ($program->degree_level ?? ''));
        $name = trim((string) ($program->name ?? ''));

        if ($degree !== '' && $name !== '') {
            return sprintf('%s · %s', $degree, $name);
        }

        return $name !== '' ? $name : '-';
    }

    /**
     * Resolve all active study programs matching the selected Unit Kerja and Jenjang filters.
     *
     * @return Collection<int, StudyProgram>
     */
    public function resolveScopedStudyPrograms(string $unitKey, ?int $educationLevelId = null): Collection
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return collect();
        }

        [$unitType, $unitId] = $this->unitSettingService->parseUnitKey($unitKey);

        $query = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty')
            ->where('is_active', true);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId !== null) {
            $query->where('faculty_id', $unitId);
        } elseif ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId !== null) {
            $query->whereKey($unitId);
        }

        if ($educationLevelId !== null && Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()->find($educationLevelId);
            if ($level instanceof RefEducationLevel && filled($level->code)) {
                $query->whereRaw('UPPER(degree_level) = ?', [strtoupper(trim((string) $level->code))]);
            }
        }

        return $query->orderBy('faculty_id')->orderBy('code')->get();
    }

    /**
     * Build the base joined StudyProgramCurriculum query applying Unit Kerja, Year, and Jenjang filters.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<StudyProgramCurriculum>
     */
    public function buildBaseCurriculumQuery(array $filters): Builder
    {
        $unitKey = $this->stringifyEnumOrScalar($filters['unit_key'] ?? null);
        $yearFilter = $this->stringifyEnumOrScalar($filters['curriculum_year'] ?? null);
        $educationLevelId = is_numeric($filters['education_level_id'] ?? null)
            ? (int) $filters['education_level_id']
            : null;

        [$unitType, $unitId] = $this->unitSettingService->parseUnitKey($unitKey);

        $query = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty'])
            ->leftJoin('ref_study_programs', 'ref_study_programs.id', '=', 'study_program_curricula.study_program_id')
            ->leftJoin('ref_faculties', 'ref_faculties.id', '=', 'ref_study_programs.faculty_id')
            ->select([
                'study_program_curricula.*',
                'ref_faculties.name as faculty_group_name',
                'ref_study_programs.name as prodi_sort_name',
                'ref_study_programs.degree_level as prodi_degree_level',
                'ref_study_programs.code as prodi_code',
            ])
            ->where('ref_study_programs.is_active', true);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId !== null) {
            $query->where('ref_study_programs.faculty_id', $unitId);
        } elseif ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId !== null) {
            $query->where('study_program_curricula.study_program_id', $unitId);
        }

        if ($yearFilter !== '') {
            $query->where('study_program_curricula.curriculum_year', $yearFilter);
        }

        if ($educationLevelId !== null && Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()->find($educationLevelId);
            if ($level instanceof RefEducationLevel && filled($level->code)) {
                $query->whereRaw('UPPER(ref_study_programs.degree_level) = ?', [strtoupper(trim((string) $level->code))]);
            }
        }

        return $query;
    }

    /**
     * Check whether a computed curriculum metrics array matches the selected Status Kurikulum filter.
     *
     * @param  array<string, mixed>  $metrics
     */
    public function matchesStatusFilter(array $metrics, string $statusFilter): bool
    {
        return match ($statusFilter) {
            self::STATUS_OBE => (bool) ($metrics['is_obe'] ?? false),
            self::STATUS_NON_OBE => ! (bool) ($metrics['is_obe'] ?? false),
            self::STAGE_NOT_STARTED,
            self::STAGE_DESIGN,
            self::STAGE_IMPLEMENTATION,
            self::STAGE_READY => (string) ($metrics['stage_key'] ?? '') === $statusFilter,
            default => true,
        };
    }

    /**
     * Build the exact 3 groups & 12 indicator rows for Modal Tab 1 (Kesiapan).
     *
     * @param  array<string, mixed>  $metrics
     * @return list<array<string, mixed>>
     */
    public function buildReadinessIndicatorGroups(array $metrics): array
    {
        $rawPcts = (array) ($metrics['raw_pcts'] ?? []);
        $cplCount = (int) ($metrics['cpl_count'] ?? 0);
        $mandatoryMkCount = (int) ($metrics['mandatory_mk_count'] ?? 0);
        $totalCpmkCount = (int) ($metrics['total_cpmk_count'] ?? 0);
        $totalSubCpmkCount = (int) ($metrics['total_sub_cpmk_count'] ?? 0);

        $designScore = (float) ($metrics['design_score'] ?? 0.0);
        $assessmentScore = (float) ($metrics['assessment_score'] ?? 0.0);

        return [
            [
                'key' => 'design',
                'title' => __('curriculum_obe.modal.readiness.groups.design'),
                'score_label' => $this->formatPercent($designScore),
                'score_color' => $this->resolvePercentageColor($designScore),
                'rows' => [
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.cpl_to_pl'),
                        numerator: (int) ($metrics['cpl_to_pl_mapped'] ?? 0),
                        denominator: $cplCount,
                        rawPct: $rawPcts['cpl_to_pl'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.manajemen_capaian'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.cpl_to_mandatory_mk'),
                        numerator: (int) ($metrics['cpl_to_mandatory_mk_mapped'] ?? 0),
                        denominator: $cplCount,
                        rawPct: $rawPcts['cpl_to_mandatory_mk'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.pemetaan_cpl_mk'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.mk_with_cpl'),
                        numerator: (int) ($metrics['mk_with_cpl_count'] ?? 0),
                        denominator: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_cpl'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.pemetaan_cpl_mk'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.mk_with_cpmk'),
                        numerator: (int) ($metrics['mk_with_cpmk_count'] ?? 0),
                        denominator: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_cpmk'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.kurikulum_prodi_mk'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.cpmk_to_cpl'),
                        numerator: (int) ($metrics['cpmk_to_cpl_count'] ?? 0),
                        denominator: $totalCpmkCount,
                        rawPct: $rawPcts['cpmk_to_cpl'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.kurikulum_prodi_mk'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.mk_with_rps'),
                        numerator: (int) ($metrics['mk_with_rps_count'] ?? 0),
                        denominator: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_rps'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.kurikulum_prodi_mk'),
                    ),
                ],
            ],
            [
                'key' => 'assessment',
                'title' => __('curriculum_obe.modal.readiness.groups.assessment'),
                'score_label' => $this->formatPercent($assessmentScore),
                'score_color' => $this->resolvePercentageColor($assessmentScore),
                'rows' => [
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.cpl_realistic_target'),
                        numerator: (int) ($metrics['cpl_targeted'] ?? 0),
                        denominator: $cplCount,
                        rawPct: $rawPcts['cpl_targeted'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.manajemen_cpl'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.cpmk_realistic_target'),
                        numerator: (int) ($metrics['cpmk_targeted_count'] ?? 0),
                        denominator: $totalCpmkCount,
                        rawPct: $rawPcts['cpmk_targeted'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.tahun_kurikulum'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.cpmk_has_assessment'),
                        numerator: (int) ($metrics['cpmk_assessed_count'] ?? 0),
                        denominator: $totalCpmkCount,
                        rawPct: $rawPcts['cpmk_assessed'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.kurikulum_prodi'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.mk_evaluated'),
                        numerator: (int) ($metrics['evaluated_courses_count'] ?? 0),
                        denominator: $mandatoryMkCount,
                        rawPct: $rawPcts['evaluated_courses'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.dari_nilai_kelas'),
                    ),
                ],
            ],
            [
                'key' => 'sub_cpmk',
                'title' => __('curriculum_obe.modal.readiness.groups.sub_cpmk'),
                'score_label' => __('curriculum_obe.modal.not_scored_badge'),
                'score_color' => 'gray',
                'rows' => [
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.mk_with_sub_cpmk'),
                        numerator: (int) ($metrics['mk_with_sub_cpmk_count'] ?? 0),
                        denominator: $mandatoryMkCount,
                        rawPct: $rawPcts['mk_with_sub_cpmk'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.kurikulum_prodi'),
                    ),
                    $this->makeIndicatorRow(
                        label: __('curriculum_obe.modal.readiness.indicators.sub_cpmk_to_cpl'),
                        numerator: (int) ($metrics['sub_cpmk_to_cpl_count'] ?? 0),
                        denominator: $totalSubCpmkCount,
                        rawPct: $rawPcts['sub_cpmk_to_cpl'] ?? null,
                        sourcePage: __('curriculum_obe.modal.readiness.sources.kurikulum_prodi'),
                    ),
                ],
            ],
        ];
    }

    /**
     * Build Tab 2 (Per Semester) rows grouped by semester 1..8.
     *
     * @return list<array<string, mixed>>
     */
    public function buildPerSemesterTabRows(StudyProgramCurriculum $curriculum): array
    {
        if (! Schema::hasTable('study_program_curriculum_courses')) {
            return [];
        }

        $items = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->with('course:id,code,name,credits,total_credits')
            ->orderBy('semester')
            ->get();

        if ($items->isEmpty()) {
            return [];
        }

        $courseIds = $items->pluck('course_id')->unique()->map(static fn (mixed $id): int => (int) $id)->all();
        $withCpl = Schema::hasTable('course_cpl_mappings')
            ? CourseCplMapping::query()->whereIn('course_id', $courseIds)->distinct()->pluck('course_id')->flip()->all()
            : [];
        $withCpmk = Schema::hasTable('course_cpmks')
            ? CourseCpmk::query()->whereIn('course_id', $courseIds)->distinct()->pluck('course_id')->flip()->all()
            : [];
        $withRps = [];
        if (Schema::hasTable('course_rps')) {
            foreach (CourseRps::query()->whereIn('course_id', $courseIds)->pluck('course_id') as $cid) {
                $withRps[(int) $cid] = true;
            }
        }
        if (Schema::hasTable('course_learning_plans')) {
            foreach (CourseLearningPlan::query()->whereIn('course_id', $courseIds)->distinct()->pluck('course_id') as $cid) {
                $withRps[(int) $cid] = true;
            }
        }

        $rows = [];
        foreach ($items->groupBy('semester') as $semester => $group) {
            $mandatoryCount = 0;
            $electiveCount = 0;
            $totalCredits = 0.0;
            $cplCount = 0;
            $cpmkCount = 0;
            $rpsCount = 0;

            foreach ($group as $item) {
                $cid = (int) $item->course_id;
                if ((bool) $item->is_mandatory) {
                    $mandatoryCount++;
                } else {
                    $electiveCount++;
                }

                $credits = (float) ($item->course?->credits ?? 0);
                if ($credits <= 0) {
                    $credits = (float) ($item->course?->total_credits ?? 0);
                }
                $totalCredits += $credits;

                if (isset($withCpl[$cid])) {
                    $cplCount++;
                }
                if (isset($withCpmk[$cid])) {
                    $cpmkCount++;
                }
                if (isset($withRps[$cid])) {
                    $rpsCount++;
                }
            }

            $rows[] = [
                'semester' => (int) $semester,
                'semester_label' => __('curriculum_obe.modal.per_semester.semester_label', ['number' => (int) $semester]),
                'mandatory_count' => $mandatoryCount,
                'elective_count' => $electiveCount,
                'total_credits' => number_format($totalCredits, 0, ',', '.'),
                'cpl_mapped_count' => $cplCount,
                'cpmk_count' => $cpmkCount,
                'rps_count' => $rpsCount,
            ];
        }

        return $rows;
    }

    /**
     * Build Tab 3 (Capaian CPL) rows from StudyProgramCpl records.
     *
     * @return list<array<string, mixed>>
     */
    public function buildCapaianCplTabRows(StudyProgramCurriculum $curriculum): array
    {
        if (! Schema::hasTable('study_program_cpls')) {
            return [];
        }

        $cpls = StudyProgramCpl::query()
            ->where('study_program_id', $curriculum->study_program_id)
            ->where('curriculum_year', $curriculum->curriculum_year)
            ->with('universityCpl:id,target_score')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        if ($cpls->isEmpty()) {
            return [];
        }

        $mandatoryCourseIds = Schema::hasTable('study_program_curriculum_courses')
            ? StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('is_active', true)
                ->where('is_mandatory', true)
                ->pluck('course_id')
                ->all()
            : [];

        $mkCountsByCpl = ($mandatoryCourseIds !== [] && Schema::hasTable('course_cpl_mappings'))
            ? CourseCplMapping::query()
                ->whereIn('course_id', $mandatoryCourseIds)
                ->whereIn('study_program_cpl_id', $cpls->pluck('id')->all())
                ->selectRaw('study_program_cpl_id, COUNT(DISTINCT course_id) as cnt')
                ->groupBy('study_program_cpl_id')
                ->pluck('cnt', 'study_program_cpl_id')
            : collect();

        $hasDirectTarget = Schema::hasColumn('study_program_cpls', 'target_score');
        $rows = [];

        foreach ($cpls as $cpl) {
            $targetVal = $hasDirectTarget
                ? (float) ($cpl->getAttribute('target_score') ?? 0)
                : (float) ($cpl->universityCpl?->target_score ?? 0);

            $rows[] = [
                'code' => (string) $cpl->code,
                'description' => (string) ($cpl->description_id ?: '-'),
                'category' => (string) ($cpl->category ?: '-'),
                'mapped_mk_count' => (int) ($mkCountsByCpl->get($cpl->getKey()) ?? 0),
                'target_display' => $targetVal > 0 ? $this->formatPercent($targetVal) : '-',
                'attainment_display' => '-',
                'status_label' => __('curriculum_obe.modal.capaian_cpl.status_not_measured'),
                'status_color' => 'gray',
            ];
        }

        return $rows;
    }

    /**
     * Build Tab 4 (Pengukuran CPL) rows listing active mandatory courses and their OBE readiness.
     *
     * @return list<array<string, mixed>>
     */
    public function buildPengukuranCplTabRows(StudyProgramCurriculum $curriculum): array
    {
        if (! Schema::hasTable('study_program_curriculum_courses')) {
            return [];
        }

        $courses = StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->where('is_mandatory', true)
            ->with('course:id,code,name,credits,total_credits')
            ->orderBy('semester')
            ->orderBy('id')
            ->get();

        if ($courses->isEmpty()) {
            return [];
        }

        $courseIds = $courses->pluck('course_id')->unique()->map(static fn (mixed $id): int => (int) $id)->all();

        $cplCounts = Schema::hasTable('course_cpl_mappings')
            ? CourseCplMapping::query()
                ->whereIn('course_id', $courseIds)
                ->selectRaw('course_id, COUNT(*) as cnt')
                ->groupBy('course_id')
                ->pluck('cnt', 'course_id')
            : collect();

        $cpmkCounts = Schema::hasTable('course_cpmks')
            ? CourseCpmk::query()
                ->whereIn('course_id', $courseIds)
                ->selectRaw('course_id, COUNT(*) as cnt')
                ->groupBy('course_id')
                ->pluck('cnt', 'course_id')
            : collect();

        $rpsSet = [];
        if (Schema::hasTable('course_rps')) {
            foreach (CourseRps::query()->whereIn('course_id', $courseIds)->pluck('course_id') as $cid) {
                $rpsSet[(int) $cid] = true;
            }
        }
        if (Schema::hasTable('course_learning_plans')) {
            foreach (CourseLearningPlan::query()->whereIn('course_id', $courseIds)->distinct()->pluck('course_id') as $cid) {
                $rpsSet[(int) $cid] = true;
            }
        }

        $evalSet = Schema::hasTable('course_evaluation_components')
            ? CourseEvaluationComponent::query()
                ->whereIn('course_id', $courseIds)
                ->where('weight', '>', 0)
                ->distinct()
                ->pluck('course_id')
                ->flip()
                ->all()
            : [];

        $gradedStudentsByCourse = [];
        if (Schema::hasTable('lecture_classes') && Schema::hasTable('lecture_class_enrollments')) {
            $classRows = LectureClass::query()
                ->withoutUnitScope()
                ->where('study_program_id', $curriculum->study_program_id)
                ->whereIn('course_id', $courseIds)
                ->get(['id', 'course_id']);

            $classToCourse = $classRows->pluck('course_id', 'id')->all();
            if ($classToCourse !== []) {
                $enrollments = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', array_keys($classToCourse))
                    ->whereNotNull('final_score')
                    ->get(['lecture_class_id', 'student_id']);

                $seen = [];
                foreach ($enrollments as $enr) {
                    $cid = (int) ($classToCourse[$enr->lecture_class_id] ?? 0);
                    $sid = (int) ($enr->student_id ?? 0);
                    if ($cid > 0 && $sid > 0) {
                        $seen[$cid][$sid] = true;
                    }
                }
                foreach ($seen as $cid => $students) {
                    $gradedStudentsByCourse[$cid] = count($students);
                }
            }
        }

        $rows = [];
        foreach ($courses as $item) {
            $cid = (int) $item->course_id;
            $credits = (float) ($item->course?->credits ?? 0);
            if ($credits <= 0) {
                $credits = (float) ($item->course?->total_credits ?? 0);
            }

            $rows[] = [
                'code' => (string) ($item->course?->code ?: '-'),
                'name' => (string) ($item->course?->name ?: '-'),
                'semester' => (int) $item->semester,
                'credits' => number_format($credits, 0, ',', '.'),
                'cpl_count' => (int) ($cplCounts->get($cid) ?? 0),
                'cpmk_count' => (int) ($cpmkCounts->get($cid) ?? 0),
                'rps_ready' => isset($rpsSet[$cid]),
                'eval_ready' => isset($evalSet[$cid]),
                'evaluated_students' => (int) ($gradedStudentsByCourse[$cid] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Build Tab 5 (Capaian PL) rows from StudyProgramGraduateProfile records.
     *
     * @return list<array<string, mixed>>
     */
    public function buildCapaianPlTabRows(StudyProgramCurriculum $curriculum): array
    {
        if (! Schema::hasTable('study_program_graduate_profiles')) {
            return [];
        }

        $profiles = StudyProgramGraduateProfile::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();

        $rows = [];
        foreach ($profiles as $profile) {
            $rows[] = [
                'code' => (string) $profile->code,
                'name' => (string) $profile->name,
                'profession' => (string) ($profile->profession ?: '-'),
                'mapped_cpl_count' => 0,
                'attainment_display' => '-',
            ];
        }

        return $rows;
    }

    /**
     * Build Tab 6 (Analisis Lengkap) structured summary data.
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, mixed>
     */
    public function buildFullAnalysisTabData(array $metrics): array
    {
        $readiness = (float) ($metrics['readiness_score'] ?? 0.0);
        $note = match (true) {
            $readiness >= 80.0 => __('curriculum_obe.modal.analisis_lengkap.note_ready'),
            $readiness > 0.0 || (bool) ($metrics['is_obe'] ?? false) => __('curriculum_obe.modal.analisis_lengkap.note_in_progress'),
            default => __('curriculum_obe.modal.analisis_lengkap.note_not_started'),
        };

        return [
            'readiness_score' => $readiness,
            'readiness_formatted' => (string) ($metrics['readiness_formatted'] ?? '0,0%'),
            'design_score' => (float) ($metrics['design_score'] ?? 0.0),
            'design_formatted' => (string) ($metrics['design_formatted'] ?? '0,0%'),
            'assessment_score' => (float) ($metrics['assessment_score'] ?? 0.0),
            'assessment_formatted' => (string) ($metrics['assessment_formatted'] ?? '0,0%'),
            'stage_label' => (string) ($metrics['stage_label'] ?? ''),
            'stage_color' => (string) ($metrics['stage_color'] ?? 'gray'),
            'summary_metrics' => [
                [
                    'label' => __('curriculum_obe.modal.analisis_lengkap.metric_pl_cpl'),
                    'value' => sprintf('%d PL / %d CPL', (int) ($metrics['pl_count'] ?? 0), (int) ($metrics['cpl_count'] ?? 0)),
                ],
                [
                    'label' => __('curriculum_obe.modal.analisis_lengkap.metric_mk'),
                    'value' => sprintf('%d / %d MK', (int) ($metrics['mandatory_mk_count'] ?? 0), (int) ($metrics['total_mk_count'] ?? 0)),
                ],
                [
                    'label' => __('curriculum_obe.modal.analisis_lengkap.metric_semesters'),
                    'value' => (string) ($metrics['implemented_semesters'] ?? 0),
                ],
                [
                    'label' => __('curriculum_obe.modal.analisis_lengkap.metric_students'),
                    'value' => (string) ($metrics['assessed_students'] ?? 0),
                ],
                [
                    'label' => __('curriculum_obe.modal.analisis_lengkap.metric_cpl_attainment'),
                    'value' => (string) ($metrics['cpl_attainment_label'] ?? '-'),
                ],
            ],
            'note' => $note,
        ];
    }

    /**
     * Build Tab 7 (Temuan & Tindakan) finding rows directly from missing OBE components & indicators.
     *
     * @param  array<string, mixed>  $metrics
     * @param  list<array<string, mixed>>  $readinessGroups
     * @return list<array<string, mixed>>
     */
    public function buildFindingsTabRows(array $metrics, array $readinessGroups): array
    {
        $findings = [];

        if ((int) ($metrics['pl_count'] ?? 0) === 0) {
            $findings[] = [
                'severity_label' => __('curriculum_obe.modal.temuan_tindakan.severity_high'),
                'severity_color' => 'danger',
                'category' => __('curriculum_obe.modal.readiness.groups.design'),
                'title' => __('curriculum_obe.modal.temuan_tindakan.finding_no_pl_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.finding_no_pl_desc'),
                'source_page' => __('curriculum_obe.modal.readiness.sources.manajemen_capaian'),
            ];
        }

        if ((int) ($metrics['cpl_count'] ?? 0) === 0) {
            $findings[] = [
                'severity_label' => __('curriculum_obe.modal.temuan_tindakan.severity_high'),
                'severity_color' => 'danger',
                'category' => __('curriculum_obe.modal.readiness.groups.design'),
                'title' => __('curriculum_obe.modal.temuan_tindakan.finding_no_cpl_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.finding_no_cpl_desc'),
                'source_page' => __('curriculum_obe.modal.readiness.sources.manajemen_capaian'),
            ];
        }

        if ((int) ($metrics['mandatory_mk_count'] ?? 0) === 0) {
            $findings[] = [
                'severity_label' => __('curriculum_obe.modal.temuan_tindakan.severity_high'),
                'severity_color' => 'danger',
                'category' => __('curriculum_obe.modal.readiness.groups.design'),
                'title' => __('curriculum_obe.modal.temuan_tindakan.finding_no_courses_title'),
                'description' => __('curriculum_obe.modal.temuan_tindakan.finding_no_courses_desc'),
                'source_page' => __('curriculum_obe.modal.readiness.sources.kurikulum_prodi_mk'),
            ];
        }

        foreach ($readinessGroups as $group) {
            if (($group['key'] ?? '') === 'sub_cpmk') {
                continue;
            }

            foreach ((array) ($group['rows'] ?? []) as $row) {
                $rawPct = $row['raw_pct'] ?? null;
                if ($rawPct !== null && (float) $rawPct >= 80.0) {
                    continue;
                }

                $isHigh = $rawPct === null || (float) $rawPct < 50.0;
                $findings[] = [
                    'severity_label' => $isHigh
                        ? __('curriculum_obe.modal.temuan_tindakan.severity_high')
                        : __('curriculum_obe.modal.temuan_tindakan.severity_medium'),
                    'severity_color' => $isHigh ? 'danger' : 'warning',
                    'category' => (string) ($group['title'] ?? ''),
                    'title' => (string) ($row['label'] ?? ''),
                    'description' => __('curriculum_obe.modal.temuan_tindakan.finding_indicator_desc', [
                        'ratio' => (string) ($row['ratio_display'] ?? '0 / 0'),
                        'pct' => (string) ($row['pct_display'] ?? '-'),
                    ]),
                    'source_page' => (string) ($row['source_page'] ?? ''),
                ];
            }
        }

        return $findings;
    }

    /**
     * Build a single readiness indicator row with ratio, percentage chip, and muted source label.
     *
     * @return array<string, mixed>
     */
    public function makeIndicatorRow(
        string $label,
        int $numerator,
        int $denominator,
        ?float $rawPct,
        string $sourcePage,
    ): array {
        return [
            'label' => $label,
            'numerator' => $numerator,
            'denominator' => $denominator,
            'ratio_display' => sprintf('%d / %d', $numerator, $denominator),
            'raw_pct' => $rawPct,
            'pct_display' => $rawPct === null ? '-' : $this->formatPercent($rawPct),
            'chip_color' => $this->resolvePercentageColor($rawPct),
            'source_page' => $sourcePage,
        ];
    }

    /**
     * Resolve semantic Filament 5 badge color for an indicator percentage chip.
     */
    public function resolvePercentageColor(?float $pct): string
    {
        if ($pct === null) {
            return 'gray';
        }

        return match (true) {
            $pct >= 80.0 => 'success',
            $pct >= 50.0 => 'warning',
            default => 'danger',
        };
    }

    /**
     * Safely compute a 1-decimal percentage or null when denominator is 0.
     */
    public function safePercent(int $numerator, int $denominator): ?float
    {
        if ($denominator <= 0) {
            return null;
        }

        return round(min(100.0, ($numerator / $denominator) * 100.0), 1);
    }

    /**
     * Build prioritized list of recommended next actions from missing OBE indicators.
     *
     * @return list<string>
     */
    public function resolveNextActionsList(
        bool $isObe,
        int $plCount,
        int $cplCount,
        int $mandatoryMkCount,
        ?float $cplToPlPct,
        ?float $cplToMandatoryMkPct,
        ?float $mkWithCplPct,
        ?float $mkWithCpmkPct,
        ?float $cpmkToCplPct,
        ?float $mkWithRpsPct,
        ?float $cplTargetedPct,
        ?float $cpmkTargetedPct,
        ?float $cpmkAssessedPct,
        ?float $evaluatedCoursesPct,
    ): array {
        $actions = [];

        if (! $isObe) {
            $actions[] = $mandatoryMkCount > 0
                ? __('curriculum_obe.next_actions.set_as_obe')
                : __('curriculum_obe.next_actions.design_obe');
        }

        if ($plCount === 0) {
            $actions[] = __('curriculum_obe.next_actions.add_pl');
        }

        if ($cplCount === 0) {
            $actions[] = __('curriculum_obe.next_actions.add_cpl');
        } elseif (($cplToPlPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpl_to_pl');
        }

        if ($cplCount > 0 && ($cplToMandatoryMkPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpl_to_mk');
        }

        if ($mandatoryMkCount > 0 && ($mkWithCplPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpl_to_mk');
        }

        if ($mandatoryMkCount > 0 && ($mkWithCpmkPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.add_cpmk');
        }

        if (($cpmkToCplPct ?? 0.0) < 80.0 && $mandatoryMkCount > 0) {
            $actions[] = __('curriculum_obe.next_actions.map_cpmk_to_cpl');
        }

        if ($mandatoryMkCount > 0 && ($mkWithRpsPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.add_rps');
        }

        if ($cplCount > 0 && ($cplTargetedPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.set_cpl_target');
        }

        if ($mandatoryMkCount > 0 && ($cpmkTargetedPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.set_cpmk_target');
        }

        if ($mandatoryMkCount > 0 && ($cpmkAssessedPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.setup_cpmk_assessment');
        }

        if ($mandatoryMkCount > 0 && ($evaluatedCoursesPct ?? 0.0) < 80.0) {
            $actions[] = __('curriculum_obe.next_actions.evaluate_courses');
        }

        return array_values(array_unique($actions));
    }

    /**
     * Render aligned label/value micro-rows cleanly for table columns 3, 4, and 5.
     *
     * @param  list<array{0: string, 1: string}>  $rows
     */
    public function renderMicroRowsHtml(array $rows, string $minWidth): HtmlString
    {
        $items = [];
        foreach ($rows as [$label, $value]) {
            $items[] = '<div style="display: flex; align-items: baseline; justify-content: space-between; gap: 0.5rem; font-size: 0.72rem; line-height: 1.35;">'
                .'<span style="opacity: 0.72;">'.e($label).'</span>'
                .'<span style="font-weight: 600; font-variant-numeric: tabular-nums; white-space: nowrap;">'.e($value).'</span>'
                .'</div>';
        }

        return new HtmlString(
            '<div style="display: grid; gap: 0.14rem; min-width: '.$minWidth.';">'
            .implode('', $items)
            .'</div>'
        );
    }
}
