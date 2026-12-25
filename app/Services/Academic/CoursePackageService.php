<?php

namespace App\Services\Academic;

use App\Enums\StudentStatusCode;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCurriculumYear;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business service powering SIM Akademik Perkuliahan > Administrasi > Paket Kuliah (set-paket).
 *
 * All helper methods are public for reuse across Filament pages, services, and tests.
 */
class CoursePackageService
{
    public const EXIT_STATUS_CODES = [
        StudentStatusCode::Graduated->value,
        StudentStatusCode::DroppedOut->value,
        StudentStatusCode::Withdrawn->value,
        StudentStatusCode::Discontinued->value,
        StudentStatusCode::Deceased->value,
    ];

    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
        public readonly AcademicAdminReportService $adminReportService,
    ) {}

    /**
     * Academic period dropdown options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->semesterStatusService->getAcademicPeriodOptions();
    }

    /**
     * Resolve default active academic period ID.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->semesterStatusService->resolveDefaultAcademicPeriodId();
    }

    /**
     * Lecture system (Sistem Kuliah) dropdown options.
     *
     * @return array<int, string>
     */
    public function getLectureSystemOptions(): array
    {
        return $this->adminReportService->getLectureSystemOptions();
    }

    /**
     * Resolve default lecture system ID (first available, e.g., Reguler).
     */
    public function resolveDefaultLectureSystemId(): ?int
    {
        $options = $this->getLectureSystemOptions();
        $firstKey = array_key_first($options);

        return $firstKey !== null ? (int) $firstKey : null;
    }

    /**
     * Study program dropdown options formatted as "{degree_level} - {name}".
     *
     * @return array<int, string>
     */
    public function getStudyProgramOptions(): array
    {
        if (! Schema::hasTable('ref_study_programs')) {
            return [];
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (StudyProgram $program): array => [
                (int) $program->getKey() => $program->formatted_name,
            ])
            ->all();
    }

    /**
     * Resolve default study program ID (prefers one with curriculum courses, else first program).
     */
    public function resolveDefaultStudyProgramId(): ?int
    {
        if (Schema::hasTable('study_program_curricula')) {
            $withCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->orderByDesc('curriculum_year')
                ->orderBy('id')
                ->value('study_program_id');

            if ($withCurriculum !== null) {
                return (int) $withCurriculum;
            }
        }

        $options = $this->getStudyProgramOptions();
        $firstKey = array_key_first($options);

        return $firstKey !== null ? (int) $firstKey : null;
    }

    /**
     * Curriculum year dropdown options (descending string keys).
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = collect();

        if (Schema::hasTable('ref_curriculum_years')) {
            $years = $years->merge(
                RefCurriculumYear::query()->orderByDesc('year')->pluck('year'),
            );
        }

        if (Schema::hasTable('study_program_curricula')) {
            $years = $years->merge(
                StudyProgramCurriculum::query()->withoutUnitScope()->distinct()->pluck('curriculum_year'),
            );
        }

        $sorted = $years
            ->map(static fn (mixed $y): string => trim((string) $y))
            ->filter(static fn (string $y): bool => $y !== '')
            ->unique()
            ->sortDesc()
            ->values();

        if ($sorted->isEmpty()) {
            $sorted = collect(['2026', '2025', '2024']);
        }

        $options = [];
        foreach ($sorted as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Resolve default curriculum year for a study program.
     */
    public function resolveDefaultCurriculumYear(?int $studyProgramId = null): string
    {
        if ($studyProgramId !== null && Schema::hasTable('study_program_curricula')) {
            $year = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $studyProgramId)
                ->orderByDesc('curriculum_year')
                ->value('curriculum_year');

            if (filled($year)) {
                return trim((string) $year);
            }
        }

        $options = $this->getCurriculumYearOptions();
        $first = array_key_first($options);

        return $first !== null ? (string) $first : '2026';
    }

    /**
     * Resolve academic period parity ('odd', 'even', or 'all').
     */
    public function resolvePeriodParity(?AcademicPeriod $period): string
    {
        if (! $period instanceof AcademicPeriod) {
            return 'all';
        }

        $code = trim((string) $period->code);
        $lastChar = substr($code, -1);

        if ($lastChar === '1' || (int) $period->semester_type === 1) {
            return 'odd';
        }

        if ($lastChar === '2' || (int) $period->semester_type === 2) {
            return 'even';
        }

        return 'all';
    }

    /**
     * Resolve a student's effective semester number for a target academic period.
     */
    public function resolveStudentSemester(Student $student, AcademicPeriod $period): int
    {
        $akmSemester = StudentSemesterStatus::query()
            ->where('student_id', $student->getKey())
            ->where('ref_academic_period_id', $period->getKey())
            ->value('semester_number');

        if (is_numeric($akmSemester) && (int) $akmSemester > 0) {
            return (int) $akmSemester;
        }

        $entryCode = trim((string) ($student->entry_period_code ?: $student->entryPeriod?->code ?: ''));
        $targetCode = trim((string) $period->code);

        if (
            preg_match('/^(\d{4})([12])/', $entryCode, $entryMatches) === 1
            && preg_match('/^(\d{4})([12])/', $targetCode, $targetMatches) === 1
        ) {
            $entryYear = (int) $entryMatches[1];
            $entryTerm = (int) $entryMatches[2];
            $targetYear = (int) $targetMatches[1];
            $targetTerm = (int) $targetMatches[2];

            $diff = (($targetYear - $entryYear) * 2) + ($targetTerm - $entryTerm) + 1;

            if ($diff >= 1) {
                return $diff;
            }
        }

        return max(1, (int) ($student->current_semester ?: 1));
    }

    /**
     * Query eligible active students for a study program, optional lecture system, and curriculum year.
     *
     * @return Collection<int, Student>
     */
    public function queryEligibleStudentsForScope(
        int $studyProgramId,
        ?int $lectureSystemId,
        string $curriculumYear,
    ): Collection {
        if (! Schema::hasTable('academic_students')) {
            return collect();
        }

        $lectureSystemName = ($lectureSystemId !== null && Schema::hasTable('ref_learning_systems'))
            ? RefLearningSystem::query()->whereKey($lectureSystemId)->value('name')
            : null;

        return Student::query()
            ->withoutUnitScope()
            ->with(['entryPeriod'])
            ->where('study_program_id', $studyProgramId)
            ->where(static function (Builder $q): void {
                $q->whereNull('status_code')
                    ->orWhereNotIn('status_code', self::EXIT_STATUS_CODES);
            })
            ->when($lectureSystemId !== null, static function (Builder $q) use ($lectureSystemId, $lectureSystemName): void {
                $q->where(static function (Builder $inner) use ($lectureSystemId, $lectureSystemName): void {
                    $inner->where('lecture_system_id', $lectureSystemId)
                        ->orWhereNull('lecture_system_id');

                    if (filled($lectureSystemName)) {
                        $inner->orWhere('learning_system', $lectureSystemName);
                    }
                });
            })
            ->when(filled($curriculumYear), static function (Builder $q) use ($curriculumYear): void {
                $q->where(static function (Builder $inner) use ($curriculumYear): void {
                    $inner->where('curriculum_year', $curriculumYear)
                        ->orWhereNull('curriculum_year')
                        ->orWhere('curriculum_year', '');
                });
            })
            ->orderBy('nim')
            ->get();
    }

    /**
     * Query open LectureClass rows matching the package scope for a set of course IDs.
     *
     * @param  list<int>  $courseIds
     * @return Collection<int, LectureClass>
     */
    public function queryOpenClassesForCourses(
        int $periodId,
        int $studyProgramId,
        ?int $lectureSystemId,
        string $curriculumYear,
        array $courseIds,
    ): Collection {
        if ($courseIds === [] || ! Schema::hasTable('lecture_classes')) {
            return collect();
        }

        return LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $periodId)
            ->whereIn('course_id', $courseIds)
            ->where(static function (Builder $q) use ($studyProgramId): void {
                $q->where('study_program_id', $studyProgramId)
                    ->orWhereHas('distributedStudyPrograms', static function (Builder $sub) use ($studyProgramId): void {
                        $sub->where('ref_study_programs.id', $studyProgramId);
                    });
            })
            ->when($lectureSystemId !== null, static function (Builder $q) use ($lectureSystemId): void {
                $q->where(static function (Builder $inner) use ($lectureSystemId): void {
                    $inner->where('lecture_system_id', $lectureSystemId)
                        ->orWhereNull('lecture_system_id')
                        ->orWhereHas('distributedLectureSystems', static function (Builder $sub) use ($lectureSystemId): void {
                            $sub->where('ref_learning_systems.id', $lectureSystemId);
                        });
                });
            })
            ->when(filled($curriculumYear), static function (Builder $q) use ($curriculumYear): void {
                $q->where(static function (Builder $inner) use ($curriculumYear): void {
                    $inner->where('curriculum_year', $curriculumYear)
                        ->orWhereNull('curriculum_year')
                        ->orWhere('curriculum_year', '');
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Build semester-grouped course package matrix for Paket Kuliah.
     *
     * @return array{
     *     has_courses: bool,
     *     period_parity: string,
     *     parity_fallback_used: bool,
     *     semesters: list<array<string, mixed>>
     * }
     */
    public function buildPackageMatrix(
        int $periodId,
        int $studyProgramId,
        ?int $lectureSystemId,
        string $curriculumYear,
    ): array {
        $period = AcademicPeriod::query()->find($periodId);
        $parity = $this->resolvePeriodParity($period);

        if (! $period instanceof AcademicPeriod || ! Schema::hasTable('study_program_curricula')) {
            return [
                'has_courses' => false,
                'period_parity' => $parity,
                'parity_fallback_used' => false,
                'semesters' => [],
            ];
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', trim($curriculumYear))
            ->first();

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return [
                'has_courses' => false,
                'period_parity' => $parity,
                'parity_fallback_used' => false,
                'semesters' => [],
            ];
        }

        $allCurriculumCourses = StudyProgramCurriculumCourse::query()
            ->with('course')
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('is_active', true)
            ->orderBy('semester')
            ->orderBy('id')
            ->get()
            ->filter(static fn (StudyProgramCurriculumCourse $item): bool => $item->course !== null)
            ->values();

        if ($allCurriculumCourses->isEmpty()) {
            return [
                'has_courses' => false,
                'period_parity' => $parity,
                'parity_fallback_used' => false,
                'semesters' => [],
            ];
        }

        $targetSemesters = match ($parity) {
            'odd' => [1, 3, 5, 7],
            'even' => [2, 4, 6, 8],
            default => [1, 2, 3, 4, 5, 6, 7, 8],
        };

        $filteredCourses = $allCurriculumCourses
            ->filter(static fn (StudyProgramCurriculumCourse $item): bool => in_array((int) $item->semester, $targetSemesters, true))
            ->values();

        $parityFallbackUsed = false;
        if ($filteredCourses->isEmpty()) {
            $filteredCourses = $allCurriculumCourses;
            $parityFallbackUsed = true;
        }

        $courseIds = $filteredCourses->pluck('course_id')->map(static fn (mixed $id): int => (int) $id)->unique()->values()->all();
        $openClasses = $this->queryOpenClassesForCourses($periodId, $studyProgramId, $lectureSystemId, $curriculumYear, $courseIds);
        $classesByCourse = $openClasses->groupBy('course_id');

        $classIds = $openClasses->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $enrollments = $classIds !== []
            ? LectureClassEnrollment::query()
                ->whereIn('lecture_class_id', $classIds)
                ->get(['id', 'lecture_class_id', 'student_id', 'student_nim'])
            : collect();

        $enrollmentsByClass = $enrollments->groupBy('lecture_class_id');

        $eligibleStudents = $this->queryEligibleStudentsForScope($studyProgramId, $lectureSystemId, $curriculumYear);
        $studentsBySemester = [];

        foreach ($eligibleStudents as $student) {
            $sem = $this->resolveStudentSemester($student, $period);
            $studentsBySemester[$sem][] = $student;
        }

        $semestersPayload = [];
        $groupedBySemester = $filteredCourses->groupBy('semester')->sortKeys();

        foreach ($groupedBySemester as $semesterNumber => $items) {
            $semInt = (int) $semesterNumber;
            /** @var list<Student> $semStudents */
            $semStudents = $studentsBySemester[$semInt] ?? [];
            $eligibleCount = count($semStudents);
            $eligibleIds = [];
            $eligibleNims = [];

            foreach ($semStudents as $stu) {
                $eligibleIds[(int) $stu->getKey()] = true;
                $eligibleNims[(string) $stu->nim] = true;
            }

            $courseRows = [];
            $semesterTotalCredits = 0;
            $semesterOpenClasses = 0;
            $semesterPackagedStudentKeys = [];
            $no = 1;

            foreach ($items as $item) {
                $course = $item->course;
                if ($course === null) {
                    continue;
                }

                $courseId = (int) $course->getKey();
                $credits = (int) round((float) ($course->credits > 0 ? $course->credits : $course->total_credits));
                $semesterTotalCredits += $credits;

                /** @var Collection<int, LectureClass> $courseClasses */
                $courseClasses = $classesByCourse->get($courseId, collect());
                $openCount = $courseClasses->count();
                $semesterOpenClasses += $openCount;
                $totalCapacity = (int) $courseClasses->sum('capacity');

                $packagedForCourse = [];
                foreach ($courseClasses as $class) {
                    /** @var Collection<int, LectureClassEnrollment> $classEnrolls */
                    $classEnrolls = $enrollmentsByClass->get($class->getKey(), collect());
                    foreach ($classEnrolls as $enroll) {
                        $studentKey = $enroll->student_id !== null
                            ? 'id:'.$enroll->student_id
                            : 'nim:'.$enroll->student_nim;

                        $matchesEligible = ($enroll->student_id !== null && isset($eligibleIds[(int) $enroll->student_id]))
                            || isset($eligibleNims[(string) $enroll->student_nim]);

                        if ($matchesEligible || $eligibleCount === 0) {
                            $packagedForCourse[$studentKey] = true;
                            $semesterPackagedStudentKeys[$studentKey] = true;
                        }
                    }
                }

                $courseRows[] = [
                    'no' => $no++,
                    'course_id' => $courseId,
                    'code' => (string) $course->code,
                    'name' => (string) $course->name,
                    'credits' => $credits,
                    'is_mandatory' => (bool) $item->is_mandatory,
                    'mandatory_label' => (bool) $item->is_mandatory
                        ? __('academic.administrasi.course_package.mandatory_short')
                        : __('academic.administrasi.course_package.elective_short'),
                    'open_classes_count' => $openCount,
                    'total_capacity' => $totalCapacity,
                    'eligible_students_count' => $eligibleCount,
                    'packaged_students_count' => count($packagedForCourse),
                ];
            }

            $semestersPayload[] = [
                'semester' => $semInt,
                'label' => __('academic.administrasi.course_package.semester_heading', ['semester' => $semInt]),
                'courses_count' => count($courseRows),
                'total_credits' => $semesterTotalCredits,
                'open_classes_count' => $semesterOpenClasses,
                'eligible_students_count' => $eligibleCount,
                'packaged_students_count' => count($semesterPackagedStudentKeys),
                'courses' => $courseRows,
            ];
        }

        return [
            'has_courses' => $semestersPayload !== [],
            'period_parity' => $parity,
            'parity_fallback_used' => $parityFallbackUsed,
            'semesters' => $semestersPayload,
        ];
    }

    /**
     * Auto-enroll eligible students of a curriculum semester into open parallel classes
     * and synchronize lecture_classes.enrolled_count & student_semester_statuses.
     *
     * @return array{enrolled_records: int, students_affected: int, skipped_no_class: int}
     */
    public function applySemesterPackage(
        int $periodId,
        int $studyProgramId,
        ?int $lectureSystemId,
        string $curriculumYear,
        int $semester,
        bool $autoApproveKrs = true,
    ): array {
        $period = AcademicPeriod::query()->find($periodId);

        if (! $period instanceof AcademicPeriod) {
            return ['enrolled_records' => 0, 'students_affected' => 0, 'skipped_no_class' => 0];
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', trim($curriculumYear))
            ->first();

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return ['enrolled_records' => 0, 'students_affected' => 0, 'skipped_no_class' => 0];
        }

        return DB::transaction(function () use (
            $period,
            $periodId,
            $studyProgramId,
            $lectureSystemId,
            $curriculumYear,
            $curriculum,
            $semester,
            $autoApproveKrs,
        ): array {
            $courseIds = StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('is_active', true)
                ->where('semester', $semester)
                ->pluck('course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($courseIds === []) {
                return ['enrolled_records' => 0, 'students_affected' => 0, 'skipped_no_class' => 0];
            }

            $allScopedStudents = $this->queryEligibleStudentsForScope($studyProgramId, $lectureSystemId, $curriculumYear);
            $eligibleStudents = $allScopedStudents
                ->filter(fn (Student $s): bool => $this->resolveStudentSemester($s, $period) === $semester)
                ->values();

            $openClasses = $this->queryOpenClassesForCourses($periodId, $studyProgramId, $lectureSystemId, $curriculumYear, $courseIds);
            $lockedClassIds = $openClasses->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            $lockedClasses = $lockedClassIds !== []
                ? LectureClass::query()
                    ->withoutUnitScope()
                    ->whereIn('id', $lockedClassIds)
                    ->lockForUpdate()
                    ->get()
                : collect();

            $classesByCourse = $lockedClasses->groupBy('course_id');

            $existingClassCounts = [];
            foreach ($lockedClasses as $cls) {
                $existingClassCounts[(int) $cls->getKey()] = LectureClassEnrollment::query()
                    ->where('lecture_class_id', $cls->getKey())
                    ->count();
            }

            $enrolledRecords = 0;
            $skippedNoClass = 0;
            $affectedStudentIds = [];
            $touchedClassIds = [];
            $krsStatus = $autoApproveKrs
                ? LectureClassEnrollment::KRS_STATUS_APPROVED
                : LectureClassEnrollment::KRS_STATUS_PENDING;

            foreach ($courseIds as $courseId) {
                /** @var Collection<int, LectureClass> $courseClasses */
                $courseClasses = $classesByCourse->get($courseId, collect());

                if ($courseClasses->isEmpty()) {
                    $skippedNoClass++;

                    continue;
                }

                $courseClassIds = $courseClasses->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
                $alreadyEnrolled = LectureClassEnrollment::query()
                    ->whereIn('lecture_class_id', $courseClassIds)
                    ->get(['student_id', 'student_nim']);

                $enrolledIdsMap = [];
                $enrolledNimsMap = [];
                foreach ($alreadyEnrolled as $item) {
                    if ($item->student_id !== null) {
                        $enrolledIdsMap[(int) $item->student_id] = true;
                    }
                    if (filled($item->student_nim)) {
                        $enrolledNimsMap[(string) $item->student_nim] = true;
                    }
                }

                foreach ($eligibleStudents as $student) {
                    $sid = (int) $student->getKey();
                    $nim = (string) $student->nim;

                    if (isset($enrolledIdsMap[$sid]) || isset($enrolledNimsMap[$nim])) {
                        continue;
                    }

                    // Pick open parallel class with largest remaining capacity
                    $targetClass = null;
                    $bestRemaining = 0;

                    foreach ($courseClasses as $candidate) {
                        $cid = (int) $candidate->getKey();
                        $capacity = max(0, (int) $candidate->capacity);
                        $current = $existingClassCounts[$cid] ?? 0;
                        $remaining = $capacity - $current;

                        if ($remaining > $bestRemaining) {
                            $bestRemaining = $remaining;
                            $targetClass = $candidate;
                        }
                    }

                    if (! $targetClass instanceof LectureClass) {
                        continue;
                    }

                    $targetClassId = (int) $targetClass->getKey();

                    LectureClassEnrollment::query()->create([
                        'lecture_class_id' => $targetClassId,
                        'student_id' => $sid,
                        'student_nim' => $nim,
                        'student_name' => (string) $student->full_name,
                        'study_program_id' => (int) $student->study_program_id,
                        'entry_year' => (string) $student->getCohortYear(),
                        'krs_status' => $krsStatus,
                    ]);

                    $existingClassCounts[$targetClassId] = ($existingClassCounts[$targetClassId] ?? 0) + 1;
                    $enrolledIdsMap[$sid] = true;
                    $enrolledNimsMap[$nim] = true;
                    $touchedClassIds[$targetClassId] = true;
                    $affectedStudentIds[$sid] = $student;
                    $enrolledRecords++;
                }
            }

            // Sync lecture_classes.enrolled_count
            foreach (array_keys($touchedClassIds) as $cid) {
                $count = LectureClassEnrollment::query()->where('lecture_class_id', $cid)->count();
                LectureClass::query()->withoutUnitScope()->whereKey($cid)->update(['enrolled_count' => $count]);
            }

            // Sync student_semester_statuses for affected students
            foreach ($affectedStudentIds as $sid => $student) {
                $this->syncStudentPeriodAkm($student, $periodId, $semester, $autoApproveKrs);
            }

            return [
                'enrolled_records' => $enrolledRecords,
                'students_affected' => count($affectedStudentIds),
                'skipped_no_class' => $skippedNoClass,
            ];
        });
    }

    /**
     * Remove ungraded and unlocked package enrollments for a semester cleanly and resync counts.
     */
    public function clearSemesterPackage(
        int $periodId,
        int $studyProgramId,
        ?int $lectureSystemId,
        string $curriculumYear,
        int $semester,
    ): int {
        $period = AcademicPeriod::query()->find($periodId);

        if (! $period instanceof AcademicPeriod) {
            return 0;
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', trim($curriculumYear))
            ->first();

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return 0;
        }

        return DB::transaction(function () use (
            $period,
            $periodId,
            $studyProgramId,
            $lectureSystemId,
            $curriculumYear,
            $curriculum,
            $semester,
        ): int {
            $courseIds = StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('is_active', true)
                ->where('semester', $semester)
                ->pluck('course_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();

            if ($courseIds === []) {
                return 0;
            }

            $openClasses = $this->queryOpenClassesForCourses($periodId, $studyProgramId, $lectureSystemId, $curriculumYear, $courseIds)
                ->filter(static fn (LectureClass $cls): bool => ! (bool) $cls->is_grade_locked);

            $classIds = $openClasses->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            if ($classIds === []) {
                return 0;
            }

            $eligibleStudents = $this->queryEligibleStudentsForScope($studyProgramId, $lectureSystemId, $curriculumYear)
                ->filter(fn (Student $s): bool => $this->resolveStudentSemester($s, $period) === $semester)
                ->values();

            if ($eligibleStudents->isEmpty()) {
                return 0;
            }

            $studentIds = $eligibleStudents->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $studentNims = $eligibleStudents->pluck('nim')->map(static fn (mixed $n): string => (string) $n)->all();

            $toDelete = LectureClassEnrollment::query()
                ->whereIn('lecture_class_id', $classIds)
                ->whereNull('final_score')
                ->whereNull('grade_letter')
                ->where(static function (Builder $q): void {
                    $q->whereNull('is_grade_locked_override')
                        ->orWhere('is_grade_locked_override', false);
                })
                ->where(static function (Builder $q) use ($studentIds, $studentNims): void {
                    $q->whereIn('student_id', $studentIds)
                        ->orWhereIn('student_nim', $studentNims);
                })
                ->lockForUpdate()
                ->get();

            if ($toDelete->isEmpty()) {
                return 0;
            }

            $touchedClassIds = $toDelete->pluck('lecture_class_id')->unique()->values()->all();
            $affectedStudentIds = $toDelete->pluck('student_id')->filter()->unique()->values()->all();
            $deletedCount = $toDelete->count();

            LectureClassEnrollment::query()
                ->whereIn('id', $toDelete->pluck('id')->all())
                ->delete();

            foreach ($touchedClassIds as $cid) {
                $count = LectureClassEnrollment::query()->where('lecture_class_id', $cid)->count();
                LectureClass::query()->withoutUnitScope()->whereKey($cid)->update(['enrolled_count' => $count]);
            }

            $studentsMap = $eligibleStudents->keyBy('id');
            foreach ($affectedStudentIds as $sid) {
                /** @var Student|null $student */
                $student = $studentsMap->get($sid);
                if ($student instanceof Student) {
                    $this->resyncStudentCreditsAfterClear($student, $periodId);
                }
            }

            return $deletedCount;
        });
    }

    /**
     * Synchronize student's StudentSemesterStatus row after package enrollment.
     */
    public function syncStudentPeriodAkm(
        Student $student,
        int $periodId,
        int $semester,
        bool $autoApproveKrs,
    ): void {
        $periodEnrollments = LectureClassEnrollment::query()
            ->with('lectureClass.course')
            ->where(static function (Builder $q) use ($student): void {
                $q->where('student_id', $student->getKey())
                    ->orWhere('student_nim', $student->nim);
            })
            ->whereHas('lectureClass', static function (Builder $q) use ($periodId): void {
                $q->withoutUnitScope()->where('ref_academic_period_id', $periodId);
            })
            ->get();

        $semesterCredits = (int) round((float) $periodEnrollments->sum(
            static fn (LectureClassEnrollment $e): float => (float) ($e->lectureClass?->effective_credits ?? 0),
        ));

        $hasApproved = $periodEnrollments->contains(
            static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED,
        );

        $isApproved = $autoApproveKrs || $hasApproved;

        StudentSemesterStatus::query()->updateOrCreate(
            [
                'student_id' => $student->getKey(),
                'ref_academic_period_id' => $periodId,
            ],
            [
                'semester_number' => $semester,
                'semester_package' => $semester,
                'status' => StudentSemesterStatus::STATUS_ACTIVE,
                'status_code' => StudentStatusCode::Active,
                'krs_status' => $isApproved
                    ? StudentSemesterStatus::KRS_APPROVED
                    : StudentSemesterStatus::KRS_PENDING,
                'is_krs_submitted' => true,
                'is_krs_approved' => $isApproved,
                'semester_credits' => $semesterCredits,
            ],
        );

        $student->forceFill(['semester_credits' => $semesterCredits])->save();
    }

    /**
     * Resynchronize student's semester_credits after clearing package enrollments.
     */
    public function resyncStudentCreditsAfterClear(Student $student, int $periodId): void
    {
        $remaining = LectureClassEnrollment::query()
            ->with('lectureClass.course')
            ->where(static function (Builder $q) use ($student): void {
                $q->where('student_id', $student->getKey())
                    ->orWhere('student_nim', $student->nim);
            })
            ->whereHas('lectureClass', static function (Builder $q) use ($periodId): void {
                $q->withoutUnitScope()->where('ref_academic_period_id', $periodId);
            })
            ->get();

        $semesterCredits = (int) round((float) $remaining->sum(
            static fn (LectureClassEnrollment $e): float => (float) ($e->lectureClass?->effective_credits ?? 0),
        ));

        $akm = StudentSemesterStatus::query()
            ->where('student_id', $student->getKey())
            ->where('ref_academic_period_id', $periodId)
            ->first();

        if ($akm instanceof StudentSemesterStatus) {
            $updates = ['semester_credits' => $semesterCredits];
            if ($remaining->isEmpty()) {
                $updates['is_krs_submitted'] = false;
                $updates['is_krs_approved'] = false;
                $updates['krs_status'] = StudentSemesterStatus::KRS_NOT_SUBMITTED;
            }
            $akm->update($updates);
        }

        $student->forceFill(['semester_credits' => $semesterCredits])->save();
    }
}
