<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\Monitoring\AcademicCycleMonitoringPage;
use App\Filament\Academic\Pages\MonitoringPerkuliahanPage;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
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
                ['key' => 'validated_curriculum', 'label' => __('academic_cycle.checkpoints.a1.validated_curriculum'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'obe_design_score', 'label' => __('academic_cycle.checkpoints.a1.obe_design_score'), 'mandatory' => false, 'target' => '≥ 70%', 'type' => 'pct'],
                ['key' => 'obe_assessment_score', 'label' => __('academic_cycle.checkpoints.a1.obe_assessment_score'), 'mandatory' => false, 'target' => '≥ 70%', 'type' => 'pct'],
                ['key' => 'obe_stage', 'label' => __('academic_cycle.checkpoints.a1.obe_stage'), 'mandatory' => false, 'target' => 'Implementasi', 'type' => 'text'],
            ],
            self::STAGE_KRS => [
                ['key' => 'krs_schedule_complete', 'label' => __('academic_cycle.checkpoints.a2.krs_schedule_complete'), 'mandatory' => true, 'target' => 'terisi', 'type' => 'bool'],
                ['key' => 'krs_opened', 'label' => __('academic_cycle.checkpoints.a2.krs_opened'), 'mandatory' => true, 'target' => 'dibuka', 'type' => 'bool'],
                ['key' => 'classes_vs_prev_period', 'label' => __('academic_cycle.checkpoints.a2.classes_vs_prev_period'), 'mandatory' => true, 'target' => '≥ 80%', 'type' => 'pct'],
                ['key' => 'students_match_krs_rules', 'label' => __('academic_cycle.checkpoints.a2.students_match_krs_rules'), 'mandatory' => false, 'target' => '≥ 60%', 'type' => 'pct'],
                ['key' => 'students_have_advisor', 'label' => __('academic_cycle.checkpoints.a2.students_have_advisor'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'akm_generated', 'label' => __('academic_cycle.checkpoints.a2.akm_generated'), 'mandatory' => false, 'target' => '≥ 90%', 'type' => 'pct'],
                ['key' => 'bills_ready', 'label' => __('academic_cycle.checkpoints.a2.bills_ready'), 'mandatory' => false, 'target' => 'siap', 'type' => 'bool'],
                ['key' => 'students_filled_krs', 'label' => __('academic_cycle.checkpoints.a2.students_filled_krs'), 'mandatory' => true, 'target' => '≥ 95%', 'type' => 'pct'],
                ['key' => 'krs_approved_by_advisor', 'label' => __('academic_cycle.checkpoints.a2.krs_approved_by_advisor'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'krs_validation_dated', 'label' => __('academic_cycle.checkpoints.a2.krs_validation_dated'), 'mandatory' => true, 'target' => 'bertanggal', 'type' => 'bool'],
            ],
            self::STAGE_LECTURE => [
                ['key' => 'lecture_schedule_complete', 'label' => __('academic_cycle.checkpoints.a3.lecture_schedule_complete'), 'mandatory' => true, 'target' => 'terisi', 'type' => 'pct'],
                ['key' => 'classes_have_lecturer', 'label' => __('academic_cycle.checkpoints.a3.classes_have_lecturer'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'sessions_completed', 'label' => __('academic_cycle.checkpoints.a3.sessions_completed'), 'mandatory' => true, 'target' => '≥ 80%', 'type' => 'pct'],
                ['key' => 'attendance_recorded', 'label' => __('academic_cycle.checkpoints.a3.attendance_recorded'), 'mandatory' => true, 'target' => '≥ 90%', 'type' => 'pct'],
                ['key' => 'attendance_on_time', 'label' => __('academic_cycle.checkpoints.a3.attendance_on_time'), 'mandatory' => false, 'target' => '≥ 80%', 'type' => 'pct'],
                ['key' => 'edlink_sync', 'label' => __('academic_cycle.checkpoints.a3.edlink_sync'), 'mandatory' => false, 'target' => '≥ 90%', 'type' => 'pct'],
                ['key' => 'exam_card_permission_dated', 'label' => __('academic_cycle.checkpoints.a3.exam_card_permission_dated'), 'mandatory' => true, 'target' => 'bertanggal', 'type' => 'bool'],
                ['key' => 'classes_have_uts_uas', 'label' => __('academic_cycle.checkpoints.a3.classes_have_uts_uas'), 'mandatory' => true, 'target' => '0', 'type' => 'zero'],
                ['key' => 'card_open_before_first_exam', 'label' => __('academic_cycle.checkpoints.a3.card_open_before_first_exam'), 'mandatory' => true, 'target' => 'sebelum ujian', 'type' => 'bool'],
                ['key' => 'exam_matches_period_calendar', 'label' => __('academic_cycle.checkpoints.a3.exam_matches_period_calendar'), 'mandatory' => false, 'target' => '0', 'type' => 'zero'],
            ],
            self::STAGE_GRADING => [
                ['key' => 'grading_schedule_complete', 'label' => __('academic_cycle.checkpoints.a4.grading_schedule_complete'), 'mandatory' => true, 'target' => 'terisi', 'type' => 'bool'],
                ['key' => 'krs_graded', 'label' => __('academic_cycle.checkpoints.a4.krs_graded'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'classes_locked', 'label' => __('academic_cycle.checkpoints.a4.classes_locked'), 'mandatory' => true, 'target' => '100%', 'type' => 'pct'],
                ['key' => 'grades_filled_on_time', 'label' => __('academic_cycle.checkpoints.a4.grades_filled_on_time'), 'mandatory' => false, 'target' => '≥ 80%', 'type' => 'pct'],
                ['key' => 'grades_edited_after_lock', 'label' => __('academic_cycle.checkpoints.a4.grades_edited_after_lock'), 'mandatory' => false, 'target' => '≤ 20%', 'type' => 'max_pct'],
                ['key' => 'unapproved_krs_with_grade', 'label' => __('academic_cycle.checkpoints.a4.unapproved_krs_with_grade'), 'mandatory' => true, 'target' => '0', 'type' => 'zero'],
                ['key' => 'locked_class_krs_without_grade', 'label' => __('academic_cycle.checkpoints.a4.locked_class_krs_without_grade'), 'mandatory' => true, 'target' => '0', 'type' => 'zero'],
                ['key' => 'krs_lock_status_mismatch', 'label' => __('academic_cycle.checkpoints.a4.krs_lock_status_mismatch'), 'mandatory' => true, 'target' => '0', 'type' => 'zero'],
                ['key' => 'grade_distribution', 'label' => __('academic_cycle.checkpoints.a4.grade_distribution'), 'mandatory' => false, 'target' => 'wajar', 'type' => 'text'],
                ['key' => 'cpl_achievement', 'label' => __('academic_cycle.checkpoints.a4.cpl_achievement'), 'mandatory' => false, 'target' => '≥ 80% CPL tercapai', 'type' => 'pct'],
                ['key' => 'khs_opened', 'label' => __('academic_cycle.checkpoints.a4.khs_opened'), 'mandatory' => true, 'target' => 'dibuka', 'type' => 'bool'],
                ['key' => 'inactive_leave_students_with_credits', 'label' => __('academic_cycle.checkpoints.a4.inactive_leave_students_with_credits'), 'mandatory' => true, 'target' => '0', 'type' => 'zero'],
                ['key' => 'grading_questionnaire_khs_dated', 'label' => __('academic_cycle.checkpoints.a4.grading_questionnaire_khs_dated'), 'mandatory' => true, 'target' => 'bertanggal', 'type' => 'bool'],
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
            $hasKrsPermDated = $setting?->krs_start_date !== null && $setting?->krs_end_date !== null;
            $hasValidationPermDated = $setting?->krs_validation_start_date !== null && $setting?->krs_validation_end_date !== null;
            $hasValidationDated = $hasKrsPermDated && $hasValidationPermDated;
            $missingKrsDates = [];
            if (! $hasKrsPermDated) {
                $missingKrsDates[] = 'KRS';
            }
            if (! $hasValidationPermDated) {
                $missingKrsDates[] = 'Validasi KRS';
            }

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
                'missing_krs_dates' => $missingKrsDates,
                'bills_ready_bool' => $studentCount === 0 ? true : ($withBills >= (int) ceil($studentCount * 0.8)),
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

            $yearsList = $prodiCurricula
                ->pluck('curriculum_year')
                ->filter(static fn (mixed $y): bool => filled($y))
                ->map(static fn (mixed $y): string => (string) $y)
                ->unique()
                ->sort()
                ->values()
                ->all();

            $validatedCurriculaCount = 0;
            foreach ($prodiCurricula as $pc) {
                $pcCourses = $coursesByCurriculum->get($pc->getKey(), collect());
                $pcCourseCount = $pcCourses->count();
                $pcCredits = 0.0;
                foreach ($pcCourses as $pcc) {
                    $cVal = (float) ($pcc->course?->credits ?? 0);
                    $pcCredits += $cVal > 0 ? $cVal : (float) ($pcc->course?->total_credits ?? 0);
                }
                if ($pcCourseCount >= 4 || $pcCredits >= ($minCredits * 0.5)) {
                    $validatedCurriculaCount++;
                }
            }
            $validatedPct = $prodiCurricula->isNotEmpty()
                ? round(($validatedCurriculaCount / $prodiCurricula->count()) * 100.0, 1)
                : ($isValidated ? 100.0 : 0.0);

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
                'curriculum_years' => implode(', ', $yearsList),
                'course_count' => $courseCount,
                'active_curriculum' => $hasActiveCurriculum,
                'validated_curriculum' => $isValidated,
                'validated_curriculum_pct' => $validatedPct,
                'obe_design_score' => $obeDesignScore,
                'obe_assessment_score' => $obeAssessmentScore,
                'obe_stage' => $obeStage,
                'has_cpl' => $prodiCplCount > 0,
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

        $enrollmentsByClass = $classIds !== []
            ? LectureClassEnrollment::query()
                ->whereIn('lecture_class_id', $classIds)
                ->get([
                    'id',
                    'lecture_class_id',
                    'krs_status',
                    'final_score',
                    'grade_letter',
                    'is_passed',
                    'is_krs_edited',
                    'is_grade_locked_override',
                    'updated_at',
                ])
                ->groupBy('lecture_class_id')
            : collect();

        $inactiveLeaveWithCreditsByProdi = [];
        $akmNonActiveRows = StudentSemesterStatus::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->whereIn('status', [StudentSemesterStatus::STATUS_INACTIVE, StudentSemesterStatus::STATUS_LEAVE])
            ->where('semester_credits', '>', 0)
            ->with('student:id,study_program_id')
            ->get(['id', 'student_id', 'status', 'semester_credits']);

        foreach ($akmNonActiveRows as $akmRow) {
            $spId = (int) ($akmRow->student?->study_program_id ?? 0);
            if ($spId > 0) {
                $inactiveLeaveWithCreditsByProdi[$spId] = ($inactiveLeaveWithCreditsByProdi[$spId] ?? 0) + 1;
            }
        }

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
            $classesWithoutExam = 0;
            $totalExams = 0;
            $examsInCalendar = 0;
            $examsOutsideCalendar = 0;
            $withComposition = 0;
            $lockedCount = 0;
            $publishedCount = 0;
            $totalEnrollments = 0;
            $gradedEnrollments = 0;
            $onTimeGraded = 0;
            $editedAfterLock = 0;
            $unapprovedWithGrade = 0;
            $lockedWithoutGrade = 0;
            $lockMismatchCount = 0;
            $passedGraded = 0;
            $gradeLetterCounts = [];

            $gradingDeadline = $setting?->grading_end_date?->copy()->endOfDay()
                ?? $period->grading_end_at?->copy();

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
                        } else {
                            $examsOutsideCalendar++;
                        }
                    } elseif ($examType === LectureClassExam::TYPE_UAS) {
                        $hasUas = true;
                        $totalExams++;
                        if ($this->isDateWithinRange($exam->exam_date, $period->final_exam_start_date, $period->final_exam_end_date)) {
                            $examsInCalendar++;
                        } else {
                            $examsOutsideCalendar++;
                        }
                    }
                }
                if ($hasUts && $hasUas) {
                    $withUtsUas++;
                } else {
                    $classesWithoutExam++;
                }

                $classEnrollments = $enrollmentsByClass->get($cid, collect());
                foreach ($classEnrollments as $enr) {
                    $totalEnrollments++;
                    $isGraded = $enr->final_score !== null || filled($enr->grade_letter);
                    if ($isGraded) {
                        $gradedEnrollments++;
                        if ($gradingDeadline === null || ($enr->updated_at !== null && $enr->updated_at->lte($gradingDeadline))) {
                            $onTimeGraded++;
                        }
                        if ($enr->is_passed === true || ($enr->final_score !== null && (float) $enr->final_score >= 60.0)) {
                            $passedGraded++;
                        }
                        if (filled($enr->grade_letter)) {
                            $gl = strtoupper(trim((string) $enr->grade_letter));
                            $gradeLetterCounts[$gl] = ($gradeLetterCounts[$gl] ?? 0) + 1;
                        }
                        if (strtolower((string) $enr->krs_status) !== LectureClassEnrollment::KRS_STATUS_APPROVED) {
                            $unapprovedWithGrade++;
                        }
                    } elseif ($class->is_grade_locked) {
                        $lockedWithoutGrade++;
                    }

                    if ((bool) $enr->is_krs_edited) {
                        $editedAfterLock++;
                    }

                    if (
                        $enr->is_grade_locked_override !== null
                        && (bool) $enr->is_grade_locked_override !== (bool) $class->is_grade_locked
                    ) {
                        $lockMismatchCount++;
                    }
                }
            }

            $examCardDated = ($setting?->midterm_card_start_date !== null && $setting?->midterm_card_end_date !== null)
                || ($setting?->final_exam_card_start_date !== null && $setting?->final_exam_card_end_date !== null);

            $cardOpenBeforeExam = (bool) ($setting?->is_midterm_card_print_open ?? false)
                || (bool) ($setting?->is_final_exam_card_print_open ?? false)
                || ($setting?->midterm_card_start_date !== null && $period->midterm_start_date !== null && $setting->midterm_card_start_date->lte($period->midterm_start_date));

            $hasGradingDates = ($setting?->grading_start_date !== null && $setting?->grading_end_date !== null)
                || $period->grading_end_at !== null;
            $hasKhsDates = $setting?->khs_start_date !== null && $setting?->khs_end_date !== null;
            $hasQuestionnaireDates = $setting?->questionnaire_start_date !== null && $setting?->questionnaire_end_date !== null;

            $missingGradingScheduleItems = [];
            if (! $hasGradingDates) {
                $missingGradingScheduleItems[] = 'Pengisian Nilai';
            }
            if (! $hasKhsDates) {
                $missingGradingScheduleItems[] = 'KHS';
            }

            $missingGradingPermDates = [];
            if ($setting?->grading_start_date === null || $setting?->grading_end_date === null) {
                $missingGradingPermDates[] = 'Input nilai';
            }
            if (! $hasQuestionnaireDates) {
                $missingGradingPermDates[] = 'Kuesioner';
            }
            if (! $hasKhsDates) {
                $missingGradingPermDates[] = 'KHS';
            }

            $gradingScheduleComplete = $hasGradingDates && $hasKhsDates;
            $gradingPermsDated = $missingGradingPermDates === [];
            $gradingOpened = (bool) ($setting?->is_grading_open ?? false);
            $khsOpened = (bool) ($setting?->is_khs_open ?? false);

            $gradeDist = null;
            if ($gradedEnrollments > 0 && $gradeLetterCounts !== []) {
                $maxBucket = max($gradeLetterCounts);
                $gradeDist = ($gradedEnrollments >= 5 && ($maxBucket / $gradedEnrollments) > 0.85)
                    ? 'abnormal'
                    : 'normal';
            }

            $hasCpl = (bool) ($context['curriculum'][$pid]['has_cpl'] ?? false);
            $cplAchievement = ($hasCpl && $gradedEnrollments > 0)
                ? round(($passedGraded / $gradedEnrollments) * 100.0, 1)
                : null;

            $classMetrics[$pid] = [
                'class_count' => $classCount,
                'lecture_schedule_complete' => $classCount > 0 ? round(($withSchedule / $classCount) * 100.0, 1) : null,
                'classes_have_lecturer' => $classCount > 0 ? round(($withLecturer / $classCount) * 100.0, 1) : null,
                'exam_card_permission_dated' => $examCardDated,
                'classes_without_exam_count' => $classesWithoutExam,
                'classes_have_uts_uas' => $classCount > 0 ? round(($withUtsUas / $classCount) * 100.0, 1) : null,
                'card_open_before_first_exam' => $cardOpenBeforeExam,
                'exams_outside_calendar_count' => $examsOutsideCalendar,
                'exam_matches_period_calendar' => $totalExams > 0 ? round(($examsInCalendar / $totalExams) * 100.0, 1) : null,
                'grading_schedule_complete' => $gradingScheduleComplete,
                'missing_grading_schedule_items' => $missingGradingScheduleItems,
                'grading_opened' => $gradingOpened,
                'krs_graded' => $totalEnrollments > 0 ? round(($gradedEnrollments / $totalEnrollments) * 100.0, 1) : null,
                'classes_locked' => $classCount > 0 ? round(($lockedCount / $classCount) * 100.0, 1) : null,
                'grades_filled_on_time' => $gradedEnrollments > 0 ? round(($onTimeGraded / $gradedEnrollments) * 100.0, 1) : null,
                'grades_edited_after_lock' => $totalEnrollments > 0 ? round(($editedAfterLock / $totalEnrollments) * 100.0, 1) : null,
                'unapproved_krs_with_grade' => $unapprovedWithGrade,
                'locked_class_krs_without_grade' => $lockedWithoutGrade,
                'krs_lock_status_mismatch' => $lockMismatchCount,
                'grade_distribution' => $gradeDist,
                'cpl_achievement' => $cplAchievement,
                'khs_opened' => $khsOpened,
                'inactive_leave_students_with_credits' => (int) ($inactiveLeaveWithCreditsByProdi[$pid] ?? 0),
                'grading_questionnaire_khs_dated' => $gradingPermsDated,
                'missing_grading_permission_dates' => $missingGradingPermDates,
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
            $validatedPct = (float) ($curr['validated_curriculum_pct'] ?? ((bool) ($curr['validated_curriculum'] ?? false) ? 100.0 : 0.0));
            $a1 = [
                'active_curriculum' => [
                    'raw' => (bool) ($curr['active_curriculum'] ?? false),
                    'display' => filled($curr['curriculum_years'] ?? null)
                        ? (string) $curr['curriculum_years']
                        : ((bool) ($curr['active_curriculum'] ?? false) ? __('academic_cycle.values.yes') : __('academic_cycle.values.no')),
                    'state' => (bool) ($curr['active_curriculum'] ?? false) ? 'pass' : 'fail',
                ],
                'validated_curriculum' => $this->evalPctCheckpoint($validatedPct, 100.0),
                'obe_design_score' => $this->evalPctCheckpoint(($curr['obe_design_score'] ?? 0) > 0 ? (float) $curr['obe_design_score'] : null, 70.0),
                'obe_assessment_score' => $this->evalPctCheckpoint(($curr['obe_assessment_score'] ?? 0) > 0 ? (float) $curr['obe_assessment_score'] : null, 70.0),
                'obe_stage' => [
                    'raw' => (string) ($curr['obe_stage'] ?? __('academic_cycle.obe_stages.not_started')),
                    'display' => (string) ($curr['obe_stage'] ?? __('academic_cycle.obe_stages.not_started')),
                    'state' => in_array((string) ($curr['obe_stage'] ?? ''), [__('academic_cycle.obe_stages.complete'), __('academic_cycle.obe_stages.implementation')], true)
                        ? 'pass'
                        : 'na',
                ],
            ];

            $a2 = [
                'krs_schedule_complete' => $this->evalLabeledBoolCheckpoint((bool) ($krs['krs_schedule_complete'] ?? false), __('academic_cycle.values.filled'), __('academic_cycle.values.incomplete')),
                'krs_opened' => $this->evalLabeledBoolCheckpoint((bool) ($krs['krs_opened'] ?? false), __('academic_cycle.values.opened'), __('academic_cycle.values.closed')),
                'classes_vs_prev_period' => $this->evalPctCheckpoint($krs['classes_vs_prev_period'] ?? null, 80.0),
                'students_match_krs_rules' => $this->evalPctCheckpoint($krs['students_match_krs_rules'] ?? null, 60.0),
                'students_have_advisor' => $this->evalPctCheckpoint($krs['students_have_advisor'] ?? null, 100.0),
                'akm_generated' => $this->evalPctCheckpoint($krs['akm_generated'] ?? null, 90.0),
                'bills_ready' => $this->evalLabeledBoolCheckpoint((bool) ($krs['bills_ready_bool'] ?? false), __('academic_cycle.values.ready'), __('academic_cycle.values.not_ready')),
                'students_filled_krs' => $this->evalPctCheckpoint($krs['students_filled_krs'] ?? null, 95.0),
                'krs_approved_by_advisor' => $this->evalPctCheckpoint($krs['krs_approved_by_advisor'] ?? null, 100.0),
                'krs_validation_dated' => $this->evalLabeledBoolCheckpoint((bool) ($krs['krs_validation_dated'] ?? false), __('academic_cycle.values.dated'), __('academic_cycle.values.undated')),
            ];

            $lectureSchedVal = $cls['lecture_schedule_complete'] ?? null;
            $a3 = [
                'lecture_schedule_complete' => $lectureSchedVal === null
                    ? ['raw' => null, 'display' => '-', 'state' => 'na']
                    : [
                        'raw' => $lectureSchedVal,
                        'display' => $lectureSchedVal >= 90.0 ? __('academic_cycle.values.filled') : number_format((float) $lectureSchedVal, 0, ',', '.').'%',
                        'state' => $lectureSchedVal >= 90.0 ? 'pass' : ($lectureSchedVal >= 60.0 ? 'warn' : 'fail'),
                    ],
                'classes_have_lecturer' => $this->evalPctCheckpoint($cls['classes_have_lecturer'] ?? null, 100.0),
                'sessions_completed' => $this->evalPctCheckpoint($ses['sessions_completed'] ?? null, 80.0),
                'attendance_recorded' => $this->evalPctCheckpoint($ses['attendance_recorded'] ?? null, 90.0),
                'attendance_on_time' => $this->evalPctCheckpoint($ses['attendance_on_time'] ?? null, 80.0),
                'edlink_sync' => $this->evalPctCheckpoint($edl['edlink_sync'] ?? null, 90.0),
                'exam_card_permission_dated' => $this->evalLabeledBoolCheckpoint((bool) ($cls['exam_card_permission_dated'] ?? false), __('academic_cycle.values.dated'), __('academic_cycle.values.undated')),
                'classes_have_uts_uas' => $this->evalZeroCountCheckpoint((int) ($cls['classes_without_exam_count'] ?? 0)),
                'card_open_before_first_exam' => $this->evalLabeledBoolCheckpoint((bool) ($cls['card_open_before_first_exam'] ?? false), __('academic_cycle.values.before_exam'), __('academic_cycle.values.closed')),
                'exam_matches_period_calendar' => $this->evalZeroCountCheckpoint((int) ($cls['exams_outside_calendar_count'] ?? 0)),
            ];

            $gradeDistRaw = $cls['grade_distribution'] ?? null;
            $a4 = [
                'grading_schedule_complete' => $this->evalLabeledBoolCheckpoint((bool) ($cls['grading_schedule_complete'] ?? false), __('academic_cycle.values.filled'), __('academic_cycle.values.incomplete')),
                'krs_graded' => $this->evalPctCheckpoint($cls['krs_graded'] ?? null, 100.0),
                'classes_locked' => $this->evalPctCheckpoint($cls['classes_locked'] ?? null, 100.0),
                'grades_filled_on_time' => $this->evalPctCheckpoint($cls['grades_filled_on_time'] ?? null, 80.0),
                'grades_edited_after_lock' => $this->evalMaxPctCheckpoint($cls['grades_edited_after_lock'] ?? null, 20.0),
                'unapproved_krs_with_grade' => $this->evalZeroCountCheckpoint((int) ($cls['unapproved_krs_with_grade'] ?? 0)),
                'locked_class_krs_without_grade' => $this->evalZeroCountCheckpoint((int) ($cls['locked_class_krs_without_grade'] ?? 0)),
                'krs_lock_status_mismatch' => $this->evalZeroCountCheckpoint((int) ($cls['krs_lock_status_mismatch'] ?? 0)),
                'grade_distribution' => $gradeDistRaw === null
                    ? ['raw' => null, 'display' => '-', 'state' => 'na']
                    : [
                        'raw' => $gradeDistRaw,
                        'display' => $gradeDistRaw === 'normal' ? __('academic_cycle.values.normal') : __('academic_cycle.values.abnormal'),
                        'state' => $gradeDistRaw === 'normal' ? 'pass' : 'warn',
                    ],
                'cpl_achievement' => $this->evalPctCheckpoint($cls['cpl_achievement'] ?? null, 80.0),
                'khs_opened' => $this->evalLabeledBoolCheckpoint((bool) ($cls['khs_opened'] ?? false), __('academic_cycle.values.opened'), __('academic_cycle.values.closed')),
                'inactive_leave_students_with_credits' => $this->evalZeroCountCheckpoint((int) ($cls['inactive_leave_students_with_credits'] ?? 0)),
                'grading_questionnaire_khs_dated' => $this->evalLabeledBoolCheckpoint((bool) ($cls['grading_questionnaire_khs_dated'] ?? false), __('academic_cycle.values.dated'), __('academic_cycle.values.undated')),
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
                    '_meta' => [
                        'curriculum_years' => (string) ($curr['curriculum_years'] ?? ''),
                        'validated_curriculum_pct' => $validatedPct,
                        'missing_krs_dates' => (array) ($krs['missing_krs_dates'] ?? []),
                        'classes_without_exam_count' => (int) ($cls['classes_without_exam_count'] ?? 0),
                        'exams_outside_calendar_count' => (int) ($cls['exams_outside_calendar_count'] ?? 0),
                        'missing_grading_schedule_items' => (array) ($cls['missing_grading_schedule_items'] ?? []),
                        'missing_grading_permission_dates' => (array) ($cls['missing_grading_permission_dates'] ?? []),
                    ],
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
                'snapshot_id' => null,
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
                'stage_panels' => [],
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

        $stepperCards = $this->buildStepperCards($stageSummaries, $resultsByProdi, $dates, $today, count($overdueDeadlines), count($upcomingDeadlines));
        $stageTables = $this->buildStageTables($scopedPrograms, $resultsByProdi);
        $stagePanels = $this->buildStagePanels($period, $scopedPrograms, $resultsByProdi, $deadlines, $dates, $today);

        return [
            'has_snapshot' => true,
            'snapshot_id' => (int) $snapshot->getKey(),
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
            'stage_panels' => $stagePanels,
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
        $period = AcademicPeriod::query()->find($academicPeriodId);
        $appendixBDeadlines = $this->buildAppendixBDeadlines($period);
        $appendixBBullets = (array) __('academic_cycle.report.appendix_b.bullets');
        $institutionName = (string) ($kop['institution_name'] ?? config('app.name'));
        $preparedBy = (string) ($kop['printed_by'] ?? __('academic_cycle.system_user'));
        $preparedAt = (string) ($kop['printed_at'] ?? now()->locale(app()->getLocale())->translatedFormat('j F Y, H:i'));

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
                'printed_at' => $preparedAt,
                'printed_by' => $preparedBy,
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
            'appendix_a_footnote' => __('academic_cycle.columns.mandatory_footnote'),
            'appendix_b_deadlines' => $appendixBDeadlines,
            'appendix_b_bullets' => $appendixBBullets,
            'footer_prepared_line' => __('academic_cycle.report.appendix_b.footer_prepared', [
                'user' => $preparedBy,
                'datetime' => $preparedAt,
            ]),
            'footer_source_line' => __('academic_cycle.report.appendix_b.footer_source', [
                'institution' => $institutionName,
                'period' => $viewData['period_name'],
            ]),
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
     * Evaluate a boolean checkpoint with custom pass/fail display labels (e.g. terisi/belum lengkap, dibuka/belum).
     *
     * @return array{raw: bool, display: string, state: string}
     */
    public function evalLabeledBoolCheckpoint(bool $value, string $passLabel, string $failLabel): array
    {
        return [
            'raw' => $value,
            'display' => $value ? $passLabel : $failLabel,
            'state' => $value ? 'pass' : 'fail',
        ];
    }

    /**
     * Evaluate an anomaly count checkpoint whose target is 0 (0 = pass, 1..2 = warn, >=3 = fail).
     *
     * @return array{raw: int, display: string, state: string}
     */
    public function evalZeroCountCheckpoint(int $count): array
    {
        return [
            'raw' => $count,
            'display' => (string) $count,
            'state' => $count === 0 ? 'pass' : ($count <= 2 ? 'warn' : 'fail'),
        ];
    }

    /**
     * Evaluate an upper-bound percentage checkpoint (e.g. <= 20% edited after lock).
     *
     * @return array{raw: ?float, display: string, state: string}
     */
    public function evalMaxPctCheckpoint(?float $value, float $maxTarget): array
    {
        if ($value === null) {
            return [
                'raw' => null,
                'display' => '-',
                'state' => 'na',
            ];
        }

        $state = $value <= $maxTarget
            ? 'pass'
            : ($value <= ($maxTarget * 2.0) ? 'warn' : 'fail');

        return [
            'raw' => $value,
            'display' => number_format($value, 1, ',', '.').'%',
            'state' => $state,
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
                'checkpoint_keys' => ['krs_graded', 'classes_locked', 'khs_opened'],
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
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @param  array{semester_start: Carbon, semester_end: Carbon, stages: array<string, array{start: Carbon, end: Carbon}>}  $dates
     * @return list<array<string, mixed>>
     */
    public function buildStepperCards(
        array $stageSummaries,
        array $resultsByProdi,
        array $dates,
        Carbon $today,
        int $overdueCount,
        int $upcomingCount,
    ): array {
        $semEndShort = $dates['semester_end']->locale(app()->getLocale())->translatedFormat('j M');
        $agendaSummary = $overdueCount > 0
            ? __('academic_cycle.stepper.agenda_overdue', ['count' => $overdueCount])
            : ($upcomingCount > 0
                ? __('academic_cycle.stepper.agenda_ok', ['upcoming' => $upcomingCount])
                : __('academic_cycle.stepper.agenda_all_clear'));
        $agendaTone = $overdueCount > 0 ? 'danger' : ($upcomingCount > 0 ? 'warning' : 'success');

        $cards = [
            [
                'tab' => 'agenda',
                'step' => null,
                'title' => __('academic_cycle.tabs.agenda'),
                'aria_label' => __('academic_cycle.tabs.agenda'),
                'schedule_line' => __('academic_cycle.stepper.running_until', ['date' => $semEndShort]),
                'summary_line' => $agendaSummary,
                'summary_tone' => $agendaTone,
                'subtitle' => $agendaSummary,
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
            $stageKey = (string) $stage['key'];
            $avg = (int) ($stage['avg_score'] ?? 0);
            $notAchieved = (int) ($stage['not_achieved'] ?? 0) + (int) ($stage['blocked'] ?? 0);
            $needsAttention = (int) ($stage['needs_attention'] ?? 0);
            $passed = (int) ($stage['passed'] ?? 0);
            $totalProdi = (int) ($stage['total_prodi'] ?? 0);

            // Count early findings across prodi checkpoints for this stage
            $earlyFindings = 0;
            foreach ($resultsByProdi as $res) {
                foreach ((array) ($res['checkpoints'][$stageKey] ?? []) as $cp) {
                    if (in_array((string) ($cp['state'] ?? ''), ['fail', 'warn'], true)) {
                        $earlyFindings++;
                    }
                }
            }

            $window = $dates['stages'][$stageKey] ?? null;
            $scheduleLine = __('academic_cycle.stepper.not_scheduled');
            if ($window !== null) {
                $startShort = $window['start']->locale(app()->getLocale())->translatedFormat('j M');
                $endShort = $window['end']->locale(app()->getLocale())->translatedFormat('j M');
                if ($today->gt($window['end'])) {
                    $scheduleLine = __('academic_cycle.stepper.finished_at', ['date' => $endShort]);
                } elseif ($today->lt($window['start'])) {
                    $scheduleLine = __('academic_cycle.stepper.starts_at', ['date' => $startShort]);
                } else {
                    $scheduleLine = __('academic_cycle.stepper.running_until', ['date' => $endShort]);
                }
            }

            if ($notAchieved > 0) {
                $summaryLine = __('academic_cycle.stepper.prodi_not_achieved', ['count' => $notAchieved]);
                $summaryTone = 'danger';
            } elseif ($needsAttention > 0) {
                $summaryLine = __('academic_cycle.stepper.prodi_needs_attention', ['count' => $needsAttention]);
                $summaryTone = 'warning';
            } elseif ($earlyFindings > 0) {
                $summaryLine = __('academic_cycle.stepper.early_findings', ['count' => $earlyFindings]);
                $summaryTone = 'warning';
            } elseif ($passed > 0) {
                $summaryLine = __('academic_cycle.stepper.prodi_all_passed', ['passed' => $passed, 'total' => $totalProdi]);
                $summaryTone = 'success';
            } else {
                $summaryLine = __('academic_cycle.stepper.no_data');
                $summaryTone = 'muted';
            }

            $color = $avg >= 80 ? 'success' : ($avg >= 55 ? 'warning' : 'danger');
            $no = (int) $stage['no'];
            $label = (string) $stage['label'];

            $cards[] = [
                'tab' => $stageKey,
                'step' => $no,
                'title' => $label,
                'aria_label' => sprintf('%d %s', $no, $label),
                'schedule_line' => $scheduleLine,
                'summary_line' => $summaryLine,
                'summary_tone' => $summaryTone,
                'subtitle' => $summaryLine,
                'badge_text' => sprintf('%d%%', $avg),
                'badge_color' => $color,
                'icon' => $icons[$stageKey] ?? 'heroicon-o-check-circle',
                'passed' => $passed,
                'total_prodi' => $totalProdi,
                'stage_state' => (string) $stage['stage_state'],
            ];
        }

        return $cards;
    }

    /**
     * Build 100% view-ready SEVIMA-aligned stage tab panels (Tabs 1..4) with filter counts,
     * common-issue callouts, deadline strip, external monitoring links, and collapsible faculty groups.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @param  list<array<string, mixed>>  $deadlines
     * @param  array{semester_start: Carbon, semester_end: Carbon, stages: array<string, array{start: Carbon, end: Carbon}>}  $dates
     * @return array<string, array<string, mixed>>
     */
    public function buildStagePanels(
        AcademicPeriod $period,
        Collection $programs,
        array $resultsByProdi,
        array $deadlines,
        array $dates,
        Carbon $today,
    ): array {
        return [
            self::STAGE_CURRICULUM => $this->buildCurriculumStagePanel($programs, $resultsByProdi),
            self::STAGE_KRS => $this->buildKrsStagePanel($programs, $resultsByProdi),
            self::STAGE_LECTURE => $this->buildLectureStagePanel($period, $programs, $resultsByProdi, $deadlines, $dates, $today),
            self::STAGE_GRADING => $this->buildGradingStagePanel($period, $programs, $resultsByProdi),
        ];
    }

    /**
     * Build Tab 1 (Kurikulum) 7-column faculty-grouped view model.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @return array<string, mixed>
     */
    public function buildCurriculumStagePanel(Collection $programs, array $resultsByProdi): array
    {
        $columns = [
            ['key' => 'program', 'label' => __('academic_cycle.columns.study_program'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'left'],
            ['key' => 'active_curriculum', 'label' => __('academic_cycle.stage_tabs.columns.kurikulum.active_curriculum'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'validated_curriculum', 'label' => __('academic_cycle.stage_tabs.columns.kurikulum.validated_curriculum'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'obe_design_score', 'label' => __('academic_cycle.stage_tabs.columns.kurikulum.obe_design_score'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'obe_assessment_score', 'label' => __('academic_cycle.stage_tabs.columns.kurikulum.obe_assessment_score'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'obe_stage', 'label' => __('academic_cycle.stage_tabs.columns.kurikulum.obe_stage'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'score', 'label' => __('academic_cycle.columns.score'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
        ];

        $rowsByProdi = [];
        $passedCount = 0;
        $problemCount = 0;

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $res = $resultsByProdi[$pid] ?? null;
            $status = (string) ($res['curriculum_status'] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
            $score = (int) ($res['curriculum_score'] ?? 0);
            $cp = (array) ($res['checkpoints'][self::STAGE_CURRICULUM] ?? []);
            $meta = (array) ($res['checkpoints']['_meta'] ?? []);

            $isPassed = $status === AcademicCycleProdiResult::STATUS_PASSED;
            if ($isPassed) {
                $passedCount++;
            } else {
                $problemCount++;
            }

            $activeState = (string) ($cp['active_curriculum']['state'] ?? 'fail');
            $activeYears = filled($meta['curriculum_years'] ?? null)
                ? (string) $meta['curriculum_years']
                : (string) ($cp['active_curriculum']['display'] ?? '-');

            $valState = (string) ($cp['validated_curriculum']['state'] ?? 'fail');
            $valPct = (float) ($meta['validated_curriculum_pct'] ?? ($valState === 'pass' ? 100.0 : 0.0));
            $valDisplay = number_format($valPct, 0, ',', '.').'%';

            $obeDesign = $cp['obe_design_score'] ?? ['raw' => null, 'display' => '-', 'state' => 'na'];
            $obeAssess = $cp['obe_assessment_score'] ?? ['raw' => null, 'display' => '-', 'state' => 'na'];
            $obeStageDisplay = (string) ($cp['obe_stage']['display'] ?? __('academic_cycle.obe_stages.not_started'));

            $rowsByProdi[$pid] = [
                'study_program_id' => $pid,
                'program_name' => $program->formatted_name,
                'status' => $status,
                'filter_bucket' => $isPassed ? 'passed' : 'problem',
                'overdue_note' => null,
                'stage3_incomplete_badge' => false,
                'score_display' => $status === AcademicCycleProdiResult::STATUS_NO_DATA ? '–' : $score.'%',
                'score_tone' => $score >= 80 ? 'success' : ($score >= 55 ? 'warning' : 'danger'),
                'cells' => [
                    [
                        'kind' => $activeState === 'pass' ? 'check' : 'fail',
                        'text' => $activeYears,
                        'extra_chip' => null,
                    ],
                    [
                        'kind' => $valState === 'pass' ? 'check' : ($valPct > 0 ? 'warn' : 'fail'),
                        'text' => $valDisplay,
                        'extra_chip' => null,
                    ],
                    [
                        'kind' => ($obeDesign['raw'] ?? null) === null ? 'muted_circle' : ($obeDesign['state'] === 'pass' ? 'check' : 'warn'),
                        'text' => ($obeDesign['raw'] ?? null) === null ? '' : (string) $obeDesign['display'],
                        'extra_chip' => null,
                    ],
                    [
                        'kind' => ($obeAssess['raw'] ?? null) === null ? 'muted_circle' : ($obeAssess['state'] === 'pass' ? 'check' : 'warn'),
                        'text' => ($obeAssess['raw'] ?? null) === null ? '' : (string) $obeAssess['display'],
                        'extra_chip' => null,
                    ],
                    [
                        'kind' => 'text',
                        'text' => $obeStageDisplay,
                        'extra_chip' => null,
                    ],
                ],
            ];
        }

        return [
            'stage_key' => self::STAGE_CURRICULUM,
            'counts' => [
                'all' => $programs->count(),
                'problem' => $problemCount,
                'passed' => $passedCount,
            ],
            'action_button' => [
                'label' => __('academic_cycle.stage_tabs.buttons.open_curriculum_obe'),
                'url' => null,
                'unavailable_menu' => 'Kurikulum OBE',
            ],
            'deadline_strip' => null,
            'common_issues' => [],
            'columns' => $columns,
            'rows_by_prodi' => $rowsByProdi,
            'faculty_groups' => $this->groupStageRowsByFaculty($programs, $rowsByProdi, self::STAGE_CURRICULUM, $resultsByProdi),
        ];
    }

    /**
     * Build Tab 2 (Persiapan KRS) 5-column faculty-grouped view model.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @return array<string, mixed>
     */
    public function buildKrsStagePanel(Collection $programs, array $resultsByProdi): array
    {
        $columns = [
            ['key' => 'program', 'label' => __('academic_cycle.columns.study_program'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'left'],
            ['key' => 'schedule_perm_classes', 'label' => __('academic_cycle.stage_tabs.columns.persiapan_krs.schedule_perm_classes'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'students_advisors', 'label' => __('academic_cycle.stage_tabs.columns.persiapan_krs.students_advisors'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'akm_bills', 'label' => __('academic_cycle.stage_tabs.columns.persiapan_krs.akm_bills'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'score', 'label' => __('academic_cycle.columns.score'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
        ];

        $totalProdi = $programs->count();
        $missingDatesProdiCount = 0;
        $krsNotOpenProdiCount = 0;
        $advisorIncompleteCount = 0;
        $rowsByProdi = [];
        $passedCount = 0;
        $problemCount = 0;

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $res = $resultsByProdi[$pid] ?? null;
            $status = (string) ($res['krs_status'] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
            $score = (int) ($res['krs_score'] ?? 0);
            $cp = (array) ($res['checkpoints'][self::STAGE_KRS] ?? []);
            $meta = (array) ($res['checkpoints']['_meta'] ?? []);
            $missingKrsDates = (array) ($meta['missing_krs_dates'] ?? []);

            $isNotYetDue = $status === AcademicCycleProdiResult::STATUS_NOT_YET_DUE;
            $isPassed = $status === AcademicCycleProdiResult::STATUS_PASSED;

            if ($missingKrsDates !== [] || ($cp['krs_validation_dated']['state'] ?? 'fail') !== 'pass') {
                $missingDatesProdiCount++;
            }
            if (($cp['krs_opened']['state'] ?? 'fail') !== 'pass') {
                $krsNotOpenProdiCount++;
            }
            if (in_array((string) ($cp['students_have_advisor']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $advisorIncompleteCount++;
            }

            if ($isPassed) {
                $passedCount++;
            } else {
                $problemCount++;
            }

            // Col 2: Jadwal, izin & kelas
            $col2Issues = [];
            if ($missingKrsDates !== []) {
                $col2Issues[] = implode(', ', $missingKrsDates).' tanpa tanggal';
            } elseif (($cp['krs_validation_dated']['state'] ?? 'pass') !== 'pass') {
                $col2Issues[] = 'KRS, Validasi KRS tanpa tanggal';
            }
            if (($cp['krs_opened']['state'] ?? 'pass') !== 'pass') {
                $col2Issues[] = 'KRS belum dibuka';
            }
            if (in_array((string) ($cp['classes_vs_prev_period']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Kelas '.(string) ($cp['classes_vs_prev_period']['display'] ?? '0%');
            }

            $col2Cell = $col2Issues !== []
                ? ['kind' => 'warn', 'text' => $col2Issues[0], 'extra_chip' => count($col2Issues) > 1 ? '+'.(count($col2Issues) - 1) : null]
                : ($isNotYetDue
                    ? ['kind' => 'early', 'text' => '', 'extra_chip' => null]
                    : ['kind' => 'check', 'text' => '', 'extra_chip' => null]);

            // Col 3: Mahasiswa & dosen PA
            if ($isNotYetDue) {
                $col3Cell = ['kind' => 'clock', 'text' => '', 'extra_chip' => null];
            } else {
                $col3Issues = [];
                if (in_array((string) ($cp['students_have_advisor']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                    $col3Issues[] = 'Dosen PA '.(string) ($cp['students_have_advisor']['display'] ?? '0%');
                }
                if (in_array((string) ($cp['students_filled_krs']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                    $col3Issues[] = 'Isi KRS '.(string) ($cp['students_filled_krs']['display'] ?? '0%');
                }
                if (in_array((string) ($cp['krs_approved_by_advisor']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                    $col3Issues[] = 'ACC PA '.(string) ($cp['krs_approved_by_advisor']['display'] ?? '0%');
                }
                $col3Cell = $col3Issues !== []
                    ? ['kind' => 'warn', 'text' => $col3Issues[0], 'extra_chip' => count($col3Issues) > 1 ? '+'.(count($col3Issues) - 1) : null]
                    : ['kind' => 'check', 'text' => '', 'extra_chip' => null];
            }

            // Col 4: AKM & tagihan
            if ($isNotYetDue) {
                $col4Cell = ['kind' => 'clock', 'text' => '', 'extra_chip' => null];
            } else {
                $col4Issues = [];
                if (in_array((string) ($cp['akm_generated']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                    $col4Issues[] = 'AKM '.(string) ($cp['akm_generated']['display'] ?? '0%');
                }
                if (($cp['bills_ready']['state'] ?? 'pass') !== 'pass') {
                    $col4Issues[] = 'Tagihan belum siap';
                }
                $col4Cell = $col4Issues !== []
                    ? ['kind' => 'warn', 'text' => $col4Issues[0], 'extra_chip' => count($col4Issues) > 1 ? '+'.(count($col4Issues) - 1) : null]
                    : ['kind' => 'check', 'text' => '', 'extra_chip' => null];
            }

            $rowsByProdi[$pid] = [
                'study_program_id' => $pid,
                'program_name' => $program->formatted_name,
                'status' => $status,
                'filter_bucket' => $isPassed ? 'passed' : 'problem',
                'overdue_note' => null,
                'stage3_incomplete_badge' => false,
                'score_display' => ($isNotYetDue || $status === AcademicCycleProdiResult::STATUS_NO_DATA) ? '–' : $score.'%',
                'score_tone' => ($isNotYetDue || $status === AcademicCycleProdiResult::STATUS_NO_DATA) ? 'muted' : ($score >= 80 ? 'success' : ($score >= 55 ? 'warning' : 'danger')),
                'cells' => [$col2Cell, $col3Cell, $col4Cell],
            ];
        }

        $commonIssues = [];
        if ($missingDatesProdiCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.krs_dates_missing', [
                'items' => 'KRS, Validasi KRS',
                'count' => $missingDatesProdiCount,
                'total' => $totalProdi,
            ]);
        }
        if ($krsNotOpenProdiCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.krs_not_open', [
                'count' => $krsNotOpenProdiCount,
                'total' => $totalProdi,
            ]);
        }
        if ($advisorIncompleteCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.krs_advisor_incomplete', [
                'count' => $advisorIncompleteCount,
                'total' => $totalProdi,
            ]);
        }

        return [
            'stage_key' => self::STAGE_KRS,
            'counts' => [
                'all' => $totalProdi,
                'problem' => $problemCount,
                'passed' => $passedCount,
            ],
            'action_button' => [
                'label' => __('academic_cycle.stage_tabs.buttons.open_krs_prep'),
                'url' => null,
                'unavailable_menu' => 'Persiapan KRS',
            ],
            'deadline_strip' => null,
            'common_issues' => $commonIssues,
            'columns' => $columns,
            'rows_by_prodi' => $rowsByProdi,
            'faculty_groups' => $this->groupStageRowsByFaculty($programs, $rowsByProdi, self::STAGE_KRS, $resultsByProdi),
        ];
    }

    /**
     * Build Tab 3 (Perkuliahan) 5-column faculty-grouped view model with deadline strip and external link.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @param  list<array<string, mixed>>  $deadlines
     * @param  array{semester_start: Carbon, semester_end: Carbon, stages: array<string, array{start: Carbon, end: Carbon}>}  $dates
     * @return array<string, mixed>
     */
    public function buildLectureStagePanel(
        AcademicPeriod $period,
        Collection $programs,
        array $resultsByProdi,
        array $deadlines,
        array $dates,
        Carbon $today,
    ): array {
        $totalProdi = $programs->count();
        $attendanceFailProdiCount = 0;
        $examFailProdiCount = 0;
        $edlinkLowCount = 0;
        $edlinkSum = 0.0;
        $edlinkN = 0;
        $onTimeLowCount = 0;
        $withoutExamProdiCount = 0;

        $uasDate = $period->final_exam_start_date?->copy()
            ?? $dates['stages'][self::STAGE_LECTURE]['end']->copy()->subDays(14);
        $uasDaysDiff = (int) $today->diffInDays($uasDate, false);
        $uasShort = $uasDate->locale(app()->getLocale())->translatedFormat('j M');

        $rowsByProdi = [];
        $passedCount = 0;
        $problemCount = 0;

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $res = $resultsByProdi[$pid] ?? null;
            $status = (string) ($res['lecture_status'] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
            $score = (int) ($res['lecture_score'] ?? 0);
            $cp = (array) ($res['checkpoints'][self::STAGE_LECTURE] ?? []);
            $meta = (array) ($res['checkpoints']['_meta'] ?? []);

            $isPassed = $status === AcademicCycleProdiResult::STATUS_PASSED;
            if ($isPassed) {
                $passedCount++;
            } else {
                $problemCount++;
            }

            // Edlink stats
            $edlinkRaw = $cp['edlink_sync']['raw'] ?? null;
            if (is_numeric($edlinkRaw)) {
                $edlinkSum += (float) $edlinkRaw;
                $edlinkN++;
                if ((float) $edlinkRaw < 90.0) {
                    $edlinkLowCount++;
                }
            }
            if (in_array((string) ($cp['attendance_on_time']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $onTimeLowCount++;
            }
            $classesWithoutExam = (int) ($meta['classes_without_exam_count'] ?? ($cp['classes_have_uts_uas']['raw'] ?? 0));
            $examsOutside = (int) ($meta['exams_outside_calendar_count'] ?? ($cp['exam_matches_period_calendar']['raw'] ?? 0));
            if ($classesWithoutExam > 0) {
                $withoutExamProdiCount++;
            }

            // Col 2: Jadwal, dosen & sesi kuliah
            $col2Issues = [];
            if (in_array((string) ($cp['classes_have_lecturer']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Pengajar '.number_format((float) ($cp['classes_have_lecturer']['raw'] ?? 0), 0, ',', '.').'%';
            }
            if (in_array((string) ($cp['sessions_completed']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Sesi '.number_format((float) ($cp['sessions_completed']['raw'] ?? 0), 0, ',', '.').'%';
            }
            if (in_array((string) ($cp['edlink_sync']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Edlink '.number_format((float) ($cp['edlink_sync']['raw'] ?? 0), 0, ',', '.').'%';
            }
            if (in_array((string) ($cp['lecture_schedule_complete']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Jadwal '.(string) ($cp['lecture_schedule_complete']['display'] ?? 'belum lengkap');
            }
            $col2Cell = $col2Issues !== []
                ? ['kind' => 'warn', 'text' => $col2Issues[0], 'extra_chip' => count($col2Issues) > 1 ? '+'.(count($col2Issues) - 1) : null]
                : ['kind' => 'check', 'text' => '', 'extra_chip' => null];

            // Col 3: Presensi
            $col3Issues = [];
            $col3HasFail = false;
            if (in_array((string) ($cp['attendance_on_time']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col3Issues[] = 'Presensi tepat waktu '.number_format((float) ($cp['attendance_on_time']['raw'] ?? 0), 0, ',', '.').'%';
                if (($cp['attendance_on_time']['state'] ?? '') === 'fail') {
                    $col3HasFail = true;
                }
            }
            if (in_array((string) ($cp['attendance_recorded']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col3Issues[] = 'Presensi tercatat '.number_format((float) ($cp['attendance_recorded']['raw'] ?? 0), 0, ',', '.').'%';
                if (($cp['attendance_recorded']['state'] ?? '') === 'fail') {
                    $col3HasFail = true;
                }
            }
            if ($col3HasFail) {
                $attendanceFailProdiCount++;
            }
            $col3Cell = $col3Issues !== []
                ? ['kind' => $col3HasFail ? 'fail' : 'warn', 'text' => $col3Issues[0], 'extra_chip' => count($col3Issues) > 1 ? '+'.(count($col3Issues) - 1) : null]
                : ['kind' => 'check', 'text' => '', 'extra_chip' => null];

            // Col 4: Ujian & cetak kartu
            $col4Issues = [];
            $col4HasFail = false;
            if ($classesWithoutExam > 0) {
                $col4Issues[] = sprintf('%d kelas tanpa ujian', $classesWithoutExam);
                $col4HasFail = true;
            }
            if ($examsOutside > 0) {
                $col4Issues[] = sprintf('%d ujian di luar kalender', $examsOutside);
                $col4HasFail = true;
            }
            if (($cp['exam_card_permission_dated']['state'] ?? 'pass') !== 'pass') {
                $col4Issues[] = 'Izin cetak kartu tanpa tanggal';
                $col4HasFail = true;
            }
            if (($cp['card_open_before_first_exam']['state'] ?? 'pass') !== 'pass') {
                $col4Issues[] = 'Cetak kartu belum dibuka';
                $col4HasFail = true;
            }
            if ($col4HasFail) {
                $examFailProdiCount++;
            }
            $col4Cell = $col4Issues !== []
                ? ['kind' => $col4HasFail ? 'fail' : 'warn', 'text' => $col4Issues[0], 'extra_chip' => count($col4Issues) > 1 ? '+'.(count($col4Issues) - 1) : null]
                : ['kind' => 'check', 'text' => '', 'extra_chip' => null];

            $overdueNote = null;
            if ($uasDaysDiff < 0 && ! $isPassed) {
                $overdueNote = sprintf('%s UAS dimulai sudah lewat %d hari', $uasShort, abs($uasDaysDiff));
            }

            $rowsByProdi[$pid] = [
                'study_program_id' => $pid,
                'program_name' => $program->formatted_name,
                'status' => $status,
                'filter_bucket' => $isPassed ? 'passed' : 'problem',
                'overdue_note' => $overdueNote,
                'stage3_incomplete_badge' => false,
                'score_display' => $status === AcademicCycleProdiResult::STATUS_NO_DATA ? '–' : $score.'%',
                'score_tone' => $status === AcademicCycleProdiResult::STATUS_NO_DATA ? 'muted' : ($score >= 80 ? 'success' : ($score >= 55 ? 'warning' : 'danger')),
                'cells' => [$col2Cell, $col3Cell, $col4Cell],
            ];
        }

        $columns = [
            [
                'key' => 'program',
                'label' => __('academic_cycle.columns.study_program'),
                'mandatory' => false,
                'sublabel' => __('academic_cycle.stage_tabs.columns.perkuliahan.prodi_sublabel'),
                'sublabel_tone' => 'muted',
                'align' => 'left',
            ],
            [
                'key' => 'schedule_lecturers_sessions',
                'label' => __('academic_cycle.stage_tabs.columns.perkuliahan.schedule_lecturers_sessions'),
                'mandatory' => true,
                'sublabel' => null,
                'sublabel_tone' => 'muted',
                'align' => 'center',
            ],
            [
                'key' => 'attendance',
                'label' => __('academic_cycle.stage_tabs.columns.perkuliahan.attendance'),
                'mandatory' => true,
                'sublabel' => $attendanceFailProdiCount > 0
                    ? __('academic_cycle.stage_tabs.columns.perkuliahan.not_achieved_sublabel', ['count' => $attendanceFailProdiCount])
                    : null,
                'sublabel_tone' => 'danger',
                'align' => 'center',
            ],
            [
                'key' => 'exams_cards',
                'label' => __('academic_cycle.stage_tabs.columns.perkuliahan.exams_cards'),
                'mandatory' => true,
                'sublabel' => $examFailProdiCount > 0
                    ? __('academic_cycle.stage_tabs.columns.perkuliahan.not_achieved_sublabel', ['count' => $examFailProdiCount])
                    : null,
                'sublabel_tone' => 'danger',
                'align' => 'center',
            ],
            [
                'key' => 'score',
                'label' => __('academic_cycle.columns.score'),
                'mandatory' => false,
                'sublabel' => null,
                'sublabel_tone' => 'muted',
                'align' => 'center',
            ],
        ];

        $commonIssues = [];
        if ($edlinkLowCount > 0 && $edlinkN > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.edlink_sync_low', [
                'avg' => number_format($edlinkSum / $edlinkN, 0, ',', '.'),
                'count' => $edlinkLowCount,
                'total' => $totalProdi,
            ]);
        }
        if ($onTimeLowCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.attendance_on_time_low', [
                'count' => $onTimeLowCount,
                'total' => $totalProdi,
            ]);
        }
        if ($withoutExamProdiCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.classes_without_exam', [
                'count' => $withoutExamProdiCount,
                'total' => $totalProdi,
            ]);
        }

        $lectureDeadlines = $this->buildAppendixBDeadlines($period);
        $lectureEndDate = $dates['stages'][self::STAGE_LECTURE]['end']->locale(app()->getLocale())->translatedFormat('j M Y');

        return [
            'stage_key' => self::STAGE_LECTURE,
            'counts' => [
                'all' => $totalProdi,
                'problem' => $problemCount,
                'passed' => $passedCount,
            ],
            'action_button' => [
                'label' => __('academic_cycle.stage_tabs.buttons.open_lecture_tab'),
                'url' => MonitoringPerkuliahanPage::getUrl(['tab' => 'perkuliahan', 'period_id' => (int) $period->getKey()], panel: 'academic'),
                'unavailable_menu' => null,
            ],
            'deadline_strip' => [
                'primary_label' => __('academic_cycle.stage_tabs.lecture_ends_pill', ['date' => $lectureEndDate]),
                'more_count' => max(1, count($lectureDeadlines) - 1),
                'all_deadlines' => $lectureDeadlines,
            ],
            'common_issues' => $commonIssues,
            'columns' => $columns,
            'rows_by_prodi' => $rowsByProdi,
            'faculty_groups' => $this->groupStageRowsByFaculty($programs, $rowsByProdi, self::STAGE_LECTURE, $resultsByProdi),
        ];
    }

    /**
     * Build Tab 4 (Penilaian) 6-column faculty-grouped view model with Stage 3 incomplete pill and external link.
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @return array<string, mixed>
     */
    public function buildGradingStagePanel(AcademicPeriod $period, Collection $programs, array $resultsByProdi): array
    {
        $columns = [
            ['key' => 'program', 'label' => __('academic_cycle.columns.study_program'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'left'],
            ['key' => 'grades_and_lock', 'label' => __('academic_cycle.stage_tabs.columns.penilaian.grades_and_lock'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'clean_data_before_khs', 'label' => __('academic_cycle.stage_tabs.columns.penilaian.clean_data_before_khs'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'schedule_khs_perm', 'label' => __('academic_cycle.stage_tabs.columns.penilaian.schedule_khs_perm'), 'mandatory' => true, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'grade_quality', 'label' => __('academic_cycle.stage_tabs.columns.penilaian.grade_quality'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
            ['key' => 'score', 'label' => __('academic_cycle.columns.score'), 'mandatory' => false, 'sublabel' => null, 'sublabel_tone' => 'muted', 'align' => 'center'],
        ];

        $totalProdi = $programs->count();
        $missingScheduleCount = 0;
        $undatedPermsCount = 0;
        $unlockedClassesCount = 0;
        $rowsByProdi = [];
        $passedCount = 0;
        $problemCount = 0;

        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            $res = $resultsByProdi[$pid] ?? null;
            $status = (string) ($res['grading_status'] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
            $lectureStatus = (string) ($res['lecture_status'] ?? AcademicCycleProdiResult::STATUS_NO_DATA);
            $score = (int) ($res['grading_score'] ?? 0);
            $cp = (array) ($res['checkpoints'][self::STAGE_GRADING] ?? []);
            $meta = (array) ($res['checkpoints']['_meta'] ?? []);

            $isNotYetDue = $status === AcademicCycleProdiResult::STATUS_NOT_YET_DUE;
            $isPassed = $status === AcademicCycleProdiResult::STATUS_PASSED;

            $missingSchedItems = (array) ($meta['missing_grading_schedule_items'] ?? []);
            $missingPermDates = (array) ($meta['missing_grading_permission_dates'] ?? []);

            if ($missingSchedItems !== [] || ($cp['grading_schedule_complete']['state'] ?? 'fail') !== 'pass') {
                $missingScheduleCount++;
            }
            if ($missingPermDates !== [] || ($cp['grading_questionnaire_khs_dated']['state'] ?? 'fail') !== 'pass') {
                $undatedPermsCount++;
            }
            if (in_array((string) ($cp['classes_locked']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $unlockedClassesCount++;
            }

            if ($isPassed) {
                $passedCount++;
            } else {
                $problemCount++;
            }

            // Col 2: Nilai masuk & kelas dikunci
            $col2Issues = [];
            $lockedNoGrade = (int) ($cp['locked_class_krs_without_grade']['raw'] ?? 0);
            if ($lockedNoGrade > 0) {
                $col2Issues[] = sprintf('%d terkunci tanpa nilai', $lockedNoGrade);
            }
            if (in_array((string) ($cp['krs_graded']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Nilai masuk '.number_format((float) ($cp['krs_graded']['raw'] ?? 0), 0, ',', '.').'%';
            }
            if (in_array((string) ($cp['classes_locked']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                $col2Issues[] = 'Kelas dikunci '.number_format((float) ($cp['classes_locked']['raw'] ?? 0), 0, ',', '.').'%';
            }
            $col2Cell = $col2Issues !== []
                ? ['kind' => 'warn', 'text' => $col2Issues[0], 'extra_chip' => count($col2Issues) > 1 ? '+'.(count($col2Issues) - 1) : null]
                : ['kind' => 'check', 'text' => '', 'extra_chip' => null];

            // Col 3: Data bersih sebelum KHS
            $col3Issues = [];
            $lockMismatch = (int) ($cp['krs_lock_status_mismatch']['raw'] ?? 0);
            $unapprovedGraded = (int) ($cp['unapproved_krs_with_grade']['raw'] ?? 0);
            $inactiveWithCredits = (int) ($cp['inactive_leave_students_with_credits']['raw'] ?? 0);
            if ($lockMismatch > 0) {
                $col3Issues[] = sprintf('%d status kunci beda', $lockMismatch);
            }
            if ($unapprovedGraded > 0) {
                $col3Issues[] = sprintf('%d bernilai tanpa persetujuan', $unapprovedGraded);
            }
            if ($inactiveWithCredits > 0) {
                $col3Issues[] = sprintf('%d Non Aktif/Cuti punya SKS', $inactiveWithCredits);
            }
            $col3Cell = $col3Issues !== []
                ? ['kind' => 'warn', 'text' => $col3Issues[0], 'extra_chip' => count($col3Issues) > 1 ? '+'.(count($col3Issues) - 1) : null]
                : ['kind' => 'check', 'text' => '', 'extra_chip' => null];

            // Col 4: Jadwal, KHS & izin
            $col4Issues = [];
            if ($missingPermDates !== []) {
                $col4Issues[] = implode(', ', $missingPermDates).' tanpa tanggal';
            } elseif (($cp['grading_questionnaire_khs_dated']['state'] ?? 'pass') !== 'pass') {
                $col4Issues[] = 'Input nilai, Kuesioner, KHS tanpa tanggal';
            }
            if (($cp['khs_opened']['state'] ?? 'pass') !== 'pass') {
                $col4Issues[] = 'KHS belum dibuka';
            }
            $col4Cell = $col4Issues !== []
                ? ['kind' => 'warn', 'text' => $col4Issues[0], 'extra_chip' => count($col4Issues) > 1 ? '+'.(count($col4Issues) - 1) : null]
                : ($isNotYetDue
                    ? ['kind' => 'early', 'text' => '', 'extra_chip' => null]
                    : ['kind' => 'check', 'text' => '', 'extra_chip' => null]);

            // Col 5: Mutu nilai
            if ($isNotYetDue) {
                $col5Cell = ['kind' => 'clock', 'text' => '', 'extra_chip' => null];
            } else {
                $col5Issues = [];
                if (($cp['grade_distribution']['state'] ?? 'na') === 'warn') {
                    $col5Issues[] = 'Sebaran nilai kurang wajar';
                }
                if (in_array((string) ($cp['cpl_achievement']['state'] ?? 'na'), ['fail', 'warn'], true)) {
                    $col5Issues[] = 'CPL '.number_format((float) ($cp['cpl_achievement']['raw'] ?? 0), 0, ',', '.').'%';
                }
                $col5Cell = $col5Issues !== []
                    ? ['kind' => 'warn', 'text' => $col5Issues[0], 'extra_chip' => count($col5Issues) > 1 ? '+'.(count($col5Issues) - 1) : null]
                    : (($cp['grade_distribution']['state'] ?? 'na') === 'na' && ($cp['cpl_achievement']['state'] ?? 'na') === 'na'
                        ? ['kind' => 'clock', 'text' => '', 'extra_chip' => null]
                        : ['kind' => 'check', 'text' => '', 'extra_chip' => null]);
            }

            $rowsByProdi[$pid] = [
                'study_program_id' => $pid,
                'program_name' => $program->formatted_name,
                'status' => $status,
                'filter_bucket' => $isPassed ? 'passed' : 'problem',
                'overdue_note' => null,
                'stage3_incomplete_badge' => $lectureStatus === AcademicCycleProdiResult::STATUS_NOT_ACHIEVED,
                'score_display' => ($isNotYetDue || $status === AcademicCycleProdiResult::STATUS_NO_DATA) ? '–' : $score.'%',
                'score_tone' => ($isNotYetDue || $status === AcademicCycleProdiResult::STATUS_NO_DATA) ? 'muted' : ($score >= 80 ? 'success' : ($score >= 55 ? 'warning' : 'danger')),
                'cells' => [$col2Cell, $col3Cell, $col4Cell, $col5Cell],
            ];
        }

        $commonIssues = [];
        if ($missingScheduleCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.grading_dates_missing', [
                'items' => 'Pengisian Nilai, KHS',
                'count' => $missingScheduleCount,
                'total' => $totalProdi,
            ]);
        }
        if ($undatedPermsCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.grading_perms_undated', [
                'items' => 'Input nilai, Kuesioner, KHS',
                'count' => $undatedPermsCount,
                'total' => $totalProdi,
            ]);
        }
        if ($unlockedClassesCount > 0 && $totalProdi > 0) {
            $commonIssues[] = __('academic_cycle.stage_tabs.issues.classes_unlocked', [
                'count' => $unlockedClassesCount,
                'total' => $totalProdi,
            ]);
        }

        return [
            'stage_key' => self::STAGE_GRADING,
            'counts' => [
                'all' => $totalProdi,
                'problem' => $problemCount,
                'passed' => $passedCount,
            ],
            'action_button' => [
                'label' => __('academic_cycle.stage_tabs.buttons.open_grading_tab'),
                'url' => MonitoringPerkuliahanPage::getUrl(['tab' => 'penilaian', 'period_id' => (int) $period->getKey()], panel: 'academic'),
                'unavailable_menu' => null,
            ],
            'deadline_strip' => null,
            'common_issues' => $commonIssues,
            'columns' => $columns,
            'rows_by_prodi' => $rowsByProdi,
            'faculty_groups' => $this->groupStageRowsByFaculty($programs, $rowsByProdi, self::STAGE_GRADING, $resultsByProdi),
        ];
    }

    /**
     * Build SQLite + MySQL safe Eloquent query for the native Filament 5 Stage Table
     * with zero N+1 eager loading and deterministic faculty + study program ordering.
     *
     * @return Builder<AcademicCycleProdiResult>
     */
    public function buildStageTableQuery(
        int $snapshotId,
        string $stageKey,
        string $stageFilter,
        string $unitKey,
        ?int $educationLevelId,
    ): Builder {
        $statusColumn = match ($stageKey) {
            self::STAGE_CURRICULUM => 'academic_cycle_prodi_results.curriculum_status',
            self::STAGE_KRS => 'academic_cycle_prodi_results.krs_status',
            self::STAGE_LECTURE => 'academic_cycle_prodi_results.lecture_status',
            self::STAGE_GRADING => 'academic_cycle_prodi_results.grading_status',
            default => null,
        };

        if ($snapshotId <= 0 || $statusColumn === null) {
            return AcademicCycleProdiResult::query()->whereRaw('1 = 0');
        }

        [$unitType, $unitId] = $this->unitSettingService->parseUnitKey($unitKey);

        $query = AcademicCycleProdiResult::query()
            ->with(['studyProgram.faculty'])
            ->leftJoin('ref_study_programs', 'ref_study_programs.id', '=', 'academic_cycle_prodi_results.study_program_id')
            ->leftJoin('ref_faculties', 'ref_faculties.id', '=', 'ref_study_programs.faculty_id')
            ->select([
                'academic_cycle_prodi_results.*',
                'ref_faculties.name as faculty_group_name',
                'ref_study_programs.name as prodi_sort_name',
            ])
            ->where('academic_cycle_prodi_results.academic_cycle_snapshot_id', $snapshotId)
            ->where('ref_study_programs.is_active', true);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $unitId !== null) {
            $query->where('ref_study_programs.faculty_id', $unitId);
        } elseif ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $unitId !== null) {
            $query->where('academic_cycle_prodi_results.study_program_id', $unitId);
        }

        if ($educationLevelId !== null && Schema::hasTable('ref_education_levels')) {
            $level = RefEducationLevel::query()->find($educationLevelId);
            if ($level instanceof RefEducationLevel && filled($level->code)) {
                $query->whereRaw('UPPER(ref_study_programs.degree_level) = ?', [strtoupper(trim((string) $level->code))]);
            }
        }

        if ($stageFilter === 'passed') {
            $query->where($statusColumn, AcademicCycleProdiResult::STATUS_PASSED);
        } elseif ($stageFilter === 'problem') {
            $query->where($statusColumn, '!=', AcademicCycleProdiResult::STATUS_PASSED);
        }

        return $query
            ->orderBy('faculty_group_name', 'asc')
            ->orderBy('prodi_sort_name', 'asc');
    }

    /**
     * Render a clean HTML column header for native Filament 5 stage tables with optional
     * mandatory badge ("wajib") and sublabel (e.g. overdue count or schedule hint).
     */
    public function renderStageColumnHeader(
        string $label,
        bool $mandatory = false,
        ?string $sublabel = null,
        string $sublabelTone = 'muted',
        string $align = 'center',
    ): HtmlString {
        $alignItems = $align === 'left' ? 'flex-start' : 'center';
        $parts = [];

        if ($mandatory) {
            $tag = e(__('academic_cycle.stage_tabs.mandatory_tag'));
            $parts[] = '<span style="display: inline-block; padding: 0.05rem 0.4rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 700; line-height: 1.25; background: rgba(220, 38, 38, 0.12); color: #DC2626; text-transform: lowercase; white-space: nowrap;">'.$tag.'</span>';
        }

        $parts[] = '<span style="line-height: 1.3;">'.e($label).'</span>';

        if (filled($sublabel)) {
            $subStyle = $sublabelTone === 'danger'
                ? 'font-size: 0.68rem; font-weight: 600; color: #DC2626; line-height: 1.2;'
                : 'font-size: 0.68rem; font-weight: 500; opacity: 0.65; line-height: 1.2;';
            $parts[] = '<span style="'.$subStyle.'">'.e((string) $sublabel).'</span>';
        }

        return new HtmlString(
            '<span style="display: inline-flex; flex-direction: column; align-items: '.$alignItems.'; gap: 0.2rem; text-align: '.e($align).';">'
            .implode('', $parts)
            .'</span>'
        );
    }

    /**
     * Render a clean HTML Program Studi cell with optional soft-danger Stage 3 incomplete pill.
     */
    public function renderProgramColumnHtml(string $programName, bool $showStage3IncompleteBadge = false): HtmlString
    {
        $html = '<span style="display: inline-flex; flex-wrap: wrap; align-items: center; gap: 0.4rem;">'
            .'<span style="font-weight: 600;">'.e($programName).'</span>';

        if ($showStage3IncompleteBadge) {
            $pill = e(__('academic_cycle.stage_tabs.stage3_incomplete_pill'));
            $html .= '<span style="display: inline-flex; align-items: center; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 600; background: rgba(220, 38, 38, 0.12); color: #DC2626; white-space: nowrap;">'.$pill.'</span>';
        }

        $html .= '</span>';

        return new HtmlString($html);
    }

    /**
     * Render an overdue deadline description beneath the study program name on Tab 3 (Perkuliahan).
     */
    public function renderOverdueDescriptionHtml(?string $overdueNote): ?HtmlString
    {
        if (blank($overdueNote)) {
            return null;
        }

        return new HtmlString(
            '<span style="font-size: 0.72rem; font-weight: 500; color: #DC2626;">'.e((string) $overdueNote).'</span>'
        );
    }

    /**
     * Render a stage checkpoint cell as accessible inline SVG + text + optional "+N" chip.
     *
     * @param  array{kind?: string, text?: string, extra_chip?: ?string}|null  $cell
     */
    public function renderStageCellHtml(?array $cell): HtmlString
    {
        if (! is_array($cell)) {
            return new HtmlString('<span style="opacity: 0.5;">–</span>');
        }

        $kind = (string) ($cell['kind'] ?? 'text');
        $text = (string) ($cell['text'] ?? '');
        $extraChip = $cell['extra_chip'] ?? null;

        $svgWrap = static fn (string $path): string => '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true" style="width: 1rem; height: 1rem; flex-shrink: 0;">'.$path.'</svg>';

        $iconCheck = $svgWrap('<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />');
        $iconWarn = $svgWrap('<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />');
        $iconFail = $svgWrap('<path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />');
        $iconEarly = $svgWrap('<path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />');
        $iconClock = $svgWrap('<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />');
        $iconMuted = $svgWrap('<path stroke-linecap="round" stroke-linejoin="round" d="M15 12H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />');

        $mainHtml = match ($kind) {
            'check' => '<span style="display: inline-flex; align-items: center; gap: 0.25rem; color: #16A34A; font-weight: 600;">'
                .$iconCheck
                .(filled($text) ? '<span>'.e($text).'</span>' : '')
                .'</span>',
            'warn' => '<span style="display: inline-flex; align-items: center; gap: 0.25rem; color: #D97706; font-weight: 600;">'
                .$iconWarn
                .'<span>'.e($text).'</span>'
                .'</span>',
            'fail' => '<span style="display: inline-flex; align-items: center; gap: 0.25rem; color: #DC2626; font-weight: 600;">'
                .$iconFail
                .'<span>'.e($text).'</span>'
                .'</span>',
            'early' => '<span style="display: inline-flex; align-items: center; gap: 0.25rem; color: var(--primary-600); font-weight: 600;">'
                .$iconEarly
                .(filled($text) ? '<span>'.e($text).'</span>' : '')
                .'</span>',
            'clock' => '<span style="display: inline-flex; align-items: center; opacity: 0.55;">'.$iconClock.'</span>',
            'muted_circle' => '<span style="display: inline-flex; align-items: center; opacity: 0.45;">'.$iconMuted.'</span>',
            default => '<span style="opacity: 0.85;">'.e($text !== '' ? $text : '–').'</span>',
        };

        $chipHtml = filled($extraChip)
            ? '<span style="display: inline-flex; align-items: center; padding: 0.05rem 0.35rem; border-radius: 9999px; font-size: 0.68rem; font-weight: 700; background: rgba(128, 128, 128, 0.16); white-space: nowrap;">'.e((string) $extraChip).'</span>'
            : '';

        return new HtmlString(
            '<span style="display: inline-flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 0.3rem;">'
            .$mainHtml
            .$chipHtml
            .'</span>'
        );
    }

    /**
     * Derive a concise faculty status summary label from a filtered list of stage rows.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    public function summarizeFilteredFacultyStatus(array $rows): string
    {
        $notAchieved = 0;
        $needsAttention = 0;

        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if (in_array($status, [AcademicCycleProdiResult::STATUS_NOT_ACHIEVED, AcademicCycleProdiResult::STATUS_BLOCKED], true)) {
                $notAchieved++;
            } elseif ($status === AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION) {
                $needsAttention++;
            }
        }

        if ($notAchieved > 0) {
            return __('academic_cycle.stage_tabs.faculty_not_achieved', ['count' => $notAchieved]);
        }

        if ($needsAttention > 0) {
            return __('academic_cycle.stage_tabs.faculty_needs_attention', ['count' => $needsAttention]);
        }

        return __('academic_cycle.stage_tabs.faculty_all_passed');
    }

    /**
     * Group stage rows by Faculty with collapsible summary headers (zero @php in Blade).
     *
     * @param  Collection<int, StudyProgram>  $programs
     * @param  array<int, array<string, mixed>>  $rowsByProdi
     * @param  array<int, array<string, mixed>>  $resultsByProdi
     * @return list<array<string, mixed>>
     */
    public function groupStageRowsByFaculty(
        Collection $programs,
        array $rowsByProdi,
        string $stageKey,
        array $resultsByProdi,
    ): array {
        $groups = [];
        foreach ($programs as $program) {
            $pid = (int) $program->getKey();
            if (! isset($rowsByProdi[$pid])) {
                continue;
            }
            $fid = (int) ($program->faculty_id ?? 0);
            $fname = strtoupper((string) ($program->faculty?->name ?? __('academic_cycle.report.no_faculty')));
            if (! isset($groups[$fid])) {
                $groups[$fid] = [
                    'faculty_id' => $fid,
                    'faculty_name' => $fname,
                    'rows' => [],
                    'not_achieved' => 0,
                    'needs_attention' => 0,
                    'early_findings' => 0,
                ];
            }

            $row = $rowsByProdi[$pid];
            $groups[$fid]['rows'][] = $row;

            $st = (string) ($row['status'] ?? '');
            if (in_array($st, [AcademicCycleProdiResult::STATUS_NOT_ACHIEVED, AcademicCycleProdiResult::STATUS_BLOCKED], true)) {
                $groups[$fid]['not_achieved']++;
            } elseif ($st === AcademicCycleProdiResult::STATUS_NEEDS_ATTENTION) {
                $groups[$fid]['needs_attention']++;
            }

            foreach ((array) ($resultsByProdi[$pid]['checkpoints'][$stageKey] ?? []) as $cp) {
                if (in_array((string) ($cp['state'] ?? ''), ['fail', 'warn'], true)) {
                    $groups[$fid]['early_findings']++;
                }
            }
        }

        $result = [];
        foreach ($groups as $g) {
            $count = count($g['rows']);
            if ($g['not_achieved'] > 0) {
                $statusSummary = __('academic_cycle.stage_tabs.faculty_not_achieved', ['count' => $g['not_achieved']]);
            } elseif ($g['needs_attention'] > 0) {
                $statusSummary = __('academic_cycle.stage_tabs.faculty_needs_attention', ['count' => $g['needs_attention']]);
            } elseif ($g['early_findings'] > 0) {
                $statusSummary = __('academic_cycle.stage_tabs.faculty_early_findings', ['count' => $g['early_findings']]);
            } else {
                $statusSummary = __('academic_cycle.stage_tabs.faculty_all_passed');
            }

            $result[] = [
                'faculty_id' => $g['faculty_id'],
                'faculty_name' => $g['faculty_name'],
                'prodi_count' => $count,
                'prodi_count_label' => __('academic_cycle.stage_tabs.faculty_prodi_count', ['count' => $count]),
                'status_summary' => $statusSummary,
                'rows' => $g['rows'],
            ];
        }

        return $result;
    }

    /**
     * Build the exact 4-row semester deadline reference table for Lampiran B and Tab 3's deadline modal.
     *
     * @return list<array{deadline: string, stage: string, date_label: string, notes: string}>
     */
    public function buildAppendixBDeadlines(?AcademicPeriod $period): array
    {
        $locale = app()->getLocale();
        $dates = $period instanceof AcademicPeriod ? $this->resolveSemesterWindowDates($period) : null;

        $lectureStart = $period?->lecture_start_date
            ?? ($dates['stages'][self::STAGE_LECTURE]['start'] ?? null);
        $utsStart = $period?->midterm_start_date
            ?? ($lectureStart !== null ? $lectureStart->copy()->addDays(56) : null);
        $uasStart = $period?->final_exam_start_date
            ?? ($dates !== null ? $dates['stages'][self::STAGE_LECTURE]['end']->copy()->subDays(14) : null);
        $lectureEnd = $period?->lecture_end_date
            ?? ($dates['stages'][self::STAGE_LECTURE]['end'] ?? null);

        $fmt = static fn (?Carbon $d): string => $d instanceof Carbon
            ? $d->locale($locale)->translatedFormat('j F Y')
            : '-';

        $stageLecture = __('academic_cycle.stages.perkuliahan');

        return [
            [
                'deadline' => __('academic_cycle.report.appendix_b.rows.lecture_start'),
                'stage' => $stageLecture,
                'date_label' => $fmt($lectureStart),
                'notes' => __('academic_cycle.report.appendix_b.rows.lecture_start_note'),
            ],
            [
                'deadline' => __('academic_cycle.report.appendix_b.rows.uts_start'),
                'stage' => $stageLecture,
                'date_label' => $fmt($utsStart),
                'notes' => __('academic_cycle.report.appendix_b.rows.uts_start_note'),
            ],
            [
                'deadline' => __('academic_cycle.report.appendix_b.rows.uas_start'),
                'stage' => $stageLecture,
                'date_label' => $fmt($uasStart),
                'notes' => __('academic_cycle.report.appendix_b.rows.uas_start_note'),
            ],
            [
                'deadline' => __('academic_cycle.report.appendix_b.rows.lecture_end'),
                'stage' => $stageLecture,
                'date_label' => $fmt($lectureEnd),
                'notes' => __('academic_cycle.report.appendix_b.rows.lecture_end_note'),
            ],
        ];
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
                'label' => $d['label'].($d['mandatory'] ? ' *' : ''),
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
