<?php

namespace App\Services\Academic;

use App\Enums\SemesterType;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Enums\StudyPlanStatus;
use App\Filament\Academic\Pages\AcademicAdvisorPage;
use App\Filament\Academic\Pages\Monitoring\ClassProjectionPage;
use App\Filament\Academic\Pages\StudyProgramSettings\ListStudyProgramSettings;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\ClassProjectionItem;
use App\Models\Academic\ClassProjectionSnapshot;
use App\Models\Academic\CoursePrerequisite;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyPlan;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;
use Throwable;

/**
 * Projection calculation, snapshot persistence, native Filament 5 Table query,
 * modal payload, and A4 portrait/landscape printable report service for
 * SIM Akademik (/academic) Proyeksi Kelas (/academic/proyeksikelas).
 *
 * All methods are public, guard optional tables/columns with Schema::hasTable/hasColumn
 * for SQLite + MySQL parity, and produce 100% Blade-ready arrays (zero @php in Blade).
 */
class ClassProjectionService
{
    public function __construct(
        public readonly KrsPreparationMonitoringService $krsService,
    ) {}

    /**
     * Exact 1 sequential refresh step label for the Perbarui Data Proyeksi Kelas modal.
     *
     * @return list<string>
     */
    public static function refreshSteps(): array
    {
        return [
            __('class_projection.refresh_modal.steps.0'),
        ];
    }

    /**
     * Build selectable academic period options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->krsService->getAcademicPeriodOptions();
    }

    /**
     * Resolve default academic period ID (active regular first, else latest).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->krsService->resolveDefaultAcademicPeriodId();
    }

    /**
     * Build selectable study program options respecting unit scope.
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return [];
        }

        $programs = StudyProgram::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $options = [];
        foreach ($programs as $prodi) {
            $options[(int) $prodi->getKey()] = $this->krsService->formatProgramLabel($prodi);
        }

        return $options;
    }

    /**
     * Build distinct curriculum year options ordered descending, formatted e.g. "2026 (mulai 20261)".
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = [];

        if (Schema::hasTable('study_program_curricula')) {
            $fromProdi = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $v): string => trim((string) $v))
                ->filter()
                ->all();
            foreach ($fromProdi as $y) {
                $years[$y] = $y;
            }
        }

        $startPeriodByYear = [];
        if (Schema::hasTable('ref_curriculum_years')) {
            $refYears = RefCurriculumYear::query()
                ->with('effectiveAcademicPeriod')
                ->orderByDesc('year')
                ->get();

            foreach ($refYears as $ry) {
                $y = trim((string) $ry->year);
                if ($y === '') {
                    continue;
                }
                $years[$y] = $y;
                $code = $ry->effectiveAcademicPeriod?->code;
                if (filled($code)) {
                    $startPeriodByYear[$y] = (string) $code;
                }
            }
        }

        if ($years === []) {
            $years['2026'] = '2026';
        }

        krsort($years, SORT_NATURAL);

        $options = [];
        foreach ($years as $y) {
            $options[$y] = isset($startPeriodByYear[$y])
                ? __('class_projection.filters.curriculum_year_with_start', [
                    'year' => $y,
                    'period' => $startPeriodByYear[$y],
                ])
                : $y;
        }

        return $options;
    }

    /**
     * Resolve default curriculum year (latest matching from study_program_curricula, fallback '2026').
     */
    public function resolveDefaultCurriculumYear(int $academicPeriodId): string
    {
        if (Schema::hasTable('study_program_curricula')) {
            $latest = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->orderByDesc('curriculum_year')
                ->value('curriculum_year');

            if (filled($latest)) {
                return trim((string) $latest);
            }
        }

        if (Schema::hasTable('ref_curriculum_years')) {
            $latestRef = RefCurriculumYear::query()
                ->orderByDesc('year')
                ->value('year');

            if (filled($latestRef)) {
                return trim((string) $latestRef);
            }
        }

        return '2026';
    }

    /**
     * Build selectable cohort year (Angkatan) options ordered descending from active students.
     *
     * @return array<string, string>
     */
    public function getCohortYearOptions(): array
    {
        if (! Schema::hasTable('academic_students')) {
            return [];
        }

        $years = [];
        if (Schema::hasColumn('academic_students', 'cohort_year')) {
            $fromCohort = Student::query()
                ->withoutUnitScope()
                ->whereNotNull('cohort_year')
                ->distinct()
                ->orderByDesc('cohort_year')
                ->pluck('cohort_year')
                ->all();
            foreach ($fromCohort as $y) {
                $str = trim((string) $y);
                if ($str !== '') {
                    $years[$str] = $str;
                }
            }
        }

        if ($years === [] && Schema::hasColumn('academic_students', 'entry_period_code')) {
            $fromEntry = Student::query()
                ->withoutUnitScope()
                ->whereNotNull('entry_period_code')
                ->distinct()
                ->pluck('entry_period_code')
                ->all();
            foreach ($fromEntry as $code) {
                $y = substr(trim((string) $code), 0, 4);
                if (ctype_digit($y)) {
                    $years[$y] = $y;
                }
            }
        }

        krsort($years, SORT_NATURAL);

        return $years;
    }

