<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Monitoring\AcademicCycleMonitoringPage;
use App\Models\Academic\AcademicCycleProdiResult;
use App\Models\Academic\AcademicCycleSnapshot;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\CourseCplMapping;
use App\Models\Academic\CourseCpmk;
use App\Models\Academic\CourseEvaluationComponent;
use App\Models\Academic\CourseLearningPlan;
use App\Models\Academic\Curriculum;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassExam;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefEducationLevel;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

/**
 * Computation, snapshot persistence, and view-model engine for SIM Akademik
 * Monitoring > Siklus Akademik (monitoring-siklusakademik) and its A4 print views.
 * All helper methods are public and reusable; all view models are 100% Blade-ready (zero @php).
 */
class AcademicCycleMonitoringService
{
    public const STAGE_CURRICULUM = 'kurikulum';

    public const STAGE_KRS = 'persiapan_krs';

    public const STAGE_LECTURE = 'perkuliahan';

    public const STAGE_GRADING = 'penilaian';

    public function __construct(
        public readonly StudyProgramSettingService $unitSettingService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Exact 8 sequential computation step labels displayed in the Perbarui Data modal.
     *
     * @return array<int, string>
     */
    public static function refreshSteps(): array
    {
        return [
            1 => __('academic_cycle.refresh_steps.1'),
            2 => __('academic_cycle.refresh_steps.2'),
            3 => __('academic_cycle.refresh_steps.3'),
            4 => __('academic_cycle.refresh_steps.4'),
            5 => __('academic_cycle.refresh_steps.5'),
            6 => __('academic_cycle.refresh_steps.6'),
            7 => __('academic_cycle.refresh_steps.7'),
            8 => __('academic_cycle.refresh_steps.8'),
        ];
    }

    /**
     * Checkpoint metadata definitions for Appendices A1..A4.
     *
     * @return array<string, list<array{key: string, label: string, mandatory: bool, target: string, type: string}>>
     */
    public static function checkpointDefinitions(): array
    {
        return [
            self::STAGE_CURRICULUM => [
                ['key' => 'active_curriculum', 'label' => __('academic_cycle.checkpoints.a1.active_curriculum'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'validated_curriculum', 'label' => __('academic_cycle.checkpoints.a1.validated_curriculum'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'obe_design_score', 'label' => __('academic_cycle.checkpoints.a1.obe_design_score'), 'mandatory' => false, 'target' => '>= 70%', 'type' => 'pct'],
                ['key' => 'obe_assessment_score', 'label' => __('academic_cycle.checkpoints.a1.obe_assessment_score'), 'mandatory' => false, 'target' => '>= 70%', 'type' => 'pct'],
                ['key' => 'obe_stage', 'label' => __('academic_cycle.checkpoints.a1.obe_stage'), 'mandatory' => false, 'target' => 'Implementasi', 'type' => 'text'],
            ],
            self::STAGE_KRS => [
                ['key' => 'krs_schedule_complete', 'label' => __('academic_cycle.checkpoints.a2.krs_schedule_complete'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'krs_opened', 'label' => __('academic_cycle.checkpoints.a2.krs_opened'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'classes_vs_prev_period', 'label' => __('academic_cycle.checkpoints.a2.classes_vs_prev_period'), 'mandatory' => true, 'target' => '>= 80%', 'type' => 'pct'],
                ['key' => 'students_match_krs_rules', 'label' => __('academic_cycle.checkpoints.a2.students_match_krs_rules'), 'mandatory' => false, 'target' => '>= 90%', 'type' => 'pct'],
                ['key' => 'students_have_advisor', 'label' => __('academic_cycle.checkpoints.a2.students_have_advisor'), 'mandatory' => true, 'target' => '>= 95%', 'type' => 'pct'],
                ['key' => 'akm_generated', 'label' => __('academic_cycle.checkpoints.a2.akm_generated'), 'mandatory' => false, 'target' => '>= 95%', 'type' => 'pct'],
                ['key' => 'bills_ready', 'label' => __('academic_cycle.checkpoints.a2.bills_ready'), 'mandatory' => false, 'target' => '>= 80%', 'type' => 'pct'],
                ['key' => 'students_filled_krs', 'label' => __('academic_cycle.checkpoints.a2.students_filled_krs'), 'mandatory' => true, 'target' => '>= 85%', 'type' => 'pct'],
                ['key' => 'krs_approved_by_advisor', 'label' => __('academic_cycle.checkpoints.a2.krs_approved_by_advisor'), 'mandatory' => true, 'target' => '>= 85%', 'type' => 'pct'],
                ['key' => 'krs_validation_dated', 'label' => __('academic_cycle.checkpoints.a2.krs_validation_dated'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
            ],
            self::STAGE_LECTURE => [
                ['key' => 'lecture_schedule_complete', 'label' => __('academic_cycle.checkpoints.a3.lecture_schedule_complete'), 'mandatory' => true, 'target' => '>= 90%', 'type' => 'pct'],
                ['key' => 'classes_have_lecturer', 'label' => __('academic_cycle.checkpoints.a3.classes_have_lecturer'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'sessions_completed', 'label' => __('academic_cycle.checkpoints.a3.sessions_completed'), 'mandatory' => true, 'target' => '>= 75%', 'type' => 'pct'],
                ['key' => 'attendance_recorded', 'label' => __('academic_cycle.checkpoints.a3.attendance_recorded'), 'mandatory' => true, 'target' => '>= 85%', 'type' => 'pct'],
                ['key' => 'attendance_on_time', 'label' => __('academic_cycle.checkpoints.a3.attendance_on_time'), 'mandatory' => false, 'target' => '>= 80%', 'type' => 'pct'],
                ['key' => 'edlink_sync', 'label' => __('academic_cycle.checkpoints.a3.edlink_sync'), 'mandatory' => false, 'target' => '>= 50%', 'type' => 'pct'],
                ['key' => 'exam_card_permission_dated', 'label' => __('academic_cycle.checkpoints.a3.exam_card_permission_dated'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'classes_have_uts_uas', 'label' => __('academic_cycle.checkpoints.a3.classes_have_uts_uas'), 'mandatory' => true, 'target' => '>= 90%', 'type' => 'pct'],
                ['key' => 'card_open_before_first_exam', 'label' => __('academic_cycle.checkpoints.a3.card_open_before_first_exam'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'exam_matches_period_calendar', 'label' => __('academic_cycle.checkpoints.a3.exam_matches_period_calendar'), 'mandatory' => false, 'target' => '>= 90%', 'type' => 'pct'],
            ],
            self::STAGE_GRADING => [
                ['key' => 'grading_schedule_dated', 'label' => __('academic_cycle.checkpoints.a4.grading_schedule_dated'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'grading_opened', 'label' => __('academic_cycle.checkpoints.a4.grading_opened'), 'mandatory' => true, 'target' => 'Ya', 'type' => 'bool'],
                ['key' => 'grade_composition_filled', 'label' => __('academic_cycle.checkpoints.a4.grade_composition_filled'), 'mandatory' => false, 'target' => '>= 85%', 'type' => 'pct'],
                ['key' => 'student_grades_filled', 'label' => __('academic_cycle.checkpoints.a4.student_grades_filled'), 'mandatory' => true, 'target' => '>= 90%', 'type' => 'pct'],
                ['key' => 'class_grades_locked', 'label' => __('academic_cycle.checkpoints.a4.class_grades_locked'), 'mandatory' => true, 'target' => '>= 90%', 'type' => 'pct'],
                ['key' => 'grades_published_khs_open', 'label' => __('academic_cycle.checkpoints.a4.grades_published_khs_open'), 'mandatory' => false, 'target' => '>= 85%', 'type' => 'pct'],
            ],
        ];
    }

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
     * Build selectable academic period options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->unitSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default academic period ID (active first, else latest).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->unitSettingService->resolveDefaultPeriodId();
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
     * Build selectable education level (Jenjang) filter options from ref_education_levels.
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        if (! Schema::hasTable('ref_education_levels')) {
            return [];
        }

        $usedDegreeCodes = StudyProgram::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->whereNotNull('degree_level')
            ->distinct()
            ->pluck('degree_level')
            ->map(static fn (mixed $v): string => strtoupper(trim((string) $v)))
            ->filter()
            ->all();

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
     * Resolve clean display label for a unit filter key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $options = $this->getUnitFilterOptions();

        if (filled($unitKey) && isset($options[$unitKey])) {
            return (string) preg_replace('/^—+\s*/u', '', $options[$unitKey]);
        }

        $first = reset($options);

        return is_string($first) ? (string) preg_replace('/^—+\s*/u', '', $first) : '-';
    }

    /**
     * Resolve all active study programs matching the chosen unitKey and optional educationLevelId.
     *
     * @return Collection<int, StudyProgram>
     */
    public function resolveScopedStudyPrograms(string $unitKey, ?int $educationLevelId = null): Collection
    {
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
                $code = strtoupper(trim((string) $level->code));
                $query->whereRaw('UPPER(degree_level) = ?', [$code]);
            }
        }

        return $query
            ->orderBy('faculty_id')
            ->orderBy('code')
            ->get();
    }

    /**
     * Execute one of the 8 sequential computation steps and return the updated context array.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function computeStep(int $academicPeriodId, int $stepIndex, array $context = []): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);
        if (! $period instanceof AcademicPeriod) {
            return $context;
        }

        if (! isset($context['started_at_ms'])) {
            $context['started_at_ms'] = (int) round(microtime(true) * 1000);
        }

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->with('faculty')
            ->where('is_active', true)
            ->orderBy('faculty_id')
            ->orderBy('code')
            ->get();

        $programIds = $programs->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $previousPeriod = AcademicPeriod::query()
            ->where('code', '<', (string) $period->code)
            ->orderByDesc('code')
            ->first();

        return match ($stepIndex) {
            1 => $this->executeStep1KrsPreparation($period, $previousPeriod, $programs, $programIds, $context),
            2 => $this->executeStep2CurriculumObe($period, $programs, $programIds, $context),
            3 => $this->executeStep3LectureClassesAndGrades($period, $programs, $programIds, $context),
            4 => $this->executeStep4SessionsAndAttendance($period, $programs, $programIds, $context),
            5 => $this->executeStep5EdlinkSync($period, $programs, $programIds, $context),
            6 => $this->executeStep6CheckpointsAndDeadlines($period, $previousPeriod, $programs, $context),
            7 => $this->executeStep7PddiktiRecap($period, $previousPeriod, $programs, $programIds, $context),
            8 => $this->executeStep8PersistSnapshot($period, $context),
            default => $context,
        };
    }

    /**
     * Execute all 8 computation steps end-to-end and return the newly stored snapshot.
     */
    public function computeAndStoreSnapshot(
        int $academicPeriodId,
        ?int $userId = null,
        ?string $userName = null,
    ): AcademicCycleSnapshot {
        $context = [
            'started_at_ms' => (int) round(microtime(true) * 1000),
            'computed_by' => $userId,
            'computed_by_name' => $userName ?: __('academic_cycle.system_user'),
        ];

        for ($step = 1; $step <= 8; $step++) {
            $context = $this->computeStep($academicPeriodId, $step, $context);
        }

        $snapshotId = (int) ($context['snapshot_id'] ?? 0);

        /** @var AcademicCycleSnapshot $snapshot */
        $snapshot = AcademicCycleSnapshot::query()
            ->with(['academicPeriod', 'prodiResults.studyProgram.faculty'])
            ->findOrFail($snapshotId);

        return $snapshot;
    }

    /**
     * Step 1: Monitoring Persiapan KRS.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  list<int>  $programIds
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep1KrsPreparation(
        AcademicPeriod $period,
        ?AcademicPeriod $previousPeriod,
        Collection $programs,
        array $programIds,
        array $context,
    ): array {
        $this->unitSettingService->ensurePeriodRowsExist((int) $period->getKey());

        $unitSettings = AcademicUnitSetting::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
            ->whereIn('unit_id', $programIds)
            ->get()
            ->keyBy('unit_id');

        $currentClassCounts = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $period->getKey())
            ->whereIn('study_program_id', $programIds)
            ->selectRaw('study_program_id, COUNT(*) as cnt')
            ->groupBy('study_program_id')
            ->pluck('cnt', 'study_program_id');

        $prevClassCounts = $previousPeriod instanceof AcademicPeriod
            ? LectureClass::query()
                ->withoutUnitScope()
                ->where('ref_academic_period_id', $previousPeriod->getKey())
                ->whereIn('study_program_id', $programIds)
                ->selectRaw('study_program_id, COUNT(*) as cnt')
                ->groupBy('study_program_id')
                ->pluck('cnt', 'study_program_id')
            : collect();

        $studentsByProdi = Student::query()
            ->withoutUnitScope()
            ->whereIn('study_program_id', $programIds)
            ->where('status', 'active')
            ->get(['id', 'study_program_id', 'advisor_lecturer_id', 'academic_advisor_id'])
            ->groupBy('study_program_id');

        $allActiveStudentIds = $studentsByProdi->flatten(1)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $akmByStudent = $allActiveStudentIds !== []
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $allActiveStudentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $enrolledStudentIds = $allActiveStudentIds !== []
            ? LectureClassEnrollment::query()
                ->whereIn('student_id', $allActiveStudentIds)
                ->whereHas('lectureClass', static fn ($q) => $q->withoutUnitScope()->where('ref_academic_period_id', $period->getKey()))
                ->distinct()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $approvedStudyPlanStudentIds = ($allActiveStudentIds !== [] && Schema::hasTable('academic_study_plans'))
            ? StudyPlan::query()
                ->where('academic_period_id', $period->getKey())
                ->whereIn('student_id', $allActiveStudentIds)
                ->where('status', 'approved')
                ->distinct()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $billedStudentIds = ($allActiveStudentIds !== [] && Schema::hasTable('student_bills'))
            ? StudentBill::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $allActiveStudentIds)
                ->distinct()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all()
            : [];

        $krsMetrics = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            /** @var AcademicUnitSetting|null $setting */
            $setting = $unitSettings->get($pid);
            $students = $studentsByProdi->get($pid, collect());
            $studentCount = $students->count();

            $hasKrsDates = ($setting?->krs_start_date !== null && $setting?->krs_end_date !== null)
                || ($period->study_plan_start_at !== null && $period->study_plan_end_at !== null);
            $isKrsOpen = (bool) ($setting?->is_krs_open ?? false);
            $hasValidationDated = (bool) ($setting?->is_krs_validation_open ?? false)
                && $setting?->krs_validation_start_date !== null
                && $setting?->krs_validation_end_date !== null;

            $currClasses = (int) ($currentClassCounts->get($pid) ?? 0);
            $prevClasses = (int) ($prevClassCounts->get($pid) ?? 0);
            $classesVsPrevPct = $prevClasses > 0
                ? min(100.0, round(($currClasses / $prevClasses) * 100.0, 1))
                : ($currClasses > 0 ? 100.0 : 0.0);

            $withAdvisor = 0;
            $withAkm = 0;
            $ruleCompliant = 0;
            $withBills = 0;
            $filledKrs = 0;
            $approvedKrs = 0;

            foreach ($students as $student) {
                $sid = (int) $student->getKey();
                /** @var StudentSemesterStatus|null $akm */
                $akm = $akmByStudent->get($sid);

                if ($student->advisor_lecturer_id !== null || $student->academic_advisor_id !== null || $akm?->advisor_employee_id !== null) {
                    $withAdvisor++;
                }

                if ($akm instanceof StudentSemesterStatus) {
                    $withAkm++;
                    if (! $akm->is_exceeding_study_limit && ! $akm->is_held_academic && ! $akm->is_held_finance) {
                        $ruleCompliant++;
                    }
                } else {
                    $ruleCompliant++;
                }

                if (isset($billedStudentIds[$sid])) {
                    $withBills++;
                }

                $hasFilled = ($akm instanceof StudentSemesterStatus && $akm->is_krs_submitted)
                    || isset($enrolledStudentIds[$sid])
                    || isset($approvedStudyPlanStudentIds[$sid]);
                if ($hasFilled) {
                    $filledKrs++;
                }

                $isApproved = ($akm instanceof StudentSemesterStatus && $akm->is_krs_approved)
                    || isset($approvedStudyPlanStudentIds[$sid])
                    || isset($enrolledStudentIds[$sid]);
                if ($isApproved) {
                    $approvedKrs++;
                }
            }

            $krsMetrics[$pid] = [
                'active_students' => $studentCount,
                'current_classes' => $currClasses,
                'prev_classes' => $prevClasses,
                'krs_schedule_complete' => $hasKrsDates,
                'krs_opened' => $isKrsOpen,
                'classes_vs_prev_period' => $classesVsPrevPct,
                'students_match_krs_rules' => $studentCount > 0 ? round(($ruleCompliant / $studentCount) * 100.0, 1) : null,
                'students_have_advisor' => $studentCount > 0 ? round(($withAdvisor / $studentCount) * 100.0, 1) : null,
                'akm_generated' => $studentCount > 0 ? round(($withAkm / $studentCount) * 100.0, 1) : null,
                'bills_ready' => $studentCount > 0 ? round(($withBills / $studentCount) * 100.0, 1) : null,
                'students_filled_krs' => $studentCount > 0 ? round(($filledKrs / $studentCount) * 100.0, 1) : null,
                'krs_approved_by_advisor' => $filledKrs > 0
                    ? round(($approvedKrs / $filledKrs) * 100.0, 1)
                    : ($studentCount > 0 ? 0.0 : null),
                'krs_validation_dated' => $hasValidationDated,
                'new_student_curriculum_year' => $setting?->new_student_curriculum_year,
                'krs_start_date' => $setting?->krs_start_date?->toDateString(),
                'krs_end_date' => $setting?->krs_end_date?->toDateString(),
                'krs_validation_end_date' => $setting?->krs_validation_end_date?->toDateString(),
            ];
        }

        $context['krs'] = $krsMetrics;

        return $context;
    }

    /**
     * Step 2: Monitoring Kurikulum OBE.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  list<int>  $programIds
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep2CurriculumObe(
        AcademicPeriod $period,
        Collection $programs,
        array $programIds,
        array $context,
    ): array {
        $curriculaByProdi = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->whereIn('study_program_id', $programIds)
            ->orderByDesc('curriculum_year')
            ->get()
            ->groupBy('study_program_id');

        $legacyCurriculaByProdi = Schema::hasTable('academic_curriculums')
            ? Curriculum::query()
                ->withoutUnitScope()
                ->whereIn('study_program_id', $programIds)
                ->where('is_active', true)
                ->get()
                ->groupBy('study_program_id')
            : collect();

        $curriculumIds = $curriculaByProdi->flatten(1)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $coursesByCurriculum = $curriculumIds !== []
            ? StudyProgramCurriculumCourse::query()
                ->whereIn('study_program_curriculum_id', $curriculumIds)
                ->where('is_active', true)
                ->with('course:id,total_credits,credits')
                ->get()
                ->groupBy('study_program_curriculum_id')
            : collect();

        $allCourseIds = $coursesByCurriculum->flatten(1)->pluck('course_id')->unique()->map(static fn (mixed $id): int => (int) $id)->all();

        $cplCountsByProdi = StudyProgramCpl::query()
            ->whereIn('study_program_id', $programIds)
            ->selectRaw('study_program_id, COUNT(*) as cnt')
            ->groupBy('study_program_id')
            ->pluck('cnt', 'study_program_id');

        $coursesWithCpl = $allCourseIds !== []
            ? CourseCplMapping::query()->whereIn('course_id', $allCourseIds)->distinct()->pluck('course_id')->flip()->all()
            : [];

        $coursesWithCpmk = $allCourseIds !== []
            ? CourseCpmk::query()->whereIn('course_id', $allCourseIds)->distinct()->pluck('course_id')->flip()->all()
            : [];

        $coursesWithRps = $allCourseIds !== []
            ? CourseLearningPlan::query()->whereIn('course_id', $allCourseIds)->distinct()->pluck('course_id')->flip()->all()
            : [];

        $coursesWithEval = $allCourseIds !== []
            ? CourseEvaluationComponent::query()->whereIn('course_id', $allCourseIds)->distinct()->pluck('course_id')->flip()->all()
            : [];

        $curriculumMetrics = [];

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $prodiCurricula = $curriculaByProdi->get($pid, collect());
            $configuredYear = $context['krs'][$pid]['new_student_curriculum_year'] ?? null;

            /** @var StudyProgramCurriculum|null $activeCurriculum */
            $activeCurriculum = $configuredYear !== null
                ? ($prodiCurricula->firstWhere('curriculum_year', (string) $configuredYear) ?? $prodiCurricula->first())
                : $prodiCurricula->first();

            $hasLegacyActive = $legacyCurriculaByProdi->get($pid, collect())->isNotEmpty();
            $currCourses = $activeCurriculum instanceof StudyProgramCurriculum
                ? $coursesByCurriculum->get($activeCurriculum->getKey(), collect())
                : collect();

            $courseCount = $currCourses->count();
            $totalCredits = 0.0;
            $cplMappedCount = 0;
            $cpmkCount = 0;
            $rpsCount = 0;
            $evalCount = 0;

            foreach ($currCourses as $cc) {
                $cid = (int) $cc->course_id;
                $credits = (float) ($cc->course?->credits ?? 0);
                if ($credits <= 0) {
                    $credits = (float) ($cc->course?->total_credits ?? 0);
                }
                $totalCredits += $credits;

                if (isset($coursesWithCpl[$cid])) {
                    $cplMappedCount++;
                }
                if (isset($coursesWithCpmk[$cid])) {
                    $cpmkCount++;
                }
                if (isset($coursesWithRps[$cid])) {
                    $rpsCount++;
                }
                if (isset($coursesWithEval[$cid])) {
                    $evalCount++;
                }
            }

            $hasActiveCurriculum = ($activeCurriculum instanceof StudyProgramCurriculum && $courseCount > 0) || $hasLegacyActive;
            $minCredits = max(1, (int) ($program->min_graduation_credits ?: 144));
            $isValidated = $hasActiveCurriculum && ($courseCount >= 4 || $totalCredits >= ($minCredits * 0.5));

            $prodiCplCount = (int) ($cplCountsByProdi->get($pid) ?? 0);
            $obeDesignScore = 0.0;
            if ($courseCount > 0) {
                $cplBase = $prodiCplCount > 0 ? 25.0 : 0.0;
                $mapRatio = ($cplMappedCount / $courseCount) * 30.0;
                $cpmkRatio = ($cpmkCount / $courseCount) * 25.0;
                $rpsRatio = ($rpsCount / $courseCount) * 20.0;
                $obeDesignScore = round(min(100.0, $cplBase + $mapRatio + $cpmkRatio + $rpsRatio), 1);
            } elseif ($prodiCplCount > 0) {
                $obeDesignScore = 25.0;
            }

            $obeAssessmentScore = $courseCount > 0
                ? round(($evalCount / $courseCount) * 100.0, 1)
                : 0.0;

            $obeStage = match (true) {
                $obeDesignScore >= 80 && $obeAssessmentScore >= 80 => __('academic_cycle.obe_stages.complete'),
                $obeDesignScore >= 50 || $obeAssessmentScore >= 50 => __('academic_cycle.obe_stages.implementation'),
                $obeDesignScore > 0 || $prodiCplCount > 0 => __('academic_cycle.obe_stages.design'),
                default => __('academic_cycle.obe_stages.not_started'),
            };

            $curriculumMetrics[$pid] = [
                'curriculum_year' => $activeCurriculum?->curriculum_year,
                'course_count' => $courseCount,
                'active_curriculum' => $hasActiveCurriculum,
                'validated_curriculum' => $isValidated,
                'obe_design_score' => $obeDesignScore,
                'obe_assessment_score' => $obeAssessmentScore,
                'obe_stage' => $obeStage,
            ];
        }

        $context['curriculum'] = $curriculumMetrics;

        return $context;
    }

    /**
     * Step 3: Monitoring Perkuliahan: kelas dan nilai.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  list<int>  $programIds
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep3LectureClassesAndGrades(
        AcademicPeriod $period,
        Collection $programs,
        array $programIds,
        array $context,
    ): array {
        $unitSettings = AcademicUnitSetting::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
            ->whereIn('unit_id', $programIds)
            ->get()
            ->keyBy('unit_id');

        $classes = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $period->getKey())
            ->whereIn('study_program_id', $programIds)
            ->with([
                'weeklySchedules:id,lecture_class_id',
                'lecturers:id,lecture_class_id',
                'exams:id,lecture_class_id,exam_type,exam_date',
                'evaluationComponents:id,lecture_class_id',
            ])
            ->get()
            ->groupBy('study_program_id');

        $classIds = $classes->flatten(1)->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $enrollmentStats = $classIds !== []
            ? LectureClassEnrollment::query()
                ->whereIn('lecture_class_id', $classIds)
                ->selectRaw('lecture_class_id, COUNT(*) as total_cnt, SUM(CASE WHEN final_score IS NOT NULL OR grade_letter IS NOT NULL THEN 1 ELSE 0 END) as graded_cnt')
                ->groupBy('lecture_class_id')
                ->get()
                ->keyBy('lecture_class_id')
            : collect();

        $sessionCountsByClass = $classIds !== []
            ? LectureClassSession::query()
                ->whereIn('lecture_class_id', $classIds)
                ->selectRaw('lecture_class_id, COUNT(*) as cnt')
                ->groupBy('lecture_class_id')
                ->pluck('cnt', 'lecture_class_id')
            : collect();

        $classMetrics = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            /** @var AcademicUnitSetting|null $setting */
            $setting = $unitSettings->get($pid);
            $prodiClasses = $classes->get($pid, collect());
            $classCount = $prodiClasses->count();

            $withSchedule = 0;
            $withLecturer = 0;
            $withUtsUas = 0;
            $totalExams = 0;
            $examsInCalendar = 0;
            $withComposition = 0;
            $lockedCount = 0;
            $publishedCount = 0;
            $totalEnrollments = 0;
            $gradedEnrollments = 0;

            foreach ($prodiClasses as $class) {
                $cid = (int) $class->getKey();
                if ($class->weeklySchedules->isNotEmpty() || ((int) ($sessionCountsByClass->get($cid) ?? 0)) > 0) {
                    $withSchedule++;
                }
                if ($class->lecturers->isNotEmpty()) {
                    $withLecturer++;
                }
                if ($class->evaluationComponents->isNotEmpty()) {
                    $withComposition++;
                }
                if ($class->is_grade_locked) {
                    $lockedCount++;
                }
                if ($class->is_grade_published) {
                    $publishedCount++;
                }

                $hasUts = false;
                $hasUas = false;
                foreach ($class->exams as $exam) {
                    $examType = strtolower((string) $exam->exam_type);
                    if ($examType === LectureClassExam::TYPE_UTS) {
                        $hasUts = true;
                        $totalExams++;
                        if ($this->isDateWithinRange($exam->exam_date, $period->midterm_start_date, $period->midterm_end_date)) {
                            $examsInCalendar++;
                        }
                    } elseif ($examType === LectureClassExam::TYPE_UAS) {
                        $hasUas = true;
                        $totalExams++;
                        if ($this->isDateWithinRange($exam->exam_date, $period->final_exam_start_date, $period->final_exam_end_date)) {
                            $examsInCalendar++;
                        }
                    }
                }
                if ($hasUts && $hasUas) {
                    $withUtsUas++;
                }

                $stat = $enrollmentStats->get($cid);
                if ($stat !== null) {
                    $totalEnrollments += (int) $stat->total_cnt;
                    $gradedEnrollments += (int) $stat->graded_cnt;
                }
            }

            $examCardDated = ($setting?->midterm_card_start_date !== null && $setting?->midterm_card_end_date !== null)
                || ($setting?->final_exam_card_start_date !== null && $setting?->final_exam_card_end_date !== null);

            $cardOpenBeforeExam = (bool) ($setting?->is_midterm_card_print_open ?? false)
                || (bool) ($setting?->is_final_exam_card_print_open ?? false)
                || ($setting?->midterm_card_start_date !== null && $period->midterm_start_date !== null && $setting->midterm_card_start_date->lte($period->midterm_start_date));

            $gradingDated = ($setting?->grading_start_date !== null && $setting?->grading_end_date !== null)
                || $period->grading_end_at !== null;
            $gradingOpened = (bool) ($setting?->is_grading_open ?? false);
            $khsOpened = (bool) ($setting?->is_khs_open ?? false);

            $publishedPct = $classCount > 0
                ? round(($publishedCount / $classCount) * 100.0, 1)
                : ($khsOpened ? 100.0 : null);

            $classMetrics[$pid] = [
                'class_count' => $classCount,
                'lecture_schedule_complete' => $classCount > 0 ? round(($withSchedule / $classCount) * 100.0, 1) : null,
                'classes_have_lecturer' => $classCount > 0 ? round(($withLecturer / $classCount) * 100.0, 1) : null,
                'exam_card_permission_dated' => $examCardDated,
                'classes_have_uts_uas' => $classCount > 0 ? round(($withUtsUas / $classCount) * 100.0, 1) : null,
                'card_open_before_first_exam' => $cardOpenBeforeExam,
                'exam_matches_period_calendar' => $totalExams > 0 ? round(($examsInCalendar / $totalExams) * 100.0, 1) : null,
                'grading_schedule_dated' => $gradingDated,
                'grading_opened' => $gradingOpened,
                'grade_composition_filled' => $classCount > 0 ? round(($withComposition / $classCount) * 100.0, 1) : null,
                'student_grades_filled' => $totalEnrollments > 0 ? round(($gradedEnrollments / $totalEnrollments) * 100.0, 1) : null,
                'class_grades_locked' => $classCount > 0 ? round(($lockedCount / $classCount) * 100.0, 1) : null,
                'grades_published_khs_open' => $publishedPct,
                'grading_end_date' => $setting?->grading_end_date?->toDateString(),
            ];
        }

        $context['classes_grades'] = $classMetrics;

        return $context;
    }

    /**
     * Step 4: Monitoring Perkuliahan: sesi dan presensi.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  list<int>  $programIds
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep4SessionsAndAttendance(
        AcademicPeriod $period,
        Collection $programs,
        array $programIds,
        array $context,
    ): array {
        $classes = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $period->getKey())
            ->whereIn('study_program_id', $programIds)
            ->get(['id', 'study_program_id', 'meeting_count']);

        $classToProdi = [];
        $targetMeetingsByProdi = [];
        foreach ($classes as $class) {
            $pid = (int) $class->study_program_id;
            $classToProdi[(int) $class->getKey()] = $pid;
            $targetMeetingsByProdi[$pid] = ($targetMeetingsByProdi[$pid] ?? 0) + max(1, (int) ($class->meeting_count ?: 16));
        }

        $sessions = $classToProdi !== []
            ? LectureClassSession::query()
                ->whereIn('lecture_class_id', array_keys($classToProdi))
                ->get(['id', 'lecture_class_id', 'status', 'has_attendance', 'is_attendance_on_time'])
            : collect();

        $agg = [];
        foreach ($sessions as $session) {
            $pid = $classToProdi[(int) $session->lecture_class_id] ?? null;
            if ($pid === null) {
                continue;
            }
            if (! isset($agg[$pid])) {
                $agg[$pid] = ['scheduled' => 0, 'completed' => 0, 'attendance' => 0, 'on_time' => 0];
            }
            $agg[$pid]['scheduled']++;
            if ($session->status === LectureClassSession::STATUS_COMPLETED) {
                $agg[$pid]['completed']++;
                if ($session->has_attendance) {
                    $agg[$pid]['attendance']++;
                    if ($session->is_attendance_on_time) {
                        $agg[$pid]['on_time']++;
                    }
                }
            }
        }

        $sessionMetrics = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $stats = $agg[$pid] ?? ['scheduled' => 0, 'completed' => 0, 'attendance' => 0, 'on_time' => 0];
            $target = $targetMeetingsByProdi[$pid] ?? 0;
            $denominator = $stats['scheduled'] > 0 ? $stats['scheduled'] : $target;

            $sessionMetrics[$pid] = [
                'scheduled_sessions' => $stats['scheduled'],
                'completed_sessions' => $stats['completed'],
                'sessions_completed' => $denominator > 0 ? round(min(100.0, ($stats['completed'] / $denominator) * 100.0), 1) : null,
                'attendance_recorded' => $stats['completed'] > 0 ? round(($stats['attendance'] / $stats['completed']) * 100.0, 1) : null,
                'attendance_on_time' => $stats['completed'] > 0 ? round(($stats['on_time'] / $stats['completed']) * 100.0, 1) : null,
            ];
        }

        $context['sessions'] = $sessionMetrics;

        return $context;
    }

    /**
     * Step 5: Monitoring Perkuliahan: Edlink.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  list<int>  $programIds
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep5EdlinkSync(
        AcademicPeriod $period,
        Collection $programs,
        array $programIds,
        array $context,
    ): array {
        $classes = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $period->getKey())
            ->whereIn('study_program_id', $programIds)
            ->pluck('study_program_id', 'id');

        $edlinkByProdi = [];
        if ($classes->isNotEmpty()) {
            $sessions = LectureClassSession::query()
                ->whereIn('lecture_class_id', $classes->keys()->all())
                ->where('status', LectureClassSession::STATUS_COMPLETED)
                ->get(['lecture_class_id', 'completion_source', 'material_url', 'material_attachments']);

            foreach ($sessions as $session) {
                $pid = (int) ($classes->get($session->lecture_class_id) ?? 0);
                if ($pid === 0) {
                    continue;
                }
                if (! isset($edlinkByProdi[$pid])) {
                    $edlinkByProdi[$pid] = ['completed' => 0, 'synced' => 0];
                }
                $edlinkByProdi[$pid]['completed']++;
                if (
                    $session->completion_source === LectureClassSession::COMPLETION_SOURCE_EDLINK
                    || filled($session->material_url)
                    || (is_array($session->material_attachments) && $session->material_attachments !== [])
                ) {
                    $edlinkByProdi[$pid]['synced']++;
                }
            }
        }

        $result = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $stats = $edlinkByProdi[$pid] ?? ['completed' => 0, 'synced' => 0];
            $result[$pid] = [
                'edlink_sync' => $stats['completed'] > 0
                    ? round(($stats['synced'] / $stats['completed']) * 100.0, 1)
                    : null,
            ];
        }

        $context['edlink'] = $result;

        return $context;
    }

    /**
     * Step 6: Checkpoint siklus akademik (scores, stage statuses, deadlines, top issues, executive summary).
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep6CheckpointsAndDeadlines(
        AcademicPeriod $period,
        ?AcademicPeriod $previousPeriod,
        Collection $programs,
        array $context,
    ): array {
        $today = Carbon::today();
        $dates = $this->resolveSemesterWindowDates($period);
        $prodiResults = [];

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $curr = (array) ($context['curriculum'][$pid] ?? []);
            $krs = (array) ($context['krs'][$pid] ?? []);
            $cls = (array) ($context['classes_grades'][$pid] ?? []);
            $ses = (array) ($context['sessions'][$pid] ?? []);
            $edl = (array) ($context['edlink'][$pid] ?? []);

            // Evaluate A1..A4 checkpoints
            $a1 = [
                'active_curriculum' => $this->evalBoolCheckpoint((bool) ($curr['active_curriculum'] ?? false)),
                'validated_curriculum' => $this->evalBoolCheckpoint((bool) ($curr['validated_curriculum'] ?? false)),
                'obe_design_score' => $this->evalPctCheckpoint($curr['obe_design_score'] ?? null, 70.0),
                'obe_assessment_score' => $this->evalPctCheckpoint($curr['obe_assessment_score'] ?? null, 70.0),
                'obe_stage' => [
                    'raw' => (string) ($curr['obe_stage'] ?? __('academic_cycle.obe_stages.not_started')),
                    'display' => (string) ($curr['obe_stage'] ?? __('academic_cycle.obe_stages.not_started')),
                    'state' => in_array((string) ($curr['obe_stage'] ?? ''), [__('academic_cycle.obe_stages.complete'), __('academic_cycle.obe_stages.implementation')], true)
                        ? 'pass'
                        : 'warn',
                ],
            ];

            $a2 = [
                'krs_schedule_complete' => $this->evalBoolCheckpoint((bool) ($krs['krs_schedule_complete'] ?? false)),
                'krs_opened' => $this->evalBoolCheckpoint((bool) ($krs['krs_opened'] ?? false)),
                'classes_vs_prev_period' => $this->evalPctCheckpoint($krs['classes_vs_prev_period'] ?? null, 80.0),
                'students_match_krs_rules' => $this->evalPctCheckpoint($krs['students_match_krs_rules'] ?? null, 90.0),
                'students_have_advisor' => $this->evalPctCheckpoint($krs['students_have_advisor'] ?? null, 95.0),
                'akm_generated' => $this->evalPctCheckpoint($krs['akm_generated'] ?? null, 95.0),
                'bills_ready' => $this->evalPctCheckpoint($krs['bills_ready'] ?? null, 80.0),
                'students_filled_krs' => $this->evalPctCheckpoint($krs['students_filled_krs'] ?? null, 85.0),
                'krs_approved_by_advisor' => $this->evalPctCheckpoint($krs['krs_approved_by_advisor'] ?? null, 85.0),
                'krs_validation_dated' => $this->evalBoolCheckpoint((bool) ($krs['krs_validation_dated'] ?? false)),
            ];

            $a3 = [
                'lecture_schedule_complete' => $this->evalPctCheckpoint($cls['lecture_schedule_complete'] ?? null, 90.0),
                'classes_have_lecturer' => $this->evalPctCheckpoint($cls['classes_have_lecturer'] ?? null, 100.0),
                'sessions_completed' => $this->evalPctCheckpoint($ses['sessions_completed'] ?? null, 75.0),
                'attendance_recorded' => $this->evalPctCheckpoint($ses['attendance_recorded'] ?? null, 85.0),
                'attendance_on_time' => $this->evalPctCheckpoint($ses['attendance_on_time'] ?? null, 80.0),
                'edlink_sync' => $this->evalPctCheckpoint($edl['edlink_sync'] ?? null, 50.0),
                'exam_card_permission_dated' => $this->evalBoolCheckpoint((bool) ($cls['exam_card_permission_dated'] ?? false)),
                'classes_have_uts_uas' => $this->evalPctCheckpoint($cls['classes_have_uts_uas'] ?? null, 90.0),
                'card_open_before_first_exam' => $this->evalBoolCheckpoint((bool) ($cls['card_open_before_first_exam'] ?? false)),
                'exam_matches_period_calendar' => $this->evalPctCheckpoint($cls['exam_matches_period_calendar'] ?? null, 90.0),
            ];

            $a4 = [
                'grading_schedule_dated' => $this->evalBoolCheckpoint((bool) ($cls['grading_schedule_dated'] ?? false)),
                'grading_opened' => $this->evalBoolCheckpoint((bool) ($cls['grading_opened'] ?? false)),
                'grade_composition_filled' => $this->evalPctCheckpoint($cls['grade_composition_filled'] ?? null, 85.0),
                'student_grades_filled' => $this->evalPctCheckpoint($cls['student_grades_filled'] ?? null, 90.0),
                'class_grades_locked' => $this->evalPctCheckpoint($cls['class_grades_locked'] ?? null, 90.0),
                'grades_published_khs_open' => $this->evalPctCheckpoint($cls['grades_published_khs_open'] ?? null, 85.0),
            ];

            $curriculumEval = $this->scoreStage(self::STAGE_CURRICULUM, $a1, $today, $dates['stages'][self::STAGE_CURRICULUM], ($curr['course_count'] ?? 0) > 0 || (bool) ($curr['active_curriculum'] ?? false));
            $krsEval = $this->scoreStage(self::STAGE_KRS, $a2, $today, $dates['stages'][self::STAGE_KRS], (($krs['active_students'] ?? 0) > 0 || ($krs['current_classes'] ?? 0) > 0));
            $lectureEval = $this->scoreStage(self::STAGE_LECTURE, $a3, $today, $dates['stages'][self::STAGE_LECTURE], ($cls['class_count'] ?? 0) > 0);
            $gradingEval = $this->scoreStage(self::STAGE_GRADING, $a4, $today, $dates['stages'][self::STAGE_GRADING], ($cls['class_count'] ?? 0) > 0);

            $prodiResults[$pid] = [
                'study_program_id' => $pid,
                'curriculum_status' => $curriculumEval['status'],
                'curriculum_score' => $curriculumEval['score'],
                'krs_status' => $krsEval['status'],
                'krs_score' => $krsEval['score'],
                'lecture_status' => $lectureEval['status'],
                'lecture_score' => $lectureEval['score'],
                'grading_status' => $gradingEval['status'],
                'grading_score' => $gradingEval['score'],
                'checkpoints' => [
                    self::STAGE_CURRICULUM => $a1,
                    self::STAGE_KRS => $a2,
                    self::STAGE_LECTURE => $a3,
                    self::STAGE_GRADING => $a4,
                ],
            ];
        }

        $stageSummaries = $this->aggregateStageSummaries($prodiResults, $dates['stages'], $today);
        $topIssues = $this->aggregateTopIssues($prodiResults);

        $context['evaluated'] = [
            'semester_start_date' => $dates['semester_start']->toDateString(),
            'semester_end_date' => $dates['semester_end']->toDateString(),
            'stages_dates' => [
                self::STAGE_CURRICULUM => [
                    'start' => $dates['stages'][self::STAGE_CURRICULUM]['start']->toDateString(),
                    'end' => $dates['stages'][self::STAGE_CURRICULUM]['end']->toDateString(),
                ],
                self::STAGE_KRS => [
                    'start' => $dates['stages'][self::STAGE_KRS]['start']->toDateString(),
                    'end' => $dates['stages'][self::STAGE_KRS]['end']->toDateString(),
                ],
                self::STAGE_LECTURE => [
                    'start' => $dates['stages'][self::STAGE_LECTURE]['start']->toDateString(),
                    'end' => $dates['stages'][self::STAGE_LECTURE]['end']->toDateString(),
                ],
                self::STAGE_GRADING => [
                    'start' => $dates['stages'][self::STAGE_GRADING]['start']->toDateString(),
                    'end' => $dates['stages'][self::STAGE_GRADING]['end']->toDateString(),
                ],
            ],
            'prodi_results' => $prodiResults,
            'stage_summaries' => $stageSummaries,
            'top_issues' => $topIssues,
        ];

        return $context;
    }

    /**
     * Step 7: Rekap pelaporan PDDikti for previous academic period + finalize deadlines & executive summary.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  list<int>  $programIds
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep7PddiktiRecap(
        AcademicPeriod $period,
        ?AcademicPeriod $previousPeriod,
        Collection $programs,
        array $programIds,
        array $context,
    ): array {
        $prevName = $previousPeriod?->name ?? $this->guessPreviousPeriodName($period);
        $semesterStart = Carbon::parse((string) ($context['evaluated']['semester_start_date'] ?? now()->toDateString()));
        $closeDate = $previousPeriod?->end_date !== null
            ? $previousPeriod->end_date->copy()->addMonths(2)
            : $semesterStart->copy()->addDays(45);

        $totalAkm = 0;
        $totalReported = 0;
        $byProdi = [];

        $prevStatuses = $previousPeriod instanceof AcademicPeriod
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $previousPeriod->getKey())
                ->with('student:id,study_program_id,feeder_registration_id,feeder_synced_at')
                ->get()
            : collect();

        $currStatuses = $prevStatuses->isEmpty()
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->with('student:id,study_program_id,feeder_registration_id,feeder_synced_at')
                ->get()
            : collect();

        $sourceStatuses = $prevStatuses->isNotEmpty() ? $prevStatuses : $currStatuses;
        $grouped = $sourceStatuses->groupBy(static fn (StudentSemesterStatus $st): int => (int) ($st->student?->study_program_id ?? 0));

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $rows = $grouped->get($pid, collect());
            $prodiTotal = $rows->count();
            $prodiReported = 0;

            foreach ($rows as $row) {
                if (filled($row->student?->feeder_registration_id) || $row->student?->feeder_synced_at !== null) {
                    $prodiReported++;
                }
            }

            $pct = $prodiTotal > 0 ? round(($prodiReported / $prodiTotal) * 100.0, 1) : 100.0;
            $totalAkm += $prodiTotal;
            $totalReported += $prodiReported;

            $byProdi[] = [
                'study_program_id' => $pid,
                'faculty_id' => (int) $program->faculty_id,
                'faculty_name' => (string) ($program->faculty?->name ?? '-'),
                'program_name' => $program->formatted_name,
                'reported_count' => $prodiReported,
                'total_akm_count' => $prodiTotal,
                'percentage' => $pct,
                'is_complete' => $prodiTotal === 0 || $prodiReported >= $prodiTotal,
            ];
        }

        $context['pddikti'] = [
            'prev_period_name' => $prevName,
            'close_date' => $closeDate->toDateString(),
            'reported_count' => $totalReported,
            'total_akm_count' => $totalAkm,
            'by_prodi' => $byProdi,
        ];

        // Build full deadlines & global executive summary now that PDDIKTI data is available
        $prodiResults = (array) ($context['evaluated']['prodi_results'] ?? []);
        $deadlines = $this->buildDeadlinesList(
            $period,
            $programs,
            $prodiResults,
            $context['pddikti'],
            Carbon::today(),
        );

        $unitLabel = $this->resolveUnitLabel($this->resolveDefaultUnitKey());
        $execSummary = $this->buildExecutiveSummaryPayload(
            periodName: (string) $period->name,
            unitLabel: $unitLabel,
            programs: $programs,
            prodiResults: $prodiResults,
            stageSummaries: (array) ($context['evaluated']['stage_summaries'] ?? []),
            deadlines: $deadlines,
        );

        $context['evaluated']['deadlines'] = $deadlines;
        $context['evaluated']['executive_summary'] = $execSummary;

        return $context;
    }

    /**
     * Step 8: Persist snapshot header and all per-prodi results transactionally.
     *
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function executeStep8PersistSnapshot(AcademicPeriod $period, array $context): array
    {
        $startedMs = (int) ($context['started_at_ms'] ?? round(microtime(true) * 1000));
        $durationMs = max(1, (int) round(microtime(true) * 1000) - $startedMs);
        $evaluated = (array) ($context['evaluated'] ?? []);
        $pddikti = (array) ($context['pddikti'] ?? []);

        $snapshot = DB::transaction(function () use ($period, $context, $durationMs, $evaluated, $pddikti): AcademicCycleSnapshot {
            $snapshot = AcademicCycleSnapshot::query()->updateOrCreate(
                ['ref_academic_period_id' => (int) $period->getKey()],
                [
                    'computed_at' => now(),
                    'computed_by' => isset($context['computed_by']) && is_numeric($context['computed_by'])
                        ? (int) $context['computed_by']
                        : null,
                    'computed_by_name' => filled($context['computed_by_name'] ?? null)
                        ? (string) $context['computed_by_name']
                        : __('academic_cycle.system_user'),
                    'duration_ms' => $durationMs,
                    'semester_start_date' => $evaluated['semester_start_date'] ?? null,
                    'semester_end_date' => $evaluated['semester_end_date'] ?? null,
                    'pddikti_prev_period_name' => $pddikti['prev_period_name'] ?? null,
                    'pddikti_close_date' => $pddikti['close_date'] ?? null,
                    'pddikti_reported_count' => (int) ($pddikti['reported_count'] ?? 0),
                    'pddikti_total_akm_count' => (int) ($pddikti['total_akm_count'] ?? 0),
                    'pddikti_by_prodi' => (array) ($pddikti['by_prodi'] ?? []),
                    'stage_summaries' => (array) ($evaluated['stage_summaries'] ?? []),
                    'deadlines' => (array) ($evaluated['deadlines'] ?? []),
                    'executive_summary' => (array) ($evaluated['executive_summary'] ?? []),
                    'top_issues' => (array) ($evaluated['top_issues'] ?? []),
                ],
            );

            AcademicCycleProdiResult::query()
                ->where('academic_cycle_snapshot_id', $snapshot->getKey())
                ->delete();

            $now = now();
            $rowsToInsert = [];
            foreach ((array) ($evaluated['prodi_results'] ?? []) as $row) {
                $rowsToInsert[] = [
                    'academic_cycle_snapshot_id' => (int) $snapshot->getKey(),
                    'study_program_id' => (int) $row['study_program_id'],
                    'curriculum_status' => (string) $row['curriculum_status'],
                    'curriculum_score' => max(0, min(100, (int) $row['curriculum_score'])),
                    'krs_status' => (string) $row['krs_status'],
                    'krs_score' => max(0, min(100, (int) $row['krs_score'])),
                    'lecture_status' => (string) $row['lecture_status'],
                    'lecture_score' => max(0, min(100, (int) $row['lecture_score'])),
                    'grading_status' => (string) $row['grading_status'],
                    'grading_score' => max(0, min(100, (int) $row['grading_score'])),
                    'checkpoints' => json_encode($row['checkpoints'] ?? [], JSON_UNESCAPED_UNICODE),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($rowsToInsert !== []) {
                AcademicCycleProdiResult::query()->insert($rowsToInsert);
            }

            return $snapshot;
        });

        $context['snapshot_id'] = (int) $snapshot->getKey();
        $context['duration_ms'] = $durationMs;

        return $context;
    }

    /**
     * Build 100% view-ready monitoring data for /academic/monitoring-siklusakademik (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    public function buildMonitoringViewData(int $academicPeriodId, string $unitKey, ?int $educationLevelId): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);
        $periodName = $period instanceof AcademicPeriod ? (string) $period->name : '-';
        $unitLabel = $this->resolveUnitLabel($unitKey);
        $levelLabel = $educationLevelId !== null
            ? (string) ($this->getEducationLevelOptions()[$educationLevelId] ?? __('academic_cycle.filters.all_levels'))
            : __('academic_cycle.filters.all_levels');

        $snapshot = $period instanceof AcademicPeriod
            ? AcademicCycleSnapshot::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->with(['prodiResults.studyProgram.faculty'])
                ->first()
            : null;

        $printQuery = array_filter([
            'period_id' => $academicPeriodId,
            'unit_key' => $unitKey,
            'education_level_id' => $educationLevelId,
        ], static fn (mixed $v): bool => filled($v));

        if (! $snapshot instanceof AcademicCycleSnapshot || ! $period instanceof AcademicPeriod) {
            return [
                'has_snapshot' => false,
                'period_id' => $academicPeriodId,
                'period_name' => $periodName,
                'unit_key' => $unitKey,
                'unit_label' => $unitLabel,
                'education_level_id' => $educationLevelId,
                'education_level_label' => $levelLabel,
                'empty_title' => __('academic_cycle.empty.title', ['period' => $periodName]),
                'empty_description' => __('academic_cycle.empty.description'),
                'print_report_url' => route('academic.monitoring.cycle.print-report', $printQuery),
                'print_summary_url' => route('academic.monitoring.cycle.print-summary', $printQuery),
                'computed_at_label' => '-',
                'computed_by_name' => '-',
                'duration_label' => '-',
                'pddikti' => null,
                'stepper_cards' => [],
                'timeline' => null,
                'overdue_deadlines' => [],
                'upcoming_deadlines' => [],
                'all_deadlines' => [],
                'summary' => [
                    'subtitle' => __('academic_cycle.summary_modal.subtitle', ['period' => $periodName, 'unit' => $unitLabel]),
                    'kondisi_umum' => '',
                    'perlu_perhatian_heading' => '',
                    'perlu_perhatian' => [],
                    'saran_utama' => [],
                    'copy_text' => '',
                ],
                'stage_tables' => [],
                'prodi_count' => 0,
            ];
        }

        $scopedPrograms = $this->resolveScopedStudyPrograms($unitKey, $educationLevelId);
        $scopedIds = $scopedPrograms->pluck('id')->map(static fn (mixed $id): int => (int) $id)->flip()->all();

        $resultsByProdi = [];
        foreach ($snapshot->prodiResults as $res) {
            $pid = (int) $res->study_program_id;
            if (! isset($scopedIds[$pid])) {
                continue;
            }
            $resultsByProdi[$pid] = [
                'study_program_id' => $pid,
                'curriculum_status' => (string) $res->curriculum_status,
                'curriculum_score' => (int) $res->curriculum_score,
                'krs_status' => (string) $res->krs_status,
                'krs_score' => (int) $res->krs_score,
                'lecture_status' => (string) $res->lecture_status,
                'lecture_score' => (int) $res->lecture_score,
                'grading_status' => (string) $res->grading_status,
                'grading_score' => (int) $res->grading_score,
                'checkpoints' => (array) $res->checkpoints,
            ];
        }

        $today = Carbon::today();
        $dates = $this->resolveSemesterWindowDates($period, $snapshot->semester_start_date, $snapshot->semester_end_date);
        $stageSummaries = $this->aggregateStageSummaries($resultsByProdi, $dates['stages'], $today);
        $topIssues = $this->aggregateTopIssues($resultsByProdi);

        // Scope PDDIKTI strip to selected unit/level
        $pddiktiRows = array_values(array_filter(
            (array) ($snapshot->pddikti_by_prodi ?? []),
            static fn (array $row): bool => isset($scopedIds[(int) ($row['study_program_id'] ?? 0)]),
        ));
        $pddiktiReported = array_sum(array_column($pddiktiRows, 'reported_count'));
        $pddiktiTotal = array_sum(array_column($pddiktiRows, 'total_akm_count'));
        $pddiktiBehind = count(array_filter($pddiktiRows, static fn (array $r): bool => ! ($r['is_complete'] ?? true)));
        $pddiktiPct = $pddiktiTotal > 0 ? round(($pddiktiReported / $pddiktiTotal) * 100.0, 1) : 100.0;
        $pddiktiCloseLabel = $snapshot->pddikti_close_date !== null
            ? $snapshot->pddikti_close_date->locale(app()->getLocale())->translatedFormat('j F Y')
            : '-';

        $pddiktiData = [
            'prev_period_name' => (string) ($snapshot->pddikti_prev_period_name ?? '-'),
            'close_date' => $snapshot->pddikti_close_date?->toDateString(),
            'close_date_label' => $pddiktiCloseLabel,
            'reported_count' => $pddiktiReported,
            'total_akm_count' => $pddiktiTotal,
            'percentage' => $pddiktiPct,
            'percentage_formatted' => number_format($pddiktiPct, 1, ',', '.'),
            'behind_count' => $pddiktiBehind,
            'strip_message' => __('academic_cycle.pddikti.strip_message', [
                'prev_period' => (string) ($snapshot->pddikti_prev_period_name ?? '-'),
                'date' => $pddiktiCloseLabel,
                'pct' => number_format($pddiktiPct, 1, ',', '.'),
                'reported' => number_format($pddiktiReported, 0, ',', '.'),
                'total' => number_format($pddiktiTotal, 0, ',', '.'),
                'behind' => $pddiktiBehind,
            ]),
            'by_prodi' => array_map(static function (array $row): array {
                $pct = (float) ($row['percentage'] ?? 0);

                return array_merge($row, [
                    'percentage_formatted' => number_format($pct, 1, ',', '.').'%',
                    'badge_color' => ($row['is_complete'] ?? false) ? 'success' : ($pct >= 75 ? 'warning' : 'danger'),
                    'status_label' => ($row['is_complete'] ?? false)
                        ? __('academic_cycle.pddikti.status_complete')
                        : __('academic_cycle.pddikti.status_incomplete'),
                ]);
            }, $pddiktiRows),
        ];

        $deadlines = $this->buildDeadlinesList(
            $period,
            $scopedPrograms,
            $resultsByProdi,
            [
                'prev_period_name' => $pddiktiData['prev_period_name'],
                'close_date' => $pddiktiData['close_date'],
                'by_prodi' => $pddiktiRows,
            ],
            $today,
        );

        $overdueDeadlines = array_values(array_filter($deadlines, static fn (array $d): bool => $d['status'] === 'overdue'));
        $upcomingDeadlines = array_values(array_filter(
            $deadlines,
            static fn (array $d): bool => $d['status'] === 'upcoming' && $d['days_diff'] >= 0 && $d['days_diff'] <= 14 && $d['behind_count'] > 0,
        ));

        $timeline = $this->buildTimelineViewModel($periodName, $dates['semester_start'], $dates['semester_end'], $today, $deadlines);

        $summary = $this->buildExecutiveSummaryPayload(
            periodName: $periodName,
            unitLabel: $unitLabel,
            programs: $scopedPrograms,
            prodiResults: $resultsByProdi,
            stageSummaries: $stageSummaries,
            deadlines: $deadlines,
        );

        $stepperCards = $this->buildStepperCards($stageSummaries, count($overdueDeadlines), count($upcomingDeadlines));
        $stageTables = $this->buildStageTables($scopedPrograms, $resultsByProdi);

        return [
            'has_snapshot' => true,
            'period_id' => (int) $period->getKey(),
            'period_name' => $periodName,
            'unit_key' => $unitKey,
            'unit_label' => $unitLabel,
            'education_level_id' => $educationLevelId,
            'education_level_label' => $levelLabel,
            'computed_at_label' => $snapshot->computed_at
                ? $snapshot->computed_at->locale(app()->getLocale())->translatedFormat('j F Y, H:i').' WIB'
                : '-',
            'computed_by_name' => (string) ($snapshot->computed_by_name ?: __('academic_cycle.system_user')),
            'duration_label' => sprintf('%.1f dtk', max(0.1, ((int) $snapshot->duration_ms) / 1000)),
            'print_report_url' => route('academic.monitoring.cycle.print-report', $printQuery),
            'print_summary_url' => route('academic.monitoring.cycle.print-summary', $printQuery),
            'pddikti' => $pddiktiData,
            'stepper_cards' => $stepperCards,
            'timeline' => $timeline,
            'overdue_deadlines' => $overdueDeadlines,
            'upcoming_deadlines' => $upcomingDeadlines,
            'all_deadlines' => $deadlines,
            'summary' => $summary,
            'stage_summaries' => $stageSummaries,
            'stage_tables' => $stageTables,
            'top_issues' => $topIssues,
            'prodi_count' => $scopedPrograms->count(),
            'empty_title' => '',
            'empty_description' => '',
        ];
    }

    /**
     * Build 100% view-ready data for BOTH print routes:
     * - /academic/monitoring-siklusakademikcetak (A4 landscape full report Sections 1..6 + Appendices A1..A4 & B)
     * - /academic/monitoring-siklusakademik/cetak-ringkasan (clean 1-page A4 portrait summary)
     *
     * @return array<string, mixed>
     */
    public function buildPrintableReportData(int $academicPeriodId, string $unitKey, ?int $educationLevelId): array
    {
        $viewData = $this->buildMonitoringViewData($academicPeriodId, $unitKey, $educationLevelId);
        $kop = $this->classReportService->buildKopHeader();
        $scopedPrograms = $this->resolveScopedStudyPrograms($unitKey, $educationLevelId);

        $backParams = array_filter([
            'period_id' => $academicPeriodId,
            'unit_key' => $unitKey,
            'education_level_id' => $educationLevelId,
        ], static fn (mixed $v): bool => filled($v));

        $backUrl = AcademicCycleMonitoringPage::getUrl($backParams, panel: 'academic');

        // Determine active running stage
        $activeStageLabel = __('academic_cycle.stages.kurikulum');
        foreach ((array) ($viewData['stage_summaries'] ?? []) as $stage) {
            if (($stage['stage_state'] ?? '') === __('academic_cycle.stage_states.running')) {
                $activeStageLabel = (string) $stage['label'];
                break;
            }
        }

        $attentionProdiCount = count((array) ($viewData['summary']['perlu_perhatian'] ?? []));
        $overdueCount = count((array) ($viewData['overdue_deadlines'] ?? []));
        $upcomingCount = count((array) ($viewData['upcoming_deadlines'] ?? []));

        $executiveKpis = [
            [
                'label' => __('academic_cycle.report.kpis.period'),
                'value' => $viewData['period_name'],
                'sub' => $viewData['education_level_label'],
                'accent' => '#0E4D82',
            ],
            [
                'label' => __('academic_cycle.report.kpis.study_programs'),
                'value' => (string) $viewData['prodi_count'],
                'sub' => $viewData['unit_label'],
                'accent' => '#0284C7',
            ],
            [
                'label' => __('academic_cycle.report.kpis.current_stage'),
                'value' => $activeStageLabel,
                'sub' => __('academic_cycle.report.kpis.active_phase_sub'),
                'accent' => '#0F766E',
            ],
            [
                'label' => __('academic_cycle.report.kpis.prodi_need_action'),
                'value' => (string) $attentionProdiCount,
                'sub' => __('academic_cycle.report.kpis.of_prodi', ['total' => $viewData['prodi_count']]),
                'accent' => $attentionProdiCount > 0 ? '#D97706' : '#15803D',
            ],
            [
                'label' => __('academic_cycle.report.kpis.overdue_deadlines'),
                'value' => (string) $overdueCount,
                'sub' => __('academic_cycle.report.kpis.unmet_sub'),
                'accent' => $overdueCount > 0 ? '#DC2626' : '#15803D',
            ],
            [
                'label' => __('academic_cycle.report.kpis.upcoming_14_days'),
                'value' => (string) $upcomingCount,
                'sub' => __('academic_cycle.report.kpis.upcoming_sub'),
                'accent' => $upcomingCount > 0 ? '#B45309' : '#475569',
            ],
        ];

        // Section 4: Faculty-grouped prodi status matrix
        $facultyGroups = $this->buildFacultyGroupedProdiMatrix($scopedPrograms, (array) ($viewData['stage_tables'] ?? []));

        // Appendix B legend
        $statusLegend = [
            ['status' => AcademicCycleProdiResult::STATUS_PASSED, 'bg' => '#DCFCE7', 'fg' => '#166534', 'desc' => __('academic_cycle.report.legend.passed')],
            ['status' => AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION, 'bg' => '#FEF3C7', 'fg' => '#92400E', 'desc' => __('academic_cycle.report.legend.needs_attention')],
            ['status' => AcademicCycleProdiResult::STATUS_NOT_ACHIEVED, 'bg' => '#FEE2E2', 'fg' => '#991B1B', 'desc' => __('academic_cycle.report.legend.not_achieved')],
            ['status' => AcademicCycleProdiResult::STATUS_BLOCKED, 'bg' => '#F3E8FF', 'fg' => '#6B21A8', 'desc' => __('academic_cycle.report.legend.blocked')],
            ['status' => AcademicCycleProdiResult::STATUS_NOT_YET_DUE, 'bg' => '#E0F2FE', 'fg' => '#075985', 'desc' => __('academic_cycle.report.legend.not_yet_due')],
            ['status' => AcademicCycleProdiResult::STATUS_NO_DATA, 'bg' => '#F4F4F5', 'fg' => '#52525B', 'desc' => __('academic_cycle.report.legend.no_data')],
        ];

        $todayLabel = Carbon::today()->locale(app()->getLocale())->translatedFormat('j F Y');

        return [
            'title' => __('academic_cycle.report.document_title'),
            'summary_title' => __('academic_cycle.summary_modal.heading'),
            'back_url' => $backUrl,
            'has_snapshot' => $viewData['has_snapshot'],
            'kop' => $kop,
            'meta' => [
                'scope' => sprintf('%s · %s · %s', $viewData['period_name'], $viewData['unit_label'], $viewData['education_level_label']),
                'data_state' => $viewData['has_snapshot']
                    ? __('academic_cycle.report.meta.snapshot_state', ['time' => $viewData['computed_at_label'], 'user' => $viewData['computed_by_name']])
                    : __('academic_cycle.report.meta.no_snapshot_state'),
                'position_date' => $todayLabel,
                'printed_at' => $kop['printed_at'],
                'printed_by' => $kop['printed_by'],
            ],
            'period_name' => $viewData['period_name'],
            'unit_label' => $viewData['unit_label'],
            'education_level_label' => $viewData['education_level_label'],
            'executive_kpis' => $executiveKpis,
            'summary' => $viewData['summary'],
            'stage_summaries' => (array) ($viewData['stage_summaries'] ?? []),
            'overdue_deadlines' => (array) ($viewData['overdue_deadlines'] ?? []),
            'all_deadlines' => (array) ($viewData['all_deadlines'] ?? []),
            'faculty_groups' => $facultyGroups,
            'top_issues' => (array) ($viewData['top_issues'] ?? []),
            'stage_tables' => (array) ($viewData['stage_tables'] ?? []),
            'pddikti' => $viewData['pddikti'],
            'status_legend' => $statusLegend,
        ];
    }

    /**
     * Evaluate a boolean checkpoint.
     *
     * @return array{raw: bool, display: string, state: string}
     */
    public function evalBoolCheckpoint(bool $value): array
    {
        return [
            'raw' => $value,
            'display' => $value ? __('academic_cycle.values.yes') : __('academic_cycle.values.no'),
            'state' => $value ? 'pass' : 'fail',
        ];
    }

    /**
     * Evaluate a percentage checkpoint against its target threshold.
     *
     * @return array{raw: ?float, display: string, state: string}
     */
    public function evalPctCheckpoint(?float $value, float $target): array
    {
        if ($value === null) {
            return [
                'raw' => null,
                'display' => '-',
                'state' => 'na',
            ];
        }

        $state = $value >= $target
            ? 'pass'
            : ($value >= ($target * 0.6) ? 'warn' : 'fail');

        return [
            'raw' => $value,
            'display' => number_format($value, 1, ',', '.').'%',
            'state' => $state,
        ];
    }

    /**
     * Compute a stage's 0..100 score and semantic status from its evaluated checkpoints.
     *
     * @param  array<string, array{raw: mixed, display: string, state: string}>  $evaluated
     * @param  array{start: Carbon, end: Carbon}  $window
     * @return array{score: int, status: string}
     */
    public function scoreStage(string $stageKey, array $evaluated, Carbon $today, array $window, bool $hasData): array
    {
        if (! $hasData) {
            if ($today->lt($window['start'])) {
                return ['score' => 0, 'status' => AcademicCycleProdiResult::STATUS_NOT_YET_DUE];
            }

            return ['score' => 0, 'status' => AcademicCycleProdiResult::STATUS_NO_DATA];
        }

        $definitions = self::checkpointDefinitions()[$stageKey] ?? [];
        $totalWeight = 0.0;
        $earnedWeight = 0.0;
        $mandatoryFailed = 0;
        $mandatoryWarn = 0;

        foreach ($definitions as $def) {
            $item = $evaluated[$def['key']] ?? ['state' => 'na', 'raw' => null];
            $state = (string) ($item['state'] ?? 'na');
            $weight = $def['mandatory'] ? 2.0 : 1.0;

            if ($state === 'na') {
                continue;
            }

            $totalWeight += $weight;

            if ($state === 'pass') {
                $earnedWeight += $weight;
            } elseif ($state === 'warn') {
                $earnedWeight += ($weight * 0.6);
                if ($def['mandatory']) {
                    $mandatoryWarn++;
                }
            } else {
                if ($def['mandatory']) {
                    $mandatoryFailed++;
                }
            }
        }

        $score = $totalWeight > 0 ? (int) round(($earnedWeight / $totalWeight) * 100.0) : 0;

        if ($today->lt($window['start']) && $score < 50) {
            return ['score' => $score, 'status' => AcademicCycleProdiResult::STATUS_NOT_YET_DUE];
        }

        $status = match (true) {
            $mandatoryFailed === 0 && $score >= 80 => AcademicCycleProdiResult::STATUS_PASSED,
            $mandatoryFailed <= 1 && $score >= 55 => AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION,
            $mandatoryFailed >= 3 && $score < 35 => AcademicCycleProdiResult::STATUS_BLOCKED,
            default => AcademicCycleProdiResult::STATUS_NOT_ACHIEVED,
        };

        return ['score' => $score, 'status' => $status];
    }

    /**
     * Resolve semester start/end dates and per-stage windows gracefully even when optional period dates are null.
     *
     * @return array{
     *     semester_start: Carbon,
     *     semester_end: Carbon,
     *     stages: array<string, array{start: Carbon, end: Carbon}>
     * }
     */
    public function resolveSemesterWindowDates(
        AcademicPeriod $period,
        ?Carbon $overrideStart = null,
        ?Carbon $overrideEnd = null,
    ): array {
        $yearPrefix = substr((string) $period->code, 0, 4);
        $year = ctype_digit($yearPrefix) ? (int) $yearPrefix : (int) now()->year;
        $semDigit = substr((string) $period->code, -1);

        $fallbackStart = match ($semDigit) {
            '2' => Carbon::create($year + 1, 2, 1),
            '3' => Carbon::create($year + 1, 7, 1),
            default => Carbon::create($year, 9, 1),
        };
        $fallbackEnd = match ($semDigit) {
            '2' => Carbon::create($year + 1, 7, 31),
            '3' => Carbon::create($year + 1, 8, 31),
            default => Carbon::create($year + 1, 2, 28),
        };

        $lectureStart = $period->lecture_start_date?->copy()
            ?? $period->start_date?->copy()
            ?? $fallbackStart->copy();
        $lectureEnd = $period->lecture_end_date?->copy()
            ?? $period->end_date?->copy()
            ?? $fallbackEnd->copy();

        if ($lectureEnd->lte($lectureStart)) {
            $lectureEnd = $lectureStart->copy()->addMonths(5);
        }

        $krsStart = $period->study_plan_start_at?->copy()->startOfDay()
            ?? $lectureStart->copy()->subDays(21);
        $krsEnd = $period->study_plan_end_at?->copy()->startOfDay()
            ?? $lectureStart->copy()->addDays(7);

        $currStart = $krsStart->copy()->subDays(30);
        $currEnd = $krsStart->copy()->subDay();

        $gradingStart = $period->final_exam_start_date?->copy()
            ?? $lectureEnd->copy()->subDays(21);
        $gradingEnd = $period->grading_end_at?->copy()->startOfDay()
            ?? $lectureEnd->copy()->addDays(14);

        $semesterStart = $overrideStart?->copy() ?? ($currStart->lt($lectureStart) ? $krsStart->copy() : $lectureStart->copy());
        $semesterEnd = $overrideEnd?->copy() ?? ($gradingEnd->gt($lectureEnd) ? $gradingEnd->copy() : $lectureEnd->copy());

        return [
            'semester_start' => $semesterStart,
            'semester_end' => $semesterEnd,
            'stages' => [
                self::STAGE_CURRICULUM => ['start' => $currStart, 'end' => $currEnd],
                self::STAGE_KRS => ['start' => $krsStart, 'end' => $krsEnd],
                self::STAGE_LECTURE => ['start' => $lectureStart, 'end' => $lectureEnd],
                self::STAGE_GRADING => ['start' => $gradingStart, 'end' => $gradingEnd],
            ],
        ];
    }

    /**
     * Aggregate counts and date ranges for the 4 cycle stages.
     *
     * @param  array<int, array<string, mixed>>  $prodiResults
     * @param  array<string, array{start: Carbon, end: Carbon}>  $stageDates
     * @return list<array<string, mixed>>
     */
    public function aggregateStageSummaries(array $prodiResults, array $stageDates, Carbon $today): array
    {
        $meta = [
            1 => ['key' => self::STAGE_CURRICULUM, 'label' => __('academic_cycle.stages.kurikulum'), 'field' => 'curriculum_status', 'score_field' => 'curriculum_score'],
            2 => ['key' => self::STAGE_KRS, 'label' => __('academic_cycle.stages.persiapan_krs'), 'field' => 'krs_status', 'score_field' => 'krs_score'],
            3 => ['key' => self::STAGE_LECTURE, 'label' => __('academic_cycle.stages.perkuliahan'), 'field' => 'lecture_status', 'score_field' => 'lecture_score'],
            4 => ['key' => self::STAGE_GRADING, 'label' => __('academic_cycle.stages.penilaian'), 'field' => 'grading_status', 'score_field' => 'grading_score'],
        ];

        $summaries = [];
        foreach ($meta as $no => $item) {
            $counts = [
                AcademicCycleProdiResult::STATUS_PASSED => 0,
                AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION => 0,
                AcademicCycleProdiResult::STATUS_NOT_ACHIEVED => 0,
                AcademicCycleProdiResult::STATUS_BLOCKED => 0,
                AcademicCycleProdiResult::STATUS_NOT_YET_DUE => 0,
                AcademicCycleProdiResult::STATUS_NO_DATA => 0,
            ];
            $scoreSum = 0;
            $total = count($prodiResults);

            foreach ($prodiResults as $res) {
                $st = (string) ($res[$item['field']] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
                if (! isset($counts[$st])) {
                    $counts[$st] = 0;
                }
                $counts[$st]++;
                $scoreSum += (int) ($res[$item['score_field']] ?? 0);
            }

            $window = $stageDates[$item['key']];
            $stageState = match (true) {
                $today->lt($window['start']) => __('academic_cycle.stage_states.upcoming'),
                $today->gt($window['end']) => __('academic_cycle.stage_states.finished'),
                default => __('academic_cycle.stage_states.running'),
            };

            $stageStateColor = match (true) {
                $today->lt($window['start']) => 'gray',
                $today->gt($window['end']) => 'info',
                default => 'primary',
            };

            $summaries[] = [
                'no' => $no,
                'key' => $item['key'],
                'label' => $item['label'],
                'start_date' => $window['start']->toDateString(),
                'end_date' => $window['end']->toDateString(),
                'start_label' => $window['start']->locale(app()->getLocale())->translatedFormat('j M Y'),
                'end_label' => $window['end']->locale(app()->getLocale())->translatedFormat('j M Y'),
                'stage_state' => $stageState,
                'stage_state_color' => $stageStateColor,
                'avg_score' => $total > 0 ? (int) round($scoreSum / $total) : 0,
                'total_prodi' => $total,
                'passed' => $counts[AcademicCycleProdiResult::STATUS_PASSED],
                'needs_attention' => $counts[AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION],
                'not_achieved' => $counts[AcademicCycleProdiResult::STATUS_NOT_ACHIEVED],
                'blocked' => $counts[AcademicCycleProdiResult::STATUS_BLOCKED],
                'not_yet_due' => $counts[AcademicCycleProdiResult::STATUS_NOT_YET_DUE],
                'no_data' => $counts[AcademicCycleProdiResult::STATUS_NO_DATA],
            ];
        }

        return $summaries;
    }

    /**
     * Aggregate the top 15 checkpoint issues across study programs (Section 5 of the report).
     *
     * @param  array<int, array<string, mixed>>  $prodiResults
     * @return list<array<string, mixed>>
     */
    public function aggregateTopIssues(array $prodiResults): array
    {
        $stageLabels = [
            self::STAGE_CURRICULUM => __('academic_cycle.stages.kurikulum'),
            self::STAGE_KRS => __('academic_cycle.stages.persiapan_krs'),
            self::STAGE_LECTURE => __('academic_cycle.stages.perkuliahan'),
            self::STAGE_GRADING => __('academic_cycle.stages.penilaian'),
        ];

        $issues = [];
        foreach (self::checkpointDefinitions() as $stageKey => $defs) {
            foreach ($defs as $def) {
                $failCount = 0;
                $warnCount = 0;

                foreach ($prodiResults as $res) {
                    $cp = $res['checkpoints'][$stageKey][$def['key']] ?? null;
                    $state = (string) ($cp['state'] ?? 'na');
                    if ($state === 'fail') {
                        $failCount++;
                    } elseif ($state === 'warn') {
                        $warnCount++;
                    }
                }

                if ($failCount === 0 && $warnCount === 0) {
                    continue;
                }

                $issues[] = [
                    'stage_key' => $stageKey,
                    'stage_label' => $stageLabels[$stageKey] ?? $stageKey,
                    'checkpoint_key' => $def['key'],
                    'checkpoint_label' => $def['label'],
                    'mandatory' => $def['mandatory'],
                    'mandatory_label' => $def['mandatory'] ? __('academic_cycle.values.yes') : __('academic_cycle.values.no'),
                    'target' => $def['target'],
                    'not_achieved_count' => $failCount,
                    'needs_attention_count' => $warnCount,
                    'severity_weight' => ($failCount * 3) + ($warnCount * 1) + ($def['mandatory'] ? 2 : 0),
                ];
            }
        }

        usort($issues, static fn (array $a, array $b): int => $b['severity_weight'] <=> $a['severity_weight']);
        $top = array_slice($issues, 0, 15);

        $numbered = [];
        foreach ($top as $idx => $item) {
            $item['no'] = $idx + 1;
            $numbered[] = $item;
        }

        return $numbered;
    }

    /**
     * Build semester milestone deadlines with affected study programs and WhatsApp-ready reminders.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $prodiResults
     * @param  array<string, mixed>  $pddikti
     * @return list<array<string, mixed>>
     */
    public function buildDeadlinesList(
        AcademicPeriod $period,
        Collection $programs,
        array $prodiResults,
        array $pddikti,
        Carbon $today,
    ): array {
        $dates = $this->resolveSemesterWindowDates($period);
        $totalProdi = $programs->count();
        $programById = $programs->keyBy('id');

        $specs = [
            [
                'id' => 'curriculum_validation',
                'title' => __('academic_cycle.deadlines.curriculum_validation'),
                'date' => $dates['stages'][self::STAGE_CURRICULUM]['end'],
                'stage_key' => self::STAGE_CURRICULUM,
                'checkpoint_keys' => ['active_curriculum', 'validated_curriculum'],
                'is_pddikti' => false,
            ],
            [
                'id' => 'krs_schedule_open',
                'title' => __('academic_cycle.deadlines.krs_schedule_open'),
                'date' => $dates['stages'][self::STAGE_KRS]['start'],
                'stage_key' => self::STAGE_KRS,
                'checkpoint_keys' => ['krs_schedule_complete', 'krs_opened'],
                'is_pddikti' => false,
            ],
            [
                'id' => 'krs_fill_and_approval',
                'title' => __('academic_cycle.deadlines.krs_fill_and_approval'),
                'date' => $dates['stages'][self::STAGE_KRS]['end'],
                'stage_key' => self::STAGE_KRS,
                'checkpoint_keys' => ['students_have_advisor', 'students_filled_krs', 'krs_approved_by_advisor'],
                'is_pddikti' => false,
            ],
            [
                'id' => 'lecture_readiness',
                'title' => __('academic_cycle.deadlines.lecture_readiness'),
                'date' => $dates['stages'][self::STAGE_LECTURE]['start'],
                'stage_key' => self::STAGE_LECTURE,
                'checkpoint_keys' => ['lecture_schedule_complete', 'classes_have_lecturer'],
                'is_pddikti' => false,
            ],
            [
                'id' => 'pddikti_prev_close',
                'title' => __('academic_cycle.deadlines.pddikti_prev_close', ['period' => (string) ($pddikti['prev_period_name'] ?? '-')]),
                'date' => filled($pddikti['close_date'] ?? null)
                    ? Carbon::parse((string) $pddikti['close_date'])
                    : $dates['stages'][self::STAGE_LECTURE]['start']->copy()->addDays(35),
                'stage_key' => 'pddikti',
                'checkpoint_keys' => [],
                'is_pddikti' => true,
            ],
            [
                'id' => 'uts_readiness',
                'title' => __('academic_cycle.deadlines.uts_readiness'),
                'date' => $period->midterm_start_date?->copy()
                    ?? $dates['stages'][self::STAGE_LECTURE]['start']->copy()->addDays(56),
                'stage_key' => self::STAGE_LECTURE,
                'checkpoint_keys' => ['exam_card_permission_dated', 'card_open_before_first_exam', 'classes_have_uts_uas'],
                'is_pddikti' => false,
            ],
            [
                'id' => 'uas_and_sessions',
                'title' => __('academic_cycle.deadlines.uas_and_sessions'),
                'date' => $period->final_exam_start_date?->copy()
                    ?? $dates['stages'][self::STAGE_LECTURE]['end']->copy()->subDays(14),
                'stage_key' => self::STAGE_LECTURE,
                'checkpoint_keys' => ['sessions_completed', 'attendance_recorded'],
                'is_pddikti' => false,
            ],
            [
                'id' => 'grading_lock',
                'title' => __('academic_cycle.deadlines.grading_lock'),
                'date' => $dates['stages'][self::STAGE_GRADING]['end'],
                'stage_key' => self::STAGE_GRADING,
                'checkpoint_keys' => ['grading_opened', 'student_grades_filled', 'class_grades_locked'],
                'is_pddikti' => false,
            ],
        ];

        $pddiktiByProdiMap = [];
        foreach ((array) ($pddikti['by_prodi'] ?? []) as $row) {
            $pddiktiByProdiMap[(int) ($row['study_program_id'] ?? 0)] = $row;
        }

        $deadlines = [];
        foreach ($specs as $spec) {
            /** @var Carbon $date */
            $date = $spec['date'];
            $daysDiff = (int) $today->diffInDays($date, false);
            $affected = [];

            if ($spec['is_pddikti']) {
                foreach ($programs as $program) {
                    $pid = (int) $program->getKey();
                    $row = $pddiktiByProdiMap[$pid] ?? null;
                    if ($row !== null && ! ($row['is_complete'] ?? true)) {
                        $affected[] = [
                            'study_program_id' => $pid,
                            'program_name' => $program->formatted_name,
                            'faculty_name' => (string) ($program->faculty?->name ?? '-'),
                            'detail' => sprintf(
                                '%d / %d AKM (%.1f%%)',
                                (int) ($row['reported_count'] ?? 0),
                                (int) ($row['total_akm_count'] ?? 0),
                                (float) ($row['percentage'] ?? 0),
                            ),
                        ];
                    }
                }
            } else {
                foreach ($programs as $program) {
                    $pid = (int) $program->getKey();
                    $res = $prodiResults[$pid] ?? null;
                    if ($res === null) {
                        continue;
                    }

                    $missingLabels = [];
                    $stageDefs = collect(self::checkpointDefinitions()[$spec['stage_key']] ?? [])->keyBy('key');
                    foreach ($spec['checkpoint_keys'] as $ck) {
                        $cp = $res['checkpoints'][$spec['stage_key']][$ck] ?? null;
                        $state = (string) ($cp['state'] ?? 'na');
                        if (in_array($state, ['fail', 'warn'], true)) {
                            $label = (string) ($stageDefs->get($ck)['label'] ?? $ck);
                            $val = (string) ($cp['display'] ?? '-');
                            $missingLabels[] = sprintf('%s (%s)', $label, $val);
                        }
                    }

                    if ($missingLabels !== []) {
                        $affected[] = [
                            'study_program_id' => $pid,
                            'program_name' => $program->formatted_name,
                            'faculty_name' => (string) ($program->faculty?->name ?? '-'),
                            'detail' => implode('; ', $missingLabels),
                        ];
                    }
                }
            }

            $behindCount = count($affected);
            $status = match (true) {
                $behindCount === 0 => 'met',
                $daysDiff < 0 => 'overdue',
                default => 'upcoming',
            };

            $dateLabel = $date->locale(app()->getLocale())->translatedFormat('j M Y');
            $daysLabel = match (true) {
                $daysDiff < 0 => __('academic_cycle.deadlines.overdue_days', ['days' => abs($daysDiff)]),
                $daysDiff === 0 => __('academic_cycle.deadlines.due_today'),
                default => __('academic_cycle.deadlines.remaining_days', ['days' => $daysDiff]),
            };

            $affectedNames = array_map(static fn (array $a): string => $a['program_name'], $affected);
            $reminderLines = [
                __('academic_cycle.reminders.wa_greeting'),
                '',
                __('academic_cycle.reminders.wa_intro', [
                    'title' => $spec['title'],
                    'period' => (string) $period->name,
                    'date' => $dateLabel,
                ]),
                '',
                __('academic_cycle.reminders.wa_list_heading', ['behind' => $behindCount, 'total' => $totalProdi]),
            ];
            foreach ($affected as $item) {
                $reminderLines[] = sprintf('- %s: %s', $item['program_name'], $item['detail']);
            }
            $reminderLines[] = '';
            $reminderLines[] = __('academic_cycle.reminders.wa_closing');

            $deadlines[] = [
                'id' => $spec['id'],
                'title' => $spec['title'],
                'date' => $date->toDateString(),
                'date_label' => $dateLabel,
                'days_diff' => $daysDiff,
                'days_label' => $daysLabel,
                'status' => $status,
                'is_pddikti' => $spec['is_pddikti'],
                'total_prodi' => $totalProdi,
                'behind_count' => $behindCount,
                'subtitle' => __('academic_cycle.deadlines.card_subtitle', [
                    'date' => $dateLabel,
                    'behind' => $behindCount,
                    'total' => $totalProdi,
                ]),
                'affected_programs' => $affected,
                'affected_summary' => $affectedNames !== []
                    ? implode(', ', array_slice($affectedNames, 0, 5)).(count($affectedNames) > 5 ? sprintf(' (+%d)', count($affectedNames) - 5) : '')
                    : '-',
                'whatsapp_reminder' => implode("\n", $reminderLines),
            ];
        }

        usort($deadlines, static fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        return $deadlines;
    }

    /**
     * Build the Agenda horizontal semester timeline view model (0%..100% coordinates, monthly ticks, dots).
     *
     * @param  list<array<string, mixed>>  $deadlines
     * @return array<string, mixed>
     */
    public function buildTimelineViewModel(
        string $periodName,
        Carbon $start,
        Carbon $end,
        Carbon $today,
        array $deadlines,
    ): array {
        $spanDays = max(1, (int) $start->diffInDays($end));
        $positionFor = static function (Carbon $date) use ($start, $spanDays): float {
            $offset = (int) $start->diffInDays($date, false);
            $pct = ($offset / $spanDays) * 100.0;

            return round(max(2.0, min(98.0, $pct)), 1);
        };

        $todayPct = $positionFor($today);

        // Monthly ticks
        $ticks = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lte($end)) {
            if ($cursor->gte($start->copy()->subDays(5))) {
                $ticks[] = [
                    'label' => $cursor->locale(app()->getLocale())->translatedFormat('M Y'),
                    'short_label' => $cursor->locale(app()->getLocale())->translatedFormat('M'),
                    'pct' => $positionFor($cursor),
                ];
            }
            $cursor->addMonth();
        }

        $milestones = [];
        foreach ($deadlines as $d) {
            $mDate = Carbon::parse((string) $d['date']);
            $milestones[] = [
                'id' => $d['id'],
                'title' => $d['title'],
                'date_label' => $d['date_label'],
                'status' => $d['status'],
                'is_pddikti' => (bool) $d['is_pddikti'],
                'pct' => $positionFor($mDate),
                'behind_count' => (int) $d['behind_count'],
                'total_prodi' => (int) $d['total_prodi'],
                'dot_color' => $d['is_pddikti']
                    ? '#DC2626'
                    : match ($d['status']) {
                        'met' => '#16A34A',
                        'overdue' => '#DC2626',
                        default => '#94A3B8',
                    },
            ];
        }

        return [
            'heading' => __('academic_cycle.timeline.heading', ['period' => $periodName]),
            'start_label' => $start->locale(app()->getLocale())->translatedFormat('j M Y'),
            'end_label' => $end->locale(app()->getLocale())->translatedFormat('j M Y'),
            'today_label' => __('academic_cycle.timeline.today_label', [
                'date' => $today->locale(app()->getLocale())->translatedFormat('j M Y'),
            ]),
            'today_pill' => __('academic_cycle.timeline.today_pill'),
            'today_pct' => $todayPct,
            'ticks' => $ticks,
            'milestones' => $milestones,
        ];
    }

    /**
     * Build the Ringkasan Agenda executive summary and exact SEVIMA plain-text copy payload.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $prodiResults
     * @param  list<array<string, mixed>>  $stageSummaries
     * @param  list<array<string, mixed>>  $deadlines
     * @return array{
     *     subtitle: string,
     *     kondisi_umum: string,
     *     perlu_perhatian_heading: string,
     *     perlu_perhatian: list<string>,
     *     saran_utama: list<string>,
     *     copy_text: string
     * }
     */
    public function buildExecutiveSummaryPayload(
        string $periodName,
        string $unitLabel,
        Collection $programs,
        array $prodiResults,
        array $stageSummaries,
        array $deadlines,
    ): array {
        $totalProdi = $programs->count();
        $overdueList = array_values(array_filter($deadlines, static fn (array $d): bool => $d['status'] === 'overdue'));
        $upcomingList = array_values(array_filter($deadlines, static fn (array $d): bool => $d['status'] === 'upcoming' && $d['days_diff'] <= 14 && $d['behind_count'] > 0));

        $activeStage = __('academic_cycle.stages.perkuliahan');
        foreach ($stageSummaries as $st) {
            if (($st['stage_state'] ?? '') === __('academic_cycle.stage_states.running')) {
                $activeStage = (string) $st['label'];
                break;
            }
        }

        $attentionItems = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $res = $prodiResults[$pid] ?? null;
            if ($res === null) {
                continue;
            }

            $weakStages = [];
            $map = [
                __('academic_cycle.stages.kurikulum') => [$res['curriculum_status'], $res['curriculum_score']],
                __('academic_cycle.stages.persiapan_krs') => [$res['krs_status'], $res['krs_score']],
                __('academic_cycle.stages.perkuliahan') => [$res['lecture_status'], $res['lecture_score']],
                __('academic_cycle.stages.penilaian') => [$res['grading_status'], $res['grading_score']],
            ];

            foreach ($map as $label => [$st, $sc]) {
                if (in_array($st, [
                    AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION,
                    AcademicCycleProdiResult::STATUS_NOT_ACHIEVED,
                    AcademicCycleProdiResult::STATUS_BLOCKED,
                ], true)) {
                    $weakStages[] = sprintf('%s (%s, skor %d)', $label, $st, $sc);
                }
            }

            if ($weakStages !== []) {
                $attentionItems[] = sprintf('%s — %s', $program->formatted_name, implode('; ', $weakStages));
            }
        }

        $attentionCount = count($attentionItems);
        $kondisiUmum = __('academic_cycle.summary_modal.kondisi_umum_template', [
            'period' => $periodName,
            'unit' => $unitLabel,
            'stage' => $activeStage,
            'total' => $totalProdi,
            'attention' => $attentionCount,
            'overdue' => count($overdueList),
        ]);

        $recommendations = [];
        if ($overdueList !== []) {
            $firstOverdue = $overdueList[0];
            $recommendations[] = __('academic_cycle.summary_modal.rec_overdue', [
                'title' => $firstOverdue['title'],
                'behind' => $firstOverdue['behind_count'],
            ]);
        }
        if ($upcomingList !== []) {
            $firstUp = $upcomingList[0];
            $recommendations[] = __('academic_cycle.summary_modal.rec_upcoming', [
                'title' => $firstUp['title'],
                'date' => $firstUp['date_label'],
            ]);
        }
        if ($attentionCount > 0) {
            $recommendations[] = __('academic_cycle.summary_modal.rec_coordinate_kaprodi', [
                'count' => $attentionCount,
            ]);
        }
        if ($recommendations === []) {
            $recommendations[] = __('academic_cycle.summary_modal.rec_all_good');
        }

        $subtitle = __('academic_cycle.summary_modal.subtitle', [
            'period' => $periodName,
            'unit' => $unitLabel,
        ]);

        $perluPerhatianHeading = __('academic_cycle.summary_modal.perlu_perhatian_heading', [
            'count' => $attentionCount,
            'total' => $totalProdi,
        ]);

        // Exact SEVIMA plain-text clipboard format
        $lines = [
            __('academic_cycle.summary_modal.heading'),
            $subtitle,
            '',
            __('academic_cycle.summary_modal.kondisi_umum_heading'),
            $kondisiUmum,
            '',
            $perluPerhatianHeading,
        ];

        if ($attentionItems !== []) {
            foreach ($attentionItems as $item) {
                $lines[] = '- '.$item;
            }
        } else {
            $lines[] = '- '.__('academic_cycle.summary_modal.no_attention_prodi');
        }

        $lines[] = '';
        $lines[] = __('academic_cycle.summary_modal.saran_utama_heading');
        foreach ($recommendations as $rec) {
            $lines[] = '- '.$rec;
        }

        return [
            'subtitle' => $subtitle,
            'kondisi_umum' => $kondisiUmum,
            'perlu_perhatian_heading' => $perluPerhatianHeading,
            'perlu_perhatian' => $attentionItems,
            'saran_utama' => $recommendations,
            'copy_text' => implode("\n", $lines),
        ];
    }

    /**
     * Build the 5 stepper cards (Agenda + 4 stages) for the main page navigation strip.
     *
     * @param  list<array<string, mixed>>  $stageSummaries
     * @return list<array<string, mixed>>
     */
    public function buildStepperCards(array $stageSummaries, int $overdueCount, int $upcomingCount): array
    {
        $cards = [
            [
                'tab' => 'agenda',
                'step' => null,
                'title' => __('academic_cycle.tabs.agenda'),
                'subtitle' => $overdueCount > 0
                    ? __('academic_cycle.stepper.agenda_overdue', ['count' => $overdueCount])
                    : __('academic_cycle.stepper.agenda_ok', ['upcoming' => $upcomingCount]),
                'badge_text' => $overdueCount > 0 ? (string) $overdueCount : __('academic_cycle.stepper.ok'),
                'badge_color' => $overdueCount > 0 ? 'danger' : 'success',
                'icon' => 'heroicon-o-calendar-days',
            ],
        ];

        $icons = [
            self::STAGE_CURRICULUM => 'heroicon-o-book-open',
            self::STAGE_KRS => 'heroicon-o-clipboard-document-check',
            self::STAGE_LECTURE => 'heroicon-o-academic-cap',
            self::STAGE_GRADING => 'heroicon-o-document-check',
        ];

        foreach ($stageSummaries as $stage) {
            $avg = (int) ($stage['avg_score'] ?? 0);
            $color = $avg >= 80 ? 'success' : ($avg >= 55 ? 'warning' : 'danger');
            $cards[] = [
                'tab' => (string) $stage['key'],
                'step' => (int) $stage['no'],
                'title' => sprintf('%d %s', (int) $stage['no'], (string) $stage['label']),
                'subtitle' => sprintf('%s – %s', (string) $stage['start_label'], (string) $stage['end_label']),
                'badge_text' => sprintf('%d / 100', $avg),
                'badge_color' => $color,
                'icon' => $icons[(string) $stage['key']] ?? 'heroicon-o-check-circle',
                'passed' => (int) $stage['passed'],
                'total_prodi' => (int) $stage['total_prodi'],
                'stage_state' => (string) $stage['stage_state'],
            ];
        }

        return $cards;
    }

    /**
     * Build clean per-prodi checkpoint tables for Tabs 1..4 and Appendices A1..A4.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @return array<string, array{columns: list<array<string, mixed>>, rows: list<array<string, mixed>>}>
     */
    public function buildStageTables(Collection $programs, array $resultsByProdi): array
    {
        $stageFields = [
            self::STAGE_CURRICULUM => ['status' => 'curriculum_status', 'score' => 'curriculum_score'],
            self::STAGE_KRS => ['status' => 'krs_status', 'score' => 'krs_score'],
            self::STAGE_LECTURE => ['status' => 'lecture_status', 'score' => 'lecture_score'],
            self::STAGE_GRADING => ['status' => 'grading_status', 'score' => 'grading_score'],
        ];

        $tables = [];
        foreach (self::checkpointDefinitions() as $stageKey => $defs) {
            $columns = array_map(static fn (array $d): array => [
                'key' => $d['key'],
                'label' => $d['label'].($d['mandatory'] ? '*' : ''),
                'target' => $d['target'],
                'mandatory' => $d['mandatory'],
            ], $defs);

            $rows = [];
            foreach ($programs as $program) {
                $pid = (int) $program->getKey();
                $res = $resultsByProdi[$pid] ?? null;
                $status = (string) ($res[$stageFields[$stageKey]['status']] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
                $score = (int) ($res[$stageFields[$stageKey]['score']] ?? 0);
                $cpMap = (array) ($res['checkpoints'][$stageKey] ?? []);

                $cells = [];
                foreach ($defs as $d) {
                    $item = (array) ($cpMap[$d['key']] ?? ['display' => '-', 'state' => 'na']);
                    $state = (string) ($item['state'] ?? 'na');
                    $cells[] = [
                        'key' => $d['key'],
                        'display' => (string) ($item['display'] ?? '-'),
                        'state' => $state,
                        'badge_color' => match ($state) {
                            'pass' => 'success',
                            'warn' => 'warning',
                            'fail' => 'danger',
                            default => 'gray',
                        },
                        'print_bg' => match ($state) {
                            'pass' => '#DCFCE7',
                            'warn' => '#FEF3C7',
                            'fail' => '#FEE2E2',
                            default => '#F4F4F5',
                        },
                        'print_fg' => match ($state) {
                            'pass' => '#166534',
                            'warn' => '#92400E',
                            'fail' => '#991B1B',
                            default => '#52525B',
                        },
                    ];
                }

                $statusStyle = $this->resolveStatusVisuals($status);

                $rows[] = [
                    'study_program_id' => $pid,
                    'faculty_id' => (int) $program->faculty_id,
                    'faculty_name' => (string) ($program->faculty?->name ?? '-'),
                    'program_name' => $program->formatted_name,
                    'status' => $status,
                    'status_color' => $statusStyle['filament'],
                    'status_bg' => $statusStyle['bg'],
                    'status_fg' => $statusStyle['fg'],
                    'score' => $score,
                    'cells' => $cells,
                ];
            }

            $tables[$stageKey] = [
                'columns' => $columns,
                'rows' => $rows,
            ];
        }

        return $tables;
    }

    /**
     * Build Section 4 faculty-grouped status matrix across all 4 stages.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<string, array{columns: list<array<string, mixed>>, rows: list<array<string, mixed>>}>  $stageTables
     * @return list<array{faculty_name: string, programs: list<array<string, mixed>>}>
     */
    public function buildFacultyGroupedProdiMatrix(Collection $programs, array $stageTables): array
    {
        $byStageProdi = [];
        foreach ($stageTables as $stageKey => $tbl) {
            foreach ($tbl['rows'] as $row) {
                $byStageProdi[$stageKey][(int) $row['study_program_id']] = $row;
            }
        }

        $grouped = [];
        foreach ($programs as $program) {
            $fid = (int) ($program->faculty_id ?? 0);
            $fname = (string) ($program->faculty?->name ?? __('academic_cycle.report.no_faculty'));
            $pid = (int) $program->getKey();

            if (! isset($grouped[$fid])) {
                $grouped[$fid] = [
                    'faculty_name' => $fname,
                    'programs' => [],
                ];
            }

            $stageCols = [];
            foreach ([self::STAGE_CURRICULUM, self::STAGE_KRS, self::STAGE_LECTURE, self::STAGE_GRADING] as $sk) {
                $r = $byStageProdi[$sk][$pid] ?? null;
                $status = (string) ($r['status'] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
                $style = $this->resolveStatusVisuals($status);
                $stageCols[$sk] = [
                    'status' => $status,
                    'score' => (int) ($r['score'] ?? 0),
                    'bg' => $style['bg'],
                    'fg' => $style['fg'],
                ];
            }

            $grouped[$fid]['programs'][] = [
                'program_name' => $program->formatted_name,
                'stages' => $stageCols,
            ];
        }

        return array_values($grouped);
    }

    /**
     * Map a canonical stage status string to Filament semantic colors and print hex tokens.
     *
     * @return array{filament: string, bg: string, fg: string}
     */
    public function resolveStatusVisuals(string $status): array
    {
        return match ($status) {
            AcademicCycleProdiResult::STATUS_PASSED => ['filament' => 'success', 'bg' => '#DCFCE7', 'fg' => '#166534'],
            AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION => ['filament' => 'warning', 'bg' => '#FEF3C7', 'fg' => '#92400E'],
            AcademicCycleProdiResult::STATUS_NOT_ACHIEVED => ['filament' => 'danger', 'bg' => '#FEE2E2', 'fg' => '#991B1B'],
            AcademicCycleProdiResult::STATUS_BLOCKED => ['filament' => 'danger', 'bg' => '#F3E8FF', 'fg' => '#6B21A8'],
            AcademicCycleProdiResult::STATUS_NOT_YET_DUE => ['filament' => 'info', 'bg' => '#E0F2FE', 'fg' => '#075985'],
            default => ['filament' => 'gray', 'bg' => '#F4F4F5', 'fg' => '#52525B'],
        };
    }

    /**
     * Check whether a Carbon date falls within an optional [start, end] date window.
     */
    public function isDateWithinRange(?Carbon $date, ?Carbon $start, ?Carbon $end): bool
    {
        if (! $date instanceof Carbon) {
            return false;
        }

        if ($start === null && $end === null) {
            return true;
        }

        if ($start !== null && $date->lt($start)) {
            return false;
        }

        if ($end !== null && $date->gt($end)) {
            return false;
        }

        return true;
    }

    /**
     * Derive a readable fallback name for the previous academic period when no earlier period row exists.
     */
    public function guessPreviousPeriodName(AcademicPeriod $period): string
    {
        $yearPrefix = substr((string) $period->code, 0, 4);
        $semDigit = substr((string) $period->code, -1);

        if (! ctype_digit($yearPrefix)) {
            return '-';
        }

        $year = (int) $yearPrefix;

        return match ($semDigit) {
            '1' => sprintf('%d Genap', $year - 1),
            '2' => sprintf('%d Ganjil', $year),
            default => sprintf('%d Genap', $year),
        };
    }
}