    /**
     * Build selectable study system (Sistem Kuliah) options from ref_learning_systems.
     *
     * @return array<int, string>
     */
    public function getLearningSystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->map(static fn (mixed $v): string => (string) $v)
            ->all();
    }

    /**
     * Build selectable Class Status options (Kelas Cukup / Kelas Kurang).
     *
     * @return array<string, string>
     */
    public function getStatusOptions(): array
    {
        return [
            ClassProjectionItem::STATUS_SUFFICIENT => __('class_projection.statuses.sufficient'),
            ClassProjectionItem::STATUS_SHORTAGE => __('class_projection.statuses.shortage'),
        ];
    }

    /**
     * Retrieve the latest persisted ClassProjectionSnapshot for a (period, curriculumYear) pair.
     */
    public function getSnapshot(int $academicPeriodId, string $curriculumYear): ?ClassProjectionSnapshot
    {
        if ($academicPeriodId <= 0 || trim($curriculumYear) === '' || ! Schema::hasTable('class_projection_snapshots')) {
            return null;
        }

        return ClassProjectionSnapshot::query()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->where('curriculum_year', trim($curriculumYear))
            ->first();
    }

    /**
     * Compute real class demand projections & student KRS readiness and store them atomically.
     */
    public function computeAndStoreSnapshot(
        int $academicPeriodId,
        string $curriculumYear,
        ?int $userId = null,
        ?string $userName = null,
    ): ClassProjectionSnapshot {
        $startedAtMs = (int) round(microtime(true) * 1000);
        $cleanYear = trim($curriculumYear) !== '' ? trim($curriculumYear) : '2026';

        $period = $academicPeriodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;
        $periodCode = $period?->code ?: '-';

        $learningSystemsById = Schema::hasTable('ref_learning_systems')
            ? RefLearningSystem::query()->pluck('name', 'id')->map(static fn (mixed $v): string => (string) $v)->all()
            : [];

        $programs = Schema::hasTable('ref_study_programs')
            ? StudyProgram::query()
                ->withoutUnitScope()
                ->with('faculty')
                ->where('is_active', true)
                ->orderBy('faculty_id')
                ->orderBy('name')
                ->get()
                ->keyBy('id')
            : collect();

        // 1. Unit KRS settings
        $unitSettingsByProdi = [];
        if ($academicPeriodId > 0 && Schema::hasTable('academic_unit_settings')) {
            $settings = AcademicUnitSetting::query()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                ->get();

            foreach ($settings as $setting) {
                $unitSettingsByProdi[(int) $setting->unit_id] = $setting;
            }
        }

        // 2. StudyProgramCurricula & active courses for selected curriculum_year
        $curriculaByProdi = [];
        $curriculumCourseRows = [];
        $allCurriculumCourseIds = [];
        $allCourseIds = [];

        if (
            Schema::hasTable('study_program_curricula')
            && Schema::hasTable('study_program_curriculum_courses')
        ) {
            $curricula = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('curriculum_year', $cleanYear)
                ->with(['activeCourses.course'])
                ->get();

            foreach ($curricula as $curr) {
                $pid = (int) $curr->study_program_id;
                $curriculaByProdi[$pid] = $curr;

                foreach ($curr->activeCourses as $cc) {
                    $course = $cc->course;
                    if ($course === null) {
                        continue;
                    }
                    $ccId = (int) $cc->getKey();
                    $cid = (int) $cc->course_id;
                    $allCurriculumCourseIds[] = $ccId;
                    $allCourseIds[$cid] = $cid;

                    $curriculumCourseRows[] = [
                        'cc_id' => $ccId,
                        'study_program_id' => $pid,
                        'course_id' => $cid,
                        'course_code' => trim((string) $course->code),
                        'course_name' => trim((string) $course->name),
                        'is_mandatory' => (bool) $cc->is_mandatory,
                        'semester' => max(1, (int) $cc->semester),
                    ];
                }
            }
        }

        // Prerequisites lookup (both curriculum-course level & course-catalog level)
        $prereqsByCcId = [];
        if (
            $allCurriculumCourseIds !== []
            && Schema::hasTable('study_program_curriculum_course_prerequisites')
        ) {
            $rows = DB::table('study_program_curriculum_course_prerequisites')
                ->whereIn('study_program_curriculum_course_id', $allCurriculumCourseIds)
                ->get(['study_program_curriculum_course_id', 'prerequisite_course_id', 'requirement_type']);

            foreach ($rows as $row) {
                $reqType = (string) ($row->requirement_type ?? 'passed');
                if ($reqType === 'concurrent') {
                    continue;
                }
                $prereqsByCcId[(int) $row->study_program_curriculum_course_id][] = (int) $row->prerequisite_course_id;
            }
        }

        $prereqsByCourseId = [];
        if (
            $allCourseIds !== []
            && Schema::hasTable('academic_course_prerequisites')
        ) {
            $rows = CoursePrerequisite::query()
                ->whereIn('course_id', array_values($allCourseIds))
                ->get(['course_id', 'prerequisite_course_id']);

            foreach ($rows as $row) {
                $prereqsByCourseId[(int) $row->course_id][] = (int) $row->prerequisite_course_id;
            }
        }

        // 3. Active students + AKM + current/prior enrollments
        $activeStudents = [];
        $activeStudentIds = [];

        if (Schema::hasTable('academic_students')) {
            $hasStatusCode = Schema::hasColumn('academic_students', 'status_code');
            $hasCurrYear = Schema::hasColumn('academic_students', 'curriculum_year');
            $hasCohortYear = Schema::hasColumn('academic_students', 'cohort_year');
            $hasEntryPeriodCode = Schema::hasColumn('academic_students', 'entry_period_code');
            $hasCurrentSem = Schema::hasColumn('academic_students', 'current_semester');
            $hasLecSysId = Schema::hasColumn('academic_students', 'lecture_system_id');
            $hasLearningSys = Schema::hasColumn('academic_students', 'learning_system');
            $hasAdvLec = Schema::hasColumn('academic_students', 'advisor_lecturer_id');
            $hasAcadAdv = Schema::hasColumn('academic_students', 'academic_advisor_id');

            $cols = ['id', 'study_program_id', 'status'];
            foreach ([
                'status_code' => $hasStatusCode,
                'curriculum_year' => $hasCurrYear,
                'cohort_year' => $hasCohortYear,
                'entry_period_code' => $hasEntryPeriodCode,
                'current_semester' => $hasCurrentSem,
                'lecture_system_id' => $hasLecSysId,
                'learning_system' => $hasLearningSys,
                'advisor_lecturer_id' => $hasAdvLec,
                'academic_advisor_id' => $hasAcadAdv,
            ] as $col => $exists) {
                if ($exists) {
                    $cols[] = $col;
                }
            }

            $allStudents = Student::query()->withoutUnitScope()->get($cols);
            foreach ($allStudents as $st) {
                $stVal = $this->krsService->unwrapEnumValue($st->status);
                $stCode = $hasStatusCode ? $this->krsService->unwrapEnumValue($st->status_code) : null;
                $isActive = $stVal === StudentStatus::Active->value
                    || $stCode === StudentStatusCode::Active->value;

                if (! $isActive) {
                    continue;
                }

                $sid = (int) $st->getKey();
                $stCurrYear = $hasCurrYear ? trim((string) ($st->curriculum_year ?? '')) : '';
                if ($stCurrYear !== '' && $stCurrYear !== $cleanYear) {
                    continue;
                }

                $cohort = '';
                if ($hasCohortYear && filled($st->cohort_year)) {
                    $cohort = (string) $st->cohort_year;
                } elseif ($hasEntryPeriodCode && filled($st->entry_period_code)) {
                    $cohort = substr(trim((string) $st->entry_period_code), 0, 4);
                }

                $sysId = $hasLecSysId && $st->lecture_system_id !== null ? (int) $st->lecture_system_id : null;
                $sysName = $sysId !== null ? (string) ($learningSystemsById[$sysId] ?? '') : '';
                if ($sysName === '' && $hasLearningSys && filled($st->learning_system)) {
                    $sysName = trim((string) $st->learning_system);
                }

                $activeStudents[$sid] = [
                    'id' => $sid,
                    'study_program_id' => (int) $st->study_program_id,
                    'cohort_year' => $cohort,
                    'current_semester' => $hasCurrentSem && (int) ($st->current_semester ?? 0) > 0
                        ? (int) $st->current_semester
                        : 1,
                    'lecture_system_id' => $sysId,
                    'study_system' => $sysName,
                    'advisor_lecturer_id' => $hasAdvLec ? $st->advisor_lecturer_id : null,
                    'academic_advisor_id' => $hasAcadAdv ? $st->academic_advisor_id : null,
                ];
                $activeStudentIds[] = $sid;
            }
        }

        // Current period AKM
        $akmByStudent = [];
        if ($academicPeriodId > 0 && $activeStudentIds !== [] && Schema::hasTable('student_semester_statuses')) {
            $akmRows = StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->whereIn('student_id', $activeStudentIds)
                ->get();

            foreach ($akmRows as $akm) {
                $akmByStudent[(int) $akm->student_id] = $akm;
            }
        }

        // Current period StudyPlans
        $studyPlanByStudent = [];
        if ($academicPeriodId > 0 && $activeStudentIds !== [] && Schema::hasTable('academic_study_plans')) {
            $plans = StudyPlan::query()
                ->where('academic_period_id', $academicPeriodId)
                ->whereIn('student_id', $activeStudentIds)
                ->get(['student_id', 'status']);

            foreach ($plans as $plan) {
                $studyPlanByStudent[(int) $plan->student_id] = $this->krsService->unwrapEnumValue($plan->status);
            }
        }

        // 4. Current period LectureClasses + enrollments + prior passed courses
        $classesByCourseCode = [];
        $classesByCourseId = [];
        $currentClassIds = [];
        $classCourseMap = [];

        if ($academicPeriodId > 0 && Schema::hasTable('lecture_classes')) {
            $hasCapacity = Schema::hasColumn('lecture_classes', 'capacity');
            $hasLecSys = Schema::hasColumn('lecture_classes', 'lecture_system_id');
            $hasDistProdi = Schema::hasTable('lecture_class_study_programs');
            $hasDistSys = Schema::hasTable('lecture_class_lecture_systems');

            $classes = LectureClass::query()
                ->withoutUnitScope()
                ->with('course')
                ->where('ref_academic_period_id', $academicPeriodId)
                ->get();

            $currentClassIds = $classes->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            $distProdiByClass = [];
            if ($hasDistProdi && $currentClassIds !== []) {
                $pivots = DB::table('lecture_class_study_programs')
                    ->whereIn('lecture_class_id', $currentClassIds)
                    ->get(['lecture_class_id', 'study_program_id']);
                foreach ($pivots as $p) {
                    $distProdiByClass[(int) $p->lecture_class_id][] = (int) $p->study_program_id;
                }
            }

            $distSysByClass = [];
            if ($hasDistSys && $currentClassIds !== []) {
                $pivots = DB::table('lecture_class_lecture_systems')
                    ->whereIn('lecture_class_id', $currentClassIds)
                    ->get(['lecture_class_id', 'lecture_system_id']);
                foreach ($pivots as $p) {
                    $distSysByClass[(int) $p->lecture_class_id][] = (int) $p->lecture_system_id;
                }
            }

            foreach ($classes as $cls) {
                $cid = (int) $cls->getKey();
                $courseId = (int) $cls->course_id;
                $courseCode = strtoupper(trim((string) ($cls->course?->code ?? '')));
                $prodiIds = array_values(array_unique(array_merge(
                    [(int) $cls->study_program_id],
                    $distProdiByClass[$cid] ?? [],
                )));
                $sysIds = $distSysByClass[$cid] ?? [];
                if ($hasLecSys && $cls->lecture_system_id !== null) {
                    $sysIds[] = (int) $cls->lecture_system_id;
                }
                $sysIds = array_values(array_unique($sysIds));

                $entry = [
                    'id' => $cid,
                    'course_id' => $courseId,
                    'course_code' => $courseCode,
                    'owner_study_program_id' => (int) $cls->study_program_id,
                    'name' => trim((string) $cls->name),
                    'capacity' => $hasCapacity ? max(0, (int) ($cls->capacity ?? 0)) : 0,
                    'study_program_ids' => $prodiIds,
                    'lecture_system_ids' => $sysIds,
                ];

                $classCourseMap[$cid] = ['course_id' => $courseId, 'course_code' => $courseCode];
                $classesByCourseId[$courseId][$cid] = $entry;
                if ($courseCode !== '') {
                    $classesByCourseCode[$courseCode][$cid] = $entry;
                }
            }
        }

        // Enrollments in current period (for krs_taken_count, retake_count, krs_filled/approved)
        $enrolledCurrentByStudent = [];
        $enrolledCurrentByCourseAndStudent = [];
        $retakeByCourseAndStudent = [];
        $passedCoursesByStudent = [];

        if ($activeStudentIds !== [] && Schema::hasTable('lecture_class_enrollments')) {
            $hasKrsStatus = Schema::hasColumn('lecture_class_enrollments', 'krs_status');
            $hasIsRetake = Schema::hasColumn('lecture_class_enrollments', 'is_retake');
            $hasIsPassed = Schema::hasColumn('lecture_class_enrollments', 'is_passed');

            if ($currentClassIds !== []) {
                $currCols = ['lecture_class_id', 'student_id'];
                if ($hasKrsStatus) {
                    $currCols[] = 'krs_status';
                }
                if ($hasIsRetake) {
                    $currCols[] = 'is_retake';
                }

                $currEnrolls = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', $currentClassIds)
                    ->whereIn('student_id', $activeStudentIds)
                    ->get($currCols);

                foreach ($currEnrolls as $enr) {
                    $sid = (int) $enr->student_id;
                    $cid = (int) $enr->lecture_class_id;
                    $stVal = $hasKrsStatus
                        ? (string) ($this->krsService->unwrapEnumValue($enr->krs_status) ?: LectureClassEnrollment::KRS_STATUS_APPROVED)
                        : LectureClassEnrollment::KRS_STATUS_APPROVED;

                    if (! isset($enrolledCurrentByStudent[$sid]) || $stVal === LectureClassEnrollment::KRS_STATUS_APPROVED) {
                        $enrolledCurrentByStudent[$sid] = $stVal;
                    }

                    $meta = $classCourseMap[$cid] ?? null;
                    if ($meta !== null) {
                        $courseKey = $meta['course_code'] !== '' ? $meta['course_code'] : 'ID:'.$meta['course_id'];
                        $enrolledCurrentByCourseAndStudent[$courseKey][$sid] = true;
                        if ($hasIsRetake && (bool) $enr->is_retake) {
                            $retakeByCourseAndStudent[$courseKey][$sid] = true;
                        }
                    }
                }
            }

            // Historical passed courses for prerequisite checking
            if ($hasIsPassed && Schema::hasTable('lecture_classes')) {
                $passedRows = DB::table('lecture_class_enrollments as lce')
                    ->join('lecture_classes as lc', 'lc.id', '=', 'lce.lecture_class_id')
                    ->whereIn('lce.student_id', $activeStudentIds)
                    ->where('lce.is_passed', true)
                    ->where('lc.ref_academic_period_id', '!=', $academicPeriodId)
                    ->get(['lce.student_id', 'lc.course_id']);

                foreach ($passedRows as $pr) {
                    $passedCoursesByStudent[(int) $pr->student_id][(int) $pr->course_id] = true;
                }
            }
        }

        // 5. Evaluate student readiness flags & map students by (study_program_id, target_semester)
        $studentsByProdiAndSem = [];
        $studentReadinessMap = [];
        $projectedStudentsByProdi = [];
        $uniqueProjectedStudentIds = [];
        $uniquePrereqBlockedIds = [];

        foreach ($activeStudents as $sid => $st) {
            /** @var StudentSemesterStatus|null $akm */
            $akm = $akmByStudent[$sid] ?? null;
            $hasAkm = $akm instanceof StudentSemesterStatus;
            $targetSem = ($hasAkm && (int) $akm->semester_number > 0)
                ? (int) $akm->semester_number
                : (int) $st['current_semester'];

            $hasAdvisor = ($hasAkm && ($akm->advisor_employee_id !== null || $akm->academic_advisor_id !== null))
                || $st['advisor_lecturer_id'] !== null
                || $st['academic_advisor_id'] !== null;

            $isAcademicBlocked = $hasAkm && ((bool) $akm->is_held_academic || (bool) $akm->is_exceeding_study_limit);

            // Payment is explicitly NOT required for KRS readiness
            $isReady = $hasAkm && $hasAdvisor && ! $isAcademicBlocked;

            $planStatus = $studyPlanByStudent[$sid] ?? null;
            $enrollStatus = $enrolledCurrentByStudent[$sid] ?? null;

            $krsApproved = ($hasAkm && ((bool) $akm->is_krs_approved || $akm->krs_status === StudentSemesterStatus::KRS_APPROVED))
                || $planStatus === StudyPlanStatus::Approved->value
                || $enrollStatus === LectureClassEnrollment::KRS_STATUS_APPROVED;

            $krsFilled = $krsApproved
                || ($hasAkm && ((bool) $akm->is_krs_submitted || (int) $akm->semester_credits > 0))
                || $planStatus !== null
                || $enrollStatus !== null;

            $studentReadinessMap[$sid] = [
                'id' => $sid,
                'study_program_id' => $st['study_program_id'],
                'cohort_year' => $st['cohort_year'],
                'lecture_system_id' => $st['lecture_system_id'],
                'study_system' => $st['study_system'],
                'target_semester' => $targetSem,
                'has_akm' => $hasAkm,
                'has_advisor' => $hasAdvisor,
                'is_academic_blocked' => $isAcademicBlocked,
                'is_ready' => $isReady,
                'krs_filled' => $krsFilled,
                'krs_approved' => $krsApproved,
            ];

            $studentsByProdiAndSem[$st['study_program_id']][$targetSem][] = $sid;
        }

        // 6. Group curriculum courses by (UPPER(course_code), semester) across study programs
        $groupedCourses = [];
        foreach ($curriculumCourseRows as $row) {
            $codeUpper = strtoupper($row['course_code']);
            $key = ($codeUpper !== '' ? $codeUpper : 'ID:'.$row['course_id']).'|'.$row['semester'];

            if (! isset($groupedCourses[$key])) {
                $groupedCourses[$key] = [
                    'course_id' => $row['course_id'],
                    'course_code' => $row['course_code'],
                    'course_name' => $row['course_name'],
                    'is_mandatory' => $row['is_mandatory'],
                    'semester' => $row['semester'],
                    'entries' => [],
                ];
            }
            if ($row['is_mandatory']) {
                $groupedCourses[$key]['is_mandatory'] = true;
            }
            $groupedCourses[$key]['entries'][$row['study_program_id']] = $row;
        }

        // 7. Compute per-course projection items
        $projectionItemsData = [];

        foreach ($groupedCourses as $group) {
            $courseId = (int) $group['course_id'];
            $courseCode = (string) $group['course_code'];
            $courseCodeUpper = strtoupper($courseCode);
            $courseLookupKey = $courseCodeUpper !== '' ? $courseCodeUpper : 'ID:'.$courseId;
            $semester = (int) $group['semester'];
            $entriesByProdi = $group['entries'];
            $prodiIds = array_values(array_map('intval', array_keys($entriesByProdi)));

            // Candidate classes matching this course and at least one participating study program
            $candidateClasses = [];
            foreach (($classesByCourseCode[$courseCodeUpper] ?? []) as $clsId => $cls) {
                if (array_intersect($prodiIds, $cls['study_program_ids']) !== []) {
                    $candidateClasses[$clsId] = $cls;
                }
            }
            foreach ($entriesByProdi as $entry) {
                foreach (($classesByCourseId[(int) $entry['course_id']] ?? []) as $clsId => $cls) {
                    if (array_intersect($prodiIds, $cls['study_program_ids']) !== []) {
                        $candidateClasses[$clsId] = $cls;
                    }
                }
            }

            $classCount = count($candidateClasses);
            $classCapacity = 0;
            $classNamesList = [];
            $studySystemsIdsMap = [];

            foreach ($candidateClasses as $cls) {
                $classCapacity += (int) $cls['capacity'];
                if ($cls['name'] !== '') {
                    $classNamesList[$cls['name']] = $cls['name'];
                }
                foreach ($cls['lecture_system_ids'] as $sysId) {
                    $studySystemsIdsMap[$sysId] = $sysId;
                }
            }
            ksort($classNamesList, SORT_NATURAL);
            $classNamesStr = $classNamesList !== [] ? implode(', ', array_values($classNamesList)) : null;

            // Project students per participating prodi
            $projectedIdsForCourse = [];
            $krsTakenForCourse = [];
            $retakeForCourse = [];
            $cohortYearsMap = [];
            $krsReadyCount = 0;
            $noMatchingClassCount = 0;
            $noAdvisorCount = 0;
            $noAkmCount = 0;
            $blockedAcademicCount = 0;
            $quotaByProdi = [];

            foreach ($entriesByProdi as $pid => $entry) {
                $prereqIds = array_values(array_unique(array_merge(
                    $prereqsByCcId[(int) $entry['cc_id']] ?? [],
                    $prereqsByCourseId[(int) $entry['course_id']] ?? [],
                )));

                $prodiClasses = array_filter(
                    $candidateClasses,
                    static fn (array $cls): bool => in_array((int) $pid, $cls['study_program_ids'], true),
                );
                $prodiClassCount = count($prodiClasses);
                $prodiCapacity = 0;
                $prodiOwnCapacity = 0;
                $prodiHasShared = false;
                $prodiClassNames = [];
                foreach ($prodiClasses as $pc) {
                    $cap = (int) $pc['capacity'];
                    $prodiCapacity += $cap;
                    if ((int) ($pc['owner_study_program_id'] ?? 0) === (int) $pid) {
                        $prodiOwnCapacity += $cap;
                    } else {
                        $prodiHasShared = true;
                    }
                    if ($pc['name'] !== '') {
                        $prodiClassNames[$pc['name']] = $pc['name'];
                    }
                }
                ksort($prodiClassNames, SORT_NATURAL);

                $prodiProjectedCount = 0;
                $prodiKrsTakenCount = 0;

                foreach (($studentsByProdiAndSem[$pid][$semester] ?? []) as $sid) {
                    // Skip if student already passed this course
                    if (isset($passedCoursesByStudent[$sid][(int) $entry['course_id']])) {
                        continue;
                    }

                    // Check prerequisites (students blocked by prereqs are excluded from course student_count)
                    $isPrereqBlocked = false;
                    foreach ($prereqIds as $reqCourseId) {
                        if (! isset($passedCoursesByStudent[$sid][$reqCourseId])) {
                            $isPrereqBlocked = true;
                            break;
                        }
                    }

                    if ($isPrereqBlocked) {
                        $uniquePrereqBlockedIds[$sid] = true;
                        $uniqueProjectedStudentIds[$sid] = true;
                        $projectedStudentsByProdi[$pid][$sid] = true;

                        continue;
                    }

                    $stInfo = $studentReadinessMap[$sid];
                    $projectedIdsForCourse[$sid] = true;
                    $uniqueProjectedStudentIds[$sid] = true;
                    $projectedStudentsByProdi[$pid][$sid] = true;
                    $prodiProjectedCount++;

                    if ($stInfo['cohort_year'] !== '') {
                        $cohortYearsMap[$stInfo['cohort_year']] = $stInfo['cohort_year'];
                    }
                    if ($stInfo['lecture_system_id'] !== null) {
                        $studySystemsIdsMap[(int) $stInfo['lecture_system_id']] = (int) $stInfo['lecture_system_id'];
                    }

                    if (isset($enrolledCurrentByCourseAndStudent[$courseLookupKey][$sid])) {
                        $krsTakenForCourse[$sid] = true;
                        $prodiKrsTakenCount++;
                    }
                    if (isset($retakeByCourseAndStudent[$courseLookupKey][$sid])) {
                        $retakeForCourse[$sid] = true;
                    }

                    if ($stInfo['is_ready']) {
                        $krsReadyCount++;
                    } else {
                        if (! $stInfo['has_akm']) {
                            $noAkmCount++;
                        }
                        if (! $stInfo['has_advisor']) {
                            $noAdvisorCount++;
                        }
                        if ($stInfo['is_academic_blocked']) {
                            $blockedAcademicCount++;
                        }
                    }

                    // Check if student has a matching class (prodi + learning system when specified)
                    $hasMatchingClass = false;
                    foreach ($prodiClasses as $pc) {
                        if (
                            $stInfo['lecture_system_id'] === null
                            || $pc['lecture_system_ids'] === []
                            || in_array((int) $stInfo['lecture_system_id'], $pc['lecture_system_ids'], true)
                        ) {
                            $hasMatchingClass = true;
                            break;
                        }
                    }
                    if (! $hasMatchingClass) {
                        $noMatchingClassCount++;
                    }
                }

                $prodiModel = $programs->get($pid);
                $prodiName = $prodiModel instanceof StudyProgram
                    ? $this->krsService->formatProgramLabel($prodiModel)
                    : ('Prodi #'.$pid);

                $quotaByProdi[] = [
                    'study_program_id' => (int) $pid,
                    'prodi_name' => $prodiName,
                    'semester' => $semester,
                    'students' => $prodiProjectedCount,
                    'krs_taken' => $prodiKrsTakenCount,
                    'usable_classes' => $prodiClassCount,
                    'capacity' => $prodiCapacity,
                    'own_capacity' => $prodiOwnCapacity,
                    'is_shared' => $prodiHasShared,
                    'shortage' => max(0, $prodiProjectedCount - $prodiCapacity),
                    'class_names' => $prodiClassNames !== [] ? implode(', ', array_values($prodiClassNames)) : '-',
                ];
            }

            $studentCount = count($projectedIdsForCourse);
            $krsTakenCount = count($krsTakenForCourse);
            $retakeCount = count($retakeForCourse);

            $avgCapacity = $classCount > 0 ? (int) ceil($classCapacity / $classCount) : null;
            $idealClassCount = ($avgCapacity !== null && $avgCapacity > 0 && $studentCount > 0)
                ? (int) ceil($studentCount / $avgCapacity)
                : null;
            $seatShortage = max(0, $studentCount - $classCapacity);
            $classShortage = $idealClassCount !== null ? max(0, $idealClassCount - $classCount) : 0;
            $status = ($studentCount > $classCapacity || ($classCount === 0 && $studentCount > 0))
                ? ClassProjectionItem::STATUS_SHORTAGE
                : ClassProjectionItem::STATUS_SUFFICIENT;

            $projectionItemsData[] = [
                'course_id' => $courseId,
                'course_code' => $courseCode,
                'course_name' => (string) $group['course_name'],
                'is_mandatory' => (bool) $group['is_mandatory'],
                'semester' => $semester,
                'study_program_ids' => $prodiIds,
                'study_program_count' => count($prodiIds),
                'student_count' => $studentCount,
                'student_breakdown_label' => sprintf('%s: %d', $periodCode, $studentCount),
                'krs_taken_count' => $krsTakenCount,
                'krs_taken_breakdown_label' => sprintf('%s: %d', $periodCode, $krsTakenCount),
                'retake_count' => $retakeCount,
                'class_capacity' => $classCapacity,
                'class_count' => $classCount,
                'avg_capacity' => $avgCapacity,
                'ideal_class_count' => $idealClassCount,
                'seat_shortage' => $seatShortage,
                'class_shortage' => $classShortage,
                'status' => $status,
                'krs_ready_count' => $krsReadyCount,
                'krs_issues' => [
                    'no_matching_class' => $noMatchingClassCount,
                    'no_advisor' => $noAdvisorCount,
                    'no_akm' => $noAkmCount,
                    'blocked_academic' => $blockedAcademicCount,
                ],
                'class_names' => $classNamesStr,
                'quota_by_prodi' => $quotaByProdi,
                'study_systems' => array_values($studySystemsIdsMap),
                'cohort_years' => array_values($cohortYearsMap),
            ];
        }

        // Sort items deterministically by semester ASC, course_code ASC
        usort(
            $projectionItemsData,
            static fn (array $a, array $b): int => ($a['semester'] <=> $b['semester'])
                ?: strcmp($a['course_code'], $b['course_code']),
        );

        // 8. Unique student readiness KPIs (across all projected students; if no courses projected yet, fall back to active students)
        $studentPoolIds = $uniqueProjectedStudentIds !== []
            ? array_keys($uniqueProjectedStudentIds)
            : array_keys($studentReadinessMap);

        $projectedTotal = count($studentPoolIds);
        $readyStudents = 0;
        $noAkmStudents = 0;
        $noAdvisorStudents = 0;
        $blockedAcademicStudents = 0;
        $noAkmOrAdvisorStudents = 0;
        $krsFilledStudents = 0;
        $krsApprovedStudents = 0;

        foreach ($studentPoolIds as $sid) {
            $info = $studentReadinessMap[$sid] ?? null;
            if ($info === null) {
                continue;
            }
            if ($info['is_ready']) {
                $readyStudents++;
            }
            if (! $info['has_akm']) {
                $noAkmStudents++;
            }
            if (! $info['has_advisor']) {
                $noAdvisorStudents++;
            }
            if (! $info['has_akm'] || ! $info['has_advisor']) {
                $noAkmOrAdvisorStudents++;
            }
            if ($info['is_academic_blocked']) {
                $blockedAcademicStudents++;
            }
            if ($info['krs_filled']) {
                $krsFilledStudents++;
            }
            if ($info['krs_approved']) {
                $krsApprovedStudents++;
            }
        }

        $prereqBlockedStudents = count($uniquePrereqBlockedIds);
        $readyPct = $projectedTotal > 0 ? round(($readyStudents / $projectedTotal) * 100.0, 1) : 0.0;

        // 9. Per-prodi readiness rows (5 cols for Kesiapan KRS Mahasiswa & Section 3 report)
        $prodiReadiness = [];
        $closedOrUndatedProdiCount = 0;

        foreach ($programs as $pid => $prodi) {
            /** @var AcademicUnitSetting|null $setting */
            $setting = $unitSettingsByProdi[(int) $pid] ?? null;
            $isOpen = (bool) ($setting?->is_krs_open ?? false);
            $krsStart = AcademicPeriod::formatLocalizedDate($setting?->krs_start_date);
            $krsEnd = AcademicPeriod::formatLocalizedDate($setting?->krs_end_date);
            $valStart = AcademicPeriod::formatLocalizedDate($setting?->krs_validation_start_date);
            $valEnd = AcademicPeriod::formatLocalizedDate($setting?->krs_validation_end_date);

            $hasKrsDates = filled($krsStart) && filled($krsEnd);
            $needsSetup = ! $isOpen || ! $hasKrsDates;
            if ($needsSetup) {
                $closedOrUndatedProdiCount++;
            }

            $prodiStudentCount = isset($projectedStudentsByProdi[$pid])
                ? count($projectedStudentsByProdi[$pid])
                : count(array_filter(
                    $studentReadinessMap,
                    static fn (array $s): bool => (int) $s['study_program_id'] === (int) $pid,
                ));

            $prodiReadiness[] = [
                'study_program_id' => (int) $pid,
                'faculty_name' => filled($prodi->faculty?->name)
                    ? (string) $prodi->faculty->name
                    : __('krs_preparation.table.no_faculty'),
                'prodi_label' => $this->krsService->formatProgramLabel($prodi),
                'students_count' => $prodiStudentCount,
                'krs_is_open' => $isOpen,
                'krs_dates_label' => $hasKrsDates
                    ? sprintf('%s – %s', $krsStart, $krsEnd)
                    : __('class_projection.readiness.not_set'),
                'krs_validation_dates_label' => (filled($valStart) && filled($valEnd))
                    ? sprintf('%s – %s', $valStart, $valEnd)
                    : __('class_projection.readiness.not_set'),
                'needs_krs_setup' => $needsSetup,
            ];
        }

        // 10. Summary narrative payload
        $studentKpis = [
            'projected_students' => $projectedTotal,
            'ready_students' => $readyStudents,
            'ready_pct' => $readyPct,
            'ready_pct_label' => $this->krsService->formatPercent($readyPct),
            'no_akm' => $noAkmStudents,
            'no_advisor' => $noAdvisorStudents,
            'no_akm_or_advisor' => $noAkmOrAdvisorStudents,
            'blocked_academic' => $blockedAcademicStudents,
            'prereq_blocked' => $prereqBlockedStudents,
            'krs_filled' => $krsFilledStudents,
            'krs_approved' => $krsApprovedStudents,
        ];

        $narrative = $this->assembleSummaryPayload(
            periodCode: $periodCode,
            curriculumYear: $cleanYear,
            items: $projectionItemsData,
            studentKpis: $studentKpis,
            closedOrUndatedProdiCount: $closedOrUndatedProdiCount,
        );

        $now = now();
        $durationMs = max(1, (int) round(microtime(true) * 1000) - $startedAtMs);

        if ($userId === null && Auth::user() instanceof User) {
            $userId = (int) Auth::user()->getKey();
        }
        if (blank($userName) && Auth::user() instanceof User) {
            $userName = (string) Auth::user()->name;
        }

        /** @var ClassProjectionSnapshot $snapshot */
        $snapshot = DB::transaction(static function () use (
            $academicPeriodId,
            $cleanYear,
            $now,
            $userId,
            $userName,
            $durationMs,
            $prodiReadiness,
            $narrative,
            $projectionItemsData,
        ): ClassProjectionSnapshot {
            $snap = ClassProjectionSnapshot::query()->updateOrCreate(
                [
                    'ref_academic_period_id' => $academicPeriodId,
                    'curriculum_year' => $cleanYear,
                ],
                [
                    'computed_at' => $now,
                    'computed_by' => $userId,
                    'computed_by_name' => $userName ?: __('class_projection.system_user'),
                    'duration_ms' => $durationMs,
                    'prodi_readiness' => $prodiReadiness,
                    'summary_payload' => $narrative,
                ],
            );

            ClassProjectionItem::query()
                ->where('class_projection_snapshot_id', $snap->getKey())
                ->delete();

            foreach ($projectionItemsData as $itemRow) {
                ClassProjectionItem::query()->create(array_merge(
                    $itemRow,
                    ['class_projection_snapshot_id' => (int) $snap->getKey()],
                ));
            }

            return $snap;
        });

        return $snapshot;
    }

    /**
     * Build SQLite + MySQL safe Eloquent query for the 16-column native Filament 5 Table.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<ClassProjectionItem>
     */
    public function buildTableQuery(array $filters): Builder
    {
        $periodId = (int) ($filters['academic_period_id'] ?? 0);
        $curriculumYear = trim((string) ($filters['curriculum_year'] ?? ''));
        $snapshot = $this->getSnapshot($periodId, $curriculumYear);

        if (! $snapshot instanceof ClassProjectionSnapshot || ! Schema::hasTable('class_projection_items')) {
            return ClassProjectionItem::query()->whereRaw('1 = 0');
        }

        $query = ClassProjectionItem::query()
            ->where('class_projection_snapshot_id', $snapshot->getKey());

        $status = filled($filters['status'] ?? null) ? (string) $filters['status'] : null;
        if ($status !== null) {
            $query->where('status', $status);
        }

        $prodiId = is_numeric($filters['study_program_id'] ?? null) ? (int) $filters['study_program_id'] : null;
        $cohortYear = filled($filters['cohort_year'] ?? null) ? (string) $filters['cohort_year'] : null;
        $learningSystemId = is_numeric($filters['learning_system_id'] ?? null) ? (int) $filters['learning_system_id'] : null;

        // Portable JSON array filtering across SQLite & MySQL
        if ($prodiId !== null || $cohortYear !== null || $learningSystemId !== null) {
            $allItems = ClassProjectionItem::query()
                ->where('class_projection_snapshot_id', $snapshot->getKey())
                ->get(['id', 'study_program_ids', 'cohort_years', 'study_systems']);

            $matchingIds = [];
            foreach ($allItems as $item) {
                if ($prodiId !== null && ! in_array($prodiId, array_map('intval', (array) $item->study_program_ids), true)) {
                    continue;
                }
                if ($cohortYear !== null && ! in_array($cohortYear, array_map('strval', (array) $item->cohort_years), true)) {
                    continue;
                }
                if ($learningSystemId !== null && ! in_array($learningSystemId, array_map('intval', (array) $item->study_systems), true)) {
                    continue;
                }
                $matchingIds[] = (int) $item->getKey();
            }

            if ($matchingIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('id', $matchingIds);
            }
        }

        return $query
            ->orderBy('semester')
            ->orderBy('course_code');
    }

    /**
     * Build page view-model payload for banner, Kesiapan KRS Mahasiswa KPIs, and 5-col prodi table.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildPageViewData(array $filters): array
    {
        $periodId = (int) ($filters['academic_period_id'] ?? 0);
        $curriculumYear = trim((string) ($filters['curriculum_year'] ?? ''));
        $prodiId = is_numeric($filters['study_program_id'] ?? null) ? (int) $filters['study_program_id'] : null;

        $period = $periodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodCode = $period?->code ?: '-';

        $snapshot = $this->getSnapshot($periodId, $curriculumYear);

        if (! $snapshot instanceof ClassProjectionSnapshot) {
            return [
                'has_snapshot' => false,
                'period_code' => $periodCode,
                'data_timestamp' => null,
                'banner_subtitle' => __('class_projection.banner.subtitle_no_snapshot', ['period' => $periodCode]),
                'kpis' => [
                    'projected_students' => 0,
                    'ready_students' => 0,
                    'ready_pct_label' => $this->krsService->formatPercent(0.0),
                    'no_akm' => 0,
                    'no_advisor' => 0,
                    'no_akm_or_advisor' => 0,
                    'blocked_academic' => 0,
                    'prereq_blocked' => 0,
                    'krs_filled' => 0,
                    'krs_approved' => 0,
                ],
                'prodi_rows' => [],
                'closed_krs_prodi_count' => 0,
                'total_courses_count' => 0,
            ];
        }

        $summaryPayload = (array) $snapshot->summary_payload;
        $studentKpis = (array) ($summaryPayload['student_kpis'] ?? []);

        $prodiRows = array_values(array_filter(
            (array) $snapshot->prodi_readiness,
            static fn (array $row): bool => $prodiId === null || (int) ($row['study_program_id'] ?? 0) === $prodiId,
        ));

        $closedCount = count(array_filter(
            $prodiRows,
            static fn (array $row): bool => (bool) ($row['needs_krs_setup'] ?? false),
        ));

        $dataTimestamp = $snapshot->computed_at
            ? $snapshot->computed_at->copy()->locale(app()->getLocale())->translatedFormat('j M Y, H:i')
            : now()->locale(app()->getLocale())->translatedFormat('j M Y, H:i');

        $totalCourses = $this->buildTableQuery($filters)->count();

        return [
            'has_snapshot' => true,
            'period_code' => $periodCode,
            'data_timestamp' => $dataTimestamp,
            'banner_subtitle' => __('class_projection.banner.subtitle_with_snapshot', [
                'period' => $periodCode,
                'timestamp' => $dataTimestamp,
            ]),
            'kpis' => [
                'projected_students' => (int) ($studentKpis['projected_students'] ?? 0),
                'ready_students' => (int) ($studentKpis['ready_students'] ?? 0),
                'ready_pct_label' => (string) ($studentKpis['ready_pct_label'] ?? $this->krsService->formatPercent(0.0)),
                'no_akm' => (int) ($studentKpis['no_akm'] ?? 0),
                'no_advisor' => (int) ($studentKpis['no_advisor'] ?? 0),
                'no_akm_or_advisor' => (int) ($studentKpis['no_akm_or_advisor'] ?? 0),
                'blocked_academic' => (int) ($studentKpis['blocked_academic'] ?? 0),
                'prereq_blocked' => (int) ($studentKpis['prereq_blocked'] ?? 0),
                'krs_filled' => (int) ($studentKpis['krs_filled'] ?? 0),
                'krs_approved' => (int) ($studentKpis['krs_approved'] ?? 0),
            ],
            'prodi_rows' => $prodiRows,
            'closed_krs_prodi_count' => $closedCount,
            'total_courses_count' => $totalCourses,
        ];
    }

    /**
     * Build Ringkasan Proyeksi Kelas modal & A4 portrait summary print payload respecting active filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildSummaryModalData(array $filters): array
    {
        $periodId = (int) ($filters['academic_period_id'] ?? 0);
        $curriculumYear = trim((string) ($filters['curriculum_year'] ?? ''));

        $period = $periodId > 0 && Schema::hasTable('ref_academic_periods')
            ? AcademicPeriod::query()->find($periodId)
            : null;
        $periodCode = $period?->code ?: '-';

        $yearOptions = $this->getCurriculumYearOptions();
        $curriculumLabel = $yearOptions[$curriculumYear] ?? ($curriculumYear !== '' ? $curriculumYear : '-');

        $pageData = $this->buildPageViewData($filters);
        $items = $this->buildTableQuery($filters)
            ->get()
            ->map(static fn (ClassProjectionItem $item): array => $item->toArray())
            ->all();

        $narrative = $this->assembleSummaryPayload(
            periodCode: $periodCode,
            curriculumYear: $curriculumYear !== '' ? $curriculumYear : '-',
            items: $items,
            studentKpis: $pageData['kpis'],
            closedOrUndatedProdiCount: (int) $pageData['closed_krs_prodi_count'],
        );

        $kop = $this->krsService->resolveInstitutionHeader();
        $user = Auth::user();
        $preparedBy = $user instanceof User ? (string) $user->name : __('class_projection.system_user');
        $printedAt = now()->locale(app()->getLocale())->translatedFormat('j M Y, H:i');
        $queryParams = $this->buildFilterQueryParams($filters);

        return [
            'title' => __('class_projection.summary_modal.title'),
            'subtitle' => __('class_projection.summary_modal.subtitle', [
                'period' => $periodCode,
                'curriculum' => $curriculumLabel,
            ]),
            'period_code' => $periodCode,
            'curriculum_label' => $curriculumLabel,
            'scope_label' => $this->formatScopeLabel($filters),
            'data_timestamp' => $pageData['data_timestamp'] ?? __('class_projection.report.meta.no_snapshot'),
            'printed_at' => $printedAt,
            'prepared_by' => $preparedBy,
            'kop' => $kop,
            'report_kpis' => $narrative['report_kpis'],
            'conditions' => $narrative['conditions'],
            'shortage_count' => $narrative['shortage_count'],
            'total_courses_count' => $narrative['total_courses_count'],
            'shortage_heading' => __('class_projection.summary_modal.shortage_heading', [
                'count' => $narrative['shortage_count'],
                'total' => $narrative['total_courses_count'],
            ]),
            'shortage_courses' => $narrative['shortage_courses'],
            'shortage_empty' => __('class_projection.summary_modal.shortage_empty'),
            'recommendations' => $narrative['recommendations'],
            'recommendations_empty' => __('class_projection.summary_modal.recommendations_empty'),
            'copy_text' => $narrative['copy_text'],
            'back_url' => $this->krsService->resolveSafeAcademicUrl(
                static fn (): string => ClassProjectionPage::getUrl($queryParams, panel: 'academic'),
            ) ?? '/academic/proyeksikelas',
            'print_summary_url' => route('academic.monitoring.class-projection.print-summary', $queryParams),
            'footer_prepared_line' => __('class_projection.report.footer_prepared', [
                'user' => $preparedBy,
                'printed_at' => $printedAt,
            ]),
            'footer_source_line' => __('class_projection.report.footer_source', [
                'institution' => $kop['institution_name'],
                'period' => $periodCode,
            ]),
        ];
    }

    /**
     * Build 100% view-ready A4 landscape Laporan Proyeksi Kelas payload (Sections 1-6 + Appendices A & B).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildPrintableReportData(
        array $filters,
        ?int $userId = null,
        ?string $userName = null,
    ): array {
        $summary = $this->buildSummaryModalData($filters);
        $pageData = $this->buildPageViewData($filters);
        $kop = $this->krsService->resolveInstitutionHeader();

        $user = Auth::user();
        $preparedBy = filled($userName)
            ? (string) $userName
            : ($user instanceof User ? (string) $user->name : __('class_projection.system_user'));
        $printedAt = now()->locale(app()->getLocale())->translatedFormat('j M Y, H:i');

        $items = $this->buildTableQuery($filters)->get();
        $rk = (array) $summary['report_kpis'];
        $sk = (array) $pageData['kpis'];

        // Section 1: 6 Executive KPI Cards
        $kpiBoxes = [
            [
                'label' => __('class_projection.report.kpi.projected_courses'),
                'value' => (string) ($rk['total_courses'] ?? 0),
                'accent' => '#0E4D82',
            ],
            [
                'label' => __('class_projection.report.kpi.sufficient_classes'),
                'value' => (string) ($rk['sufficient_courses'] ?? 0),
                'accent' => '#15803D',
            ],
            [
                'label' => __('class_projection.report.kpi.shortage_classes'),
                'value' => (string) ($rk['shortage_courses'] ?? 0),
                'accent' => '#DC2626',
            ],
            [
                'label' => __('class_projection.report.kpi.projected_students'),
                'value' => (string) ($sk['projected_students'] ?? 0),
                'accent' => '#334155',
            ],
            [
                'label' => __('class_projection.report.kpi.ready_krs'),
                'value' => sprintf('%d (%s)', (int) ($sk['ready_students'] ?? 0), (string) ($sk['ready_pct_label'] ?? '0,0%')),
                'accent' => '#15803D',
            ],
            [
                'label' => __('class_projection.report.kpi.no_akm_or_advisor'),
                'value' => (string) ($sk['no_akm_or_advisor'] ?? 0),
                'accent' => '#B45309',
            ],
        ];

        // Section 2: Kesiapan KRS Mahasiswa (exact 7 rows)
        $section2Rows = [
            ['label' => __('class_projection.readiness.kpi_projected'), 'value' => (string) ($sk['projected_students'] ?? 0), 'tone' => 'normal'],
            ['label' => __('class_projection.readiness.kpi_ready'), 'value' => sprintf('%d (%s)', (int) ($sk['ready_students'] ?? 0), (string) ($sk['ready_pct_label'] ?? '0,0%')), 'tone' => 'success'],
            ['label' => __('class_projection.readiness.kpi_no_akm'), 'value' => (string) ($sk['no_akm'] ?? 0), 'tone' => ((int) ($sk['no_akm'] ?? 0) > 0 ? 'warning' : 'normal')],
            ['label' => __('class_projection.readiness.kpi_no_advisor'), 'value' => (string) ($sk['no_advisor'] ?? 0), 'tone' => ((int) ($sk['no_advisor'] ?? 0) > 0 ? 'danger' : 'normal')],
            ['label' => __('class_projection.readiness.kpi_blocked_academic'), 'value' => (string) ($sk['blocked_academic'] ?? 0), 'tone' => ((int) ($sk['blocked_academic'] ?? 0) > 0 ? 'danger' : 'normal')],
            ['label' => __('class_projection.readiness.kpi_prereq_blocked'), 'value' => (string) ($sk['prereq_blocked'] ?? 0), 'tone' => 'normal'],
            ['label' => __('class_projection.readiness.kpi_krs_filled_approved'), 'value' => sprintf('%d / %d', (int) ($sk['krs_filled'] ?? 0), (int) ($sk['krs_approved'] ?? 0)), 'tone' => 'normal'],
        ];

        // Section 3: Setting KRS per Program Studi (faculty-grouped 5-col table)
        $s3ByFaculty = [];
        foreach ($pageData['prodi_rows'] as $pr) {
            $fac = strtoupper((string) ($pr['faculty_name'] ?? __('krs_preparation.table.no_faculty')));
            $s3ByFaculty[$fac][] = [
                'prodi_label' => (string) ($pr['prodi_label'] ?? '-'),
                'students_count' => (int) ($pr['students_count'] ?? 0),
                'krs_is_open' => (bool) ($pr['krs_is_open'] ?? false),
                'krs_status_label' => (bool) ($pr['krs_is_open'] ?? false)
                    ? __('class_projection.readiness.krs_open')
                    : __('class_projection.readiness.krs_closed'),
                'krs_dates_label' => (string) ($pr['krs_dates_label'] ?? '-'),
                'krs_validation_dates_label' => (string) ($pr['krs_validation_dates_label'] ?? '-'),
            ];
        }
        ksort($s3ByFaculty);

        $section3Groups = [];
        foreach ($s3ByFaculty as $fac => $rows) {
            $section3Groups[] = ['faculty' => $fac, 'rows' => $rows];
        }

        // Section 4: Top 20 Mata Kuliah yang Kelasnya Kurang sorted by largest shortage
        $shortageCollection = $items
            ->filter(static fn (ClassProjectionItem $item): bool => $item->status === ClassProjectionItem::STATUS_SHORTAGE)
            ->sortByDesc(static fn (ClassProjectionItem $item): int => ((int) $item->seat_shortage * 1000) + (int) $item->student_count)
            ->values();

        $section4Rows = [];
        foreach ($shortageCollection->take(20) as $idx => $item) {
            $section4Rows[] = [
                'no' => $idx + 1,
                'course_label' => sprintf('%s — %s', $item->course_code, $item->course_name),
                'semester' => (int) $item->semester,
                'prodi_count' => (int) $item->study_program_count,
                'student_count' => (int) $item->student_count,
                'class_capacity' => (int) $item->class_capacity,
                'class_count' => (int) $item->class_count,
                'seat_shortage' => (int) $item->seat_shortage,
                'class_shortage' => (int) $item->class_shortage,
            ];
        }

        // Section 5: Proyeksi per Mata Kuliah (15 cols)
        $section5Rows = [];
        foreach ($items as $idx => $item) {
            $section5Rows[] = [
                'no' => $idx + 1,
                'course_code' => (string) $item->course_code,
                'course_name' => (string) $item->course_name,
                'mandatory_code' => $item->is_mandatory
                    ? __('class_projection.table.mandatory_code')
                    : __('class_projection.table.elective_code'),
                'semester' => (int) $item->semester,
                'prodi_count' => (int) $item->study_program_count,
                'student_count' => (int) $item->student_count,
                'krs_taken_count' => (int) $item->krs_taken_count,
                'retake_label' => (int) $item->retake_count > 0 ? (string) $item->retake_count : '-',
                'class_capacity' => (int) $item->class_capacity,
                'class_count' => (int) $item->class_count,
                'avg_capacity_label' => $item->avg_capacity !== null ? (string) $item->avg_capacity : '-',
                'ideal_class_label' => $item->ideal_class_count !== null ? (string) $item->ideal_class_count : '-',
                'status_label' => $item->status === ClassProjectionItem::STATUS_SHORTAGE
                    ? __('class_projection.statuses.shortage')
                    : __('class_projection.statuses.sufficient'),
                'status_tone' => $item->status === ClassProjectionItem::STATUS_SHORTAGE ? 'danger' : 'success',
                'readiness_label' => __('class_projection.table.ready_ratio', [
                    'ready' => (int) $item->krs_ready_count,
                    'total' => (int) $item->student_count,
                ]),
                'class_names' => filled($item->class_names) ? (string) $item->class_names : '-',
            ];
        }

        // Lampiran A: Kuota per Program Studi (grouped per shortage course, 8 cols)
        $appendixACourses = [];
        foreach ($shortageCollection as $item) {
            $quotaRows = [];
            foreach ((array) $item->quota_by_prodi as $qr) {
                $quotaRows[] = [
                    'prodi_name' => (string) ($qr['prodi_name'] ?? '-'),
                    'semester' => (int) ($qr['semester'] ?? $item->semester),
                    'students' => (int) ($qr['students'] ?? 0),
                    'krs_taken' => (int) ($qr['krs_taken'] ?? 0),
                    'usable_classes' => (int) ($qr['usable_classes'] ?? 0),
                    'capacity' => (int) ($qr['capacity'] ?? 0),
                    'shortage' => (int) ($qr['shortage'] ?? 0),
                    'class_names' => filled($qr['class_names'] ?? null) ? (string) $qr['class_names'] : '-',
                ];
            }

            if ($quotaRows === []) {
                continue;
            }

            $appendixACourses[] = [
                'heading' => sprintf(
                    '%s — %s (Sem %d · %d mhs · Daya tampung %d · Kurang %d kursi)',
                    $item->course_code,
                    $item->course_name,
                    (int) $item->semester,
                    (int) $item->student_count,
                    (int) $item->class_capacity,
                    (int) $item->seat_shortage,
                ),
                'rows' => $quotaRows,
            ];
        }

        $queryParams = $this->buildFilterQueryParams($filters);

        return [
            'title' => __('class_projection.report.title'),
            'subtitle' => __('class_projection.report.subtitle', [
                'institution' => $kop['institution_name'],
                'period' => $summary['period_code'],
            ]),
            'back_url' => $this->krsService->resolveSafeAcademicUrl(
                static fn (): string => ClassProjectionPage::getUrl($queryParams, panel: 'academic'),
            ) ?? '/academic/proyeksikelas',
            'institution_name' => $kop['institution_name'],
            'institution_address_line' => $kop['institution_address_line'],
            'institution_logo_url' => $kop['institution_logo_url'],
            'period_code' => $summary['period_code'],
            'scope_label' => $summary['scope_label'],
            'data_timestamp' => $summary['data_timestamp'],
            'printed_at' => $printedAt,
            'prepared_by' => $preparedBy,

            'kpi_boxes' => $kpiBoxes,
            'conditions' => $summary['conditions'],
            'shortage_heading' => $summary['shortage_heading'],
            'shortage_courses' => $summary['shortage_courses'],
            'shortage_empty' => $summary['shortage_empty'],
            'recommendations' => $summary['recommendations'],
            'recommendations_empty' => $summary['recommendations_empty'],

            'section2_rows' => $section2Rows,
            'section3_groups' => $section3Groups,
            'closed_krs_prodi_count' => (int) $pageData['closed_krs_prodi_count'],
            'section4_rows' => $section4Rows,
            'section5_rows' => $section5Rows,
            'appendix_a_courses' => $appendixACourses,
            'appendix_b_bullets' => [
                __('class_projection.report.appendix_b_bullets.b1'),
                __('class_projection.report.appendix_b_bullets.b2'),
                __('class_projection.report.appendix_b_bullets.b3'),
            ],
            'footer_prepared_line' => __('class_projection.report.footer_prepared', [
                'user' => $preparedBy,
                'printed_at' => $printedAt,
            ]),
            'footer_source_line' => __('class_projection.report.footer_source', [
                'institution' => $kop['institution_name'],
                'period' => $summary['period_code'],
            ]),
        ];
    }

    /**
     * Assemble dynamic Kondisi umum, Mata kuliah kurang kelas, Saran utama, report KPIs, and clipboard copy text.
     *
     * @param  list<array<string, mixed>>  $items
     * @param  array<string, mixed>  $studentKpis
     * @return array<string, mixed>
     */
    public function assembleSummaryPayload(
        string $periodCode,
        string $curriculumYear,
        array $items,
        array $studentKpis,
        int $closedOrUndatedProdiCount,
    ): array {
        $totalCourses = count($items);
        $sufficientCount = 0;
        $shortageItems = [];
        $zeroClassCoursesCount = 0;
        $seatShortageCoursesCount = 0;

        foreach ($items as $it) {
            if ((string) ($it['status'] ?? '') === ClassProjectionItem::STATUS_SHORTAGE) {
                $shortageItems[] = $it;
                if ((int) ($it['class_count'] ?? 0) === 0) {
                    $zeroClassCoursesCount++;
                } else {
                    $seatShortageCoursesCount++;
                }
            } else {
                $sufficientCount++;
            }
        }

        usort(
            $shortageItems,
            static fn (array $a, array $b): int => ((int) ($b['seat_shortage'] ?? 0) <=> (int) ($a['seat_shortage'] ?? 0))
                ?: ((int) ($b['student_count'] ?? 0) <=> (int) ($a['student_count'] ?? 0))
                ?: strcmp((string) ($a['course_code'] ?? ''), (string) ($b['course_code'] ?? '')),
        );

        $shortageLines = [];
        foreach ($shortageItems as $si) {
            if ((int) ($si['class_count'] ?? 0) === 0) {
                $shortageLines[] = __('class_projection.summary_modal.shortage_line_no_class', [
                    'name' => (string) ($si['course_name'] ?? '-'),
                    'code' => (string) ($si['course_code'] ?? '-'),
                    'sem' => (int) ($si['semester'] ?? 1),
                    'students' => (int) ($si['student_count'] ?? 0),
                ]);
            } else {
                $shortageLines[] = __('class_projection.summary_modal.shortage_line_seats', [
                    'name' => (string) ($si['course_name'] ?? '-'),
                    'code' => (string) ($si['course_code'] ?? '-'),
                    'sem' => (int) ($si['semester'] ?? 1),
                    'students' => (int) ($si['student_count'] ?? 0),
                    'seats' => (int) ($si['seat_shortage'] ?? 0),
                ]);
            }
        }

        $projectedStudents = (int) ($studentKpis['projected_students'] ?? 0);
        $readyStudents = (int) ($studentKpis['ready_students'] ?? 0);
        $readyPctLabel = (string) ($studentKpis['ready_pct_label'] ?? $this->krsService->formatPercent(0.0));
        $noAkm = (int) ($studentKpis['no_akm'] ?? 0);
        $noAdvisor = (int) ($studentKpis['no_advisor'] ?? 0);
        $blockedAcademic = (int) ($studentKpis['blocked_academic'] ?? 0);

        $conditions = [
            __('class_projection.summary_modal.cond_1', [
                'total' => $totalCourses,
                'year' => $curriculumYear,
                'sufficient' => $sufficientCount,
                'shortage' => count($shortageItems),
            ]),
            __('class_projection.summary_modal.cond_2', [
                'students' => $projectedStudents,
                'ready' => $readyStudents,
                'pct' => $readyPctLabel,
                'no_akm' => $noAkm,
                'no_advisor' => $noAdvisor,
                'blocked' => $blockedAcademic,
            ]),
            __('class_projection.summary_modal.cond_3', [
                'closed' => $closedOrUndatedProdiCount,
            ]),
        ];

        $recommendations = [];
        if ($zeroClassCoursesCount > 0) {
            $recommendations[] = __('class_projection.summary_modal.rec_open_classes', ['count' => $zeroClassCoursesCount]);
        }
        if ($seatShortageCoursesCount > 0) {
            $recommendations[] = __('class_projection.summary_modal.rec_add_capacity', ['count' => $seatShortageCoursesCount]);
        }
        if ($closedOrUndatedProdiCount > 0) {
            $recommendations[] = __('class_projection.summary_modal.rec_open_krs', ['count' => $closedOrUndatedProdiCount]);
        }
        if ($noAdvisor > 0) {
            $recommendations[] = __('class_projection.summary_modal.rec_assign_advisor', ['count' => $noAdvisor]);
        }
        if ($noAkm > 0) {
            $recommendations[] = __('class_projection.summary_modal.rec_generate_akm', ['count' => $noAkm]);
        }

        $copyLines = [
            __('class_projection.summary_modal.title'),
            __('class_projection.summary_modal.subtitle', ['period' => $periodCode, 'curriculum' => $curriculumYear]),
            '',
            __('class_projection.summary_modal.conditions_heading').':',
        ];
        foreach ($conditions as $c) {
            $copyLines[] = '- '.$c;
        }

        $copyLines[] = '';
        $copyLines[] = __('class_projection.summary_modal.shortage_heading', [
            'count' => count($shortageLines),
            'total' => $totalCourses,
        ]).':';
        if ($shortageLines !== []) {
            foreach ($shortageLines as $idx => $line) {
                $copyLines[] = sprintf('%d. %s', $idx + 1, $line);
            }
        } else {
            $copyLines[] = '- '.__('class_projection.summary_modal.shortage_empty');
        }

        $copyLines[] = '';
        $copyLines[] = __('class_projection.summary_modal.recommendations_heading').':';
        if ($recommendations !== []) {
            foreach ($recommendations as $rec) {
                $copyLines[] = '- '.$rec;
            }
        } else {
            $copyLines[] = '- '.__('class_projection.summary_modal.recommendations_empty');
        }

        return [
            'student_kpis' => $studentKpis,
            'report_kpis' => [
                'total_courses' => $totalCourses,
                'sufficient_courses' => $sufficientCount,
                'shortage_courses' => count($shortageItems),
                'projected_students' => $projectedStudents,
                'ready_students' => $readyStudents,
                'no_akm_or_advisor' => (int) ($studentKpis['no_akm_or_advisor'] ?? 0),
            ],
            'conditions' => $conditions,
            'shortage_count' => count($shortageLines),
            'total_courses_count' => $totalCourses,
            'shortage_courses' => $shortageLines,
            'recommendations' => $recommendations,
            'copy_text' => implode("\n", $copyLines),
        ];
    }

    /**
     * Build view-ready Kuota per Program Studi modal payload for a single ClassProjectionItem.
     *
     * @return array<string, mixed>
     */
    public function buildCourseQuotaModalData(int $projectionItemId): array
    {
        if ($projectionItemId <= 0 || ! Schema::hasTable('class_projection_items')) {
            return ['found' => false];
        }

        $item = ClassProjectionItem::query()
            ->with('snapshot.academicPeriod')
            ->find($projectionItemId);

        if (! $item instanceof ClassProjectionItem) {
            return ['found' => false];
        }

        $periodCode = $item->snapshot?->academicPeriod?->code ?: '-';

        $rows = [];
        $totalStudents = 0;
        $totalKrsTaken = 0;
        $totalUsableClasses = 0;
        $totalOwnCapacity = 0;
        $totalShortage = 0;
        $shortageProdiCount = 0;

        foreach ((array) $item->quota_by_prodi as $qr) {
            $students = (int) ($qr['students'] ?? 0);
            $krsTaken = (int) ($qr['krs_taken'] ?? 0);
            $usableClasses = (int) ($qr['usable_classes'] ?? 0);
            $capacity = (int) ($qr['capacity'] ?? 0);
            $isShared = (bool) ($qr['is_shared'] ?? false);
            $ownCapacity = array_key_exists('own_capacity', $qr)
                ? (int) $qr['own_capacity']
                : ($isShared ? 0 : $capacity);
            $shortage = (int) ($qr['shortage'] ?? max(0, $students - $capacity));

            $totalStudents += $students;
            $totalKrsTaken += $krsTaken;
            $totalUsableClasses += $usableClasses;
            $totalOwnCapacity += $ownCapacity;
            $totalShortage += $shortage;
            if ($shortage > 0) {
                $shortageProdiCount++;
            }

            $rows[] = [
                'prodi_name' => (string) ($qr['prodi_name'] ?? '-'),
                'semester' => (int) ($qr['semester'] ?? $item->semester),
                'students' => $students,
                'krs_taken' => $krsTaken,
                'usable_classes' => $usableClasses,
                'capacity' => $capacity,
                'own_capacity' => $ownCapacity,
                'is_shared' => $isShared,
                'shortage' => $shortage,
                'shortage_label' => $shortage > 0 ? (string) $shortage : '-',
                'class_names' => filled($qr['class_names'] ?? null) ? (string) $qr['class_names'] : '-',
            ];
        }

        $prodiCount = count($rows);
        $hasShortage = $totalShortage > 0;

        return [
            'found' => true,
            'title' => __('class_projection.quota_modal.title'),
            'subtitle' => __('class_projection.quota_modal.subtitle', [
                'code' => $item->course_code,
                'name' => $item->course_name,
                'period' => $periodCode,
            ]),
            'callout_color' => $hasShortage ? 'danger' : 'success',
            'callout_icon' => $hasShortage ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle',
            'callout_message' => $hasShortage
                ? __('class_projection.quota_modal.callout_shortage', [
                    'shortage_prodi' => $shortageProdiCount,
                    'total' => $prodiCount,
                    'shortage_seats' => $totalShortage,
                ])
                : __('class_projection.quota_modal.callout_sufficient', [
                    'total' => $prodiCount,
                ]),
            'rows' => $rows,
            'totals' => [
                'students' => $totalStudents,
                'krs_taken' => $totalKrsTaken,
                'usable_classes' => $totalUsableClasses,
                'capacity' => $totalOwnCapacity,
                'shortage' => $totalShortage,
                'shortage_label' => $totalShortage > 0 ? (string) $totalShortage : '-',
            ],
            'note' => __('class_projection.quota_modal.note'),
        ];
    }

    /**
     * Resolve external shortcut button URLs explicitly using panel: 'academic'.
     *
     * @return array{study_program_setting: ?string, advisor_setting: ?string, lecture_classes: ?string}
     */
    public function buildShortcutUrls(int $academicPeriodId): array
    {
        $periodParams = $academicPeriodId > 0 ? ['period_id' => $academicPeriodId] : [];

        return [
            'study_program_setting' => $this->krsService->resolveSafeAcademicUrl(
                static fn (): string => ListStudyProgramSettings::getUrl([], panel: 'academic'),
            ),
            'advisor_setting' => $this->krsService->resolveSafeAcademicUrl(
                static fn (): string => AcademicAdvisorPage::getUrl($periodParams, panel: 'academic'),
            ),
            'lecture_classes' => $this->krsService->resolveSafeAcademicUrl(
                static fn (): string => LectureClassResource::getUrl('index', [], panel: 'academic'),
            ),
        ];
    }

    /**
     * Render clickable primary badge button for Column 6 (JUMLAH PROGRAM STUDI).
     */
    public function renderProdiCountBadgeHtml(ClassProjectionItem $record): HtmlString
    {
        $count = (int) $record->study_program_count;

        return new HtmlString(
            '<span style="display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.2rem 0.6rem; border-radius: 9999px; border: 1px solid rgba(37, 99, 235, 0.35); background: rgba(37, 99, 235, 0.12); color: #2563EB; font-size: 0.75rem; font-weight: 700; font-variant-numeric: tabular-nums; cursor: pointer;">'
            .'<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>'
            .'<span>'.e((string) $count).'</span>'
            .'</span>'
        );
    }

    /**
     * Render bold count + muted breakdown line for Column 7 (JUMLAH MAHASISWA) and Column 8 (JUMLAH AMBIL KRS).
     */
    public function renderCountWithBreakdownHtml(int $count, ?string $breakdown): HtmlString
    {
        $html = '<div style="display: grid; gap: 0.12rem;">'
            .'<span style="font-weight: 700; font-size: 0.85rem; font-variant-numeric: tabular-nums;">'.e((string) $count).'</span>';

        if (filled($breakdown)) {
            $html .= '<span style="font-size: 0.7rem; opacity: 0.68; font-variant-numeric: tabular-nums; white-space: nowrap;">'.e((string) $breakdown).'</span>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Render Column 15 (KESIAPAN KRS) with ready ratio + concise red issue sub-lines.
     */
    public function renderKrsReadinessCellHtml(ClassProjectionItem $record): HtmlString
    {
        $readyLine = __('class_projection.table.ready_ratio', [
            'ready' => (int) $record->krs_ready_count,
            'total' => (int) $record->student_count,
        ]);

        $issues = (array) $record->krs_issues;
        $issueLines = [];
        if ((int) ($issues['no_matching_class'] ?? 0) > 0) {
            $issueLines[] = __('class_projection.table.issue_no_matching_class', ['count' => (int) $issues['no_matching_class']]);
        }
        if ((int) ($issues['no_advisor'] ?? 0) > 0) {
            $issueLines[] = __('class_projection.table.issue_no_advisor', ['count' => (int) $issues['no_advisor']]);
        }
        if ((int) ($issues['no_akm'] ?? 0) > 0) {
            $issueLines[] = __('class_projection.table.issue_no_akm', ['count' => (int) $issues['no_akm']]);
        }
        if ((int) ($issues['blocked_academic'] ?? 0) > 0) {
            $issueLines[] = __('class_projection.table.issue_blocked_academic', ['count' => (int) $issues['blocked_academic']]);
        }

        $html = '<div style="display: grid; gap: 0.14rem; min-width: 8.5rem;">'
            .'<span style="font-weight: 700; font-size: 0.78rem; font-variant-numeric: tabular-nums;">'.e($readyLine).'</span>';

        foreach ($issueLines as $line) {
            $html .= '<span class="cp-text-danger" style="font-size: 0.7rem; font-weight: 600; line-height: 1.3;">'.e($line).'</span>';
        }

        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Build sanitized query params array for print/navigation URLs.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildFilterQueryParams(array $filters): array
    {
        return array_filter([
            'period_id' => is_numeric($filters['academic_period_id'] ?? null) && (int) $filters['academic_period_id'] > 0
                ? (int) $filters['academic_period_id']
                : null,
            'study_program_id' => is_numeric($filters['study_program_id'] ?? null)
                ? (int) $filters['study_program_id']
                : null,
            'curriculum_year' => filled($filters['curriculum_year'] ?? null)
                ? trim((string) $filters['curriculum_year'])
                : null,
            'cohort_year' => filled($filters['cohort_year'] ?? null)
                ? trim((string) $filters['cohort_year'])
                : null,
            'learning_system_id' => is_numeric($filters['learning_system_id'] ?? null)
                ? (int) $filters['learning_system_id']
                : null,
            'status' => filled($filters['status'] ?? null)
                ? (string) $filters['status']
                : null,
        ], static fn (mixed $v): bool => filled($v));
    }

    /**
     * Format human-readable scope summary for modal & report headers.
     *
     * @param  array<string, mixed>  $filters
     */
    public function formatScopeLabel(array $filters): string
    {
        $parts = [];

        if (is_numeric($filters['study_program_id'] ?? null)) {
            $prodis = $this->getStudyProgramOptions();
            $pid = (int) $filters['study_program_id'];
            if (isset($prodis[$pid])) {
                $parts[] = $prodis[$pid];
            }
        }
        if (filled($filters['curriculum_year'] ?? null)) {
            $parts[] = 'Kurikulum '.trim((string) $filters['curriculum_year']);
        }
        if (filled($filters['cohort_year'] ?? null)) {
            $parts[] = 'Angkatan '.trim((string) $filters['cohort_year']);
        }
        if (is_numeric($filters['learning_system_id'] ?? null)) {
            $systems = $this->getLearningSystemOptions();
            $sid = (int) $filters['learning_system_id'];
            if (isset($systems[$sid])) {
                $parts[] = $systems[$sid];
            }
        }
        if (filled($filters['status'] ?? null)) {
            $statuses = $this->getStatusOptions();
            $st = (string) $filters['status'];
            if (isset($statuses[$st])) {
                $parts[] = $statuses[$st];
            }
        }

        return $parts !== []
            ? implode(' · ', $parts)
            : __('class_projection.summary_modal.scope_all');
    }
}
