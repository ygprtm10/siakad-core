<?php

namespace App\Services\Feeder;

use App\Enums\FeederEntityType;
use App\Enums\FeederFinancingCode;
use App\Enums\FeederLogStatus;
use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Enums\RegionLevel;
use App\Enums\StudyPlanStatus;
use App\Filament\Resources\Academic\CourseClasses\CourseClassResource;
use App\Filament\Resources\Academic\Courses\CourseResource;
use App\Filament\Resources\Academic\Curriculums\CurriculumResource;
use App\Filament\Resources\Academic\Graduations\GraduationResource;
use App\Filament\Resources\Academic\Lecturers\LecturerResource;
use App\Filament\Resources\Academic\StudentActivities\StudentActivityResource;
use App\Filament\Resources\Academic\Students\StudentResource;
use App\Filament\Resources\Academic\StudyPlans\StudyPlanResource;
use App\Models\Academic\ClassLecturer;
use App\Models\Academic\Course;
use App\Models\Academic\CourseClass;
use App\Models\Academic\Curriculum;
use App\Models\Academic\CurriculumCourse;
use App\Models\Academic\GradeScale;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\Academic\StudentActivity;
use App\Models\Academic\StudyPlanItem;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Region;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Validates reportable SIAKAD entities against Neo Feeder PDDikti rules before dispatching push batches.
 */
class FeederPreFlightService
{
    /**
     * Run pre-flight validation across all pushable entities in Neo Feeder dependency order (Stages 1-7).
     *
     * @return array{
     *     total_records: int,
     *     total_ready: int,
     *     total_blocked: int,
     *     by_entity: array<string, array<string, mixed>>,
     *     blockers: list<array<string, mixed>>
     * }
     */
    public function checkAll(?AcademicPeriod $period = null): array
    {
        $byEntity = [];
        $allBlockers = [];
        $totalRecords = 0;
        $totalReady = 0;
        $totalBlocked = 0;

        foreach (FeederEntityType::pushOrder() as $entityType) {
            $result = $this->checkEntity($entityType, $period);
            $byEntity[$entityType->value] = $result;
            $totalRecords += $result['total_count'];
            $totalReady += $result['ready_count'];
            $totalBlocked += $result['blocked_count'];
            $allBlockers = array_merge($allBlockers, $result['blockers']);
        }

        return [
            'total_records' => $totalRecords,
            'total_ready' => $totalReady,
            'total_blocked' => $totalBlocked,
            'by_entity' => $byEntity,
            'blockers' => $allBlockers,
        ];
    }

    /**
     * Run pre-flight validation for a single reportable entity type.
     *
     * @param  list<int>|null  $recordIds
     * @return array{
     *     entity_type: string,
     *     total_count: int,
     *     synced_count: int,
     *     not_synced_count: int,
     *     ready_count: int,
     *     blocked_count: int,
     *     failed_count: int,
     *     ready_ids: list<int>,
     *     blocked_ids: list<int>,
     *     blockers: list<array{
     *         entity_type: string,
     *         entity_label: string,
     *         entity_id: int,
     *         record_label: string,
     *         code: string,
     *         message_key: string,
     *         message: string,
     *         edit_url: ?string
     *     }>
     * }
     */
    public function checkEntity(
        FeederEntityType $entityType,
        ?AcademicPeriod $period = null,
        ?array $recordIds = null,
    ): array {
        return match ($entityType) {
            FeederEntityType::StudentBiodata => $this->checkStudentBiodata($period, $recordIds),
            FeederEntityType::StudentRegistration => $this->checkStudentRegistrations($period, $recordIds),
            FeederEntityType::Curriculum => $this->checkCurriculums($period, $recordIds),
            FeederEntityType::Course => $this->checkCourses($recordIds),
            FeederEntityType::CurriculumCourse => $this->checkCurriculumCourses($period, $recordIds),
            FeederEntityType::CourseClass => $this->checkCourseClasses($period, $recordIds),
            FeederEntityType::ClassLecturer => $this->checkClassLecturers($period, $recordIds),
            FeederEntityType::StudyPlanItem => $this->checkStudyPlanItems($period, $recordIds),
            FeederEntityType::CourseGrade => $this->checkCourseGrades($period, $recordIds),
            FeederEntityType::StudentActivity => $this->checkStudentActivities($period, $recordIds),
            FeederEntityType::Graduation => $this->checkGraduations($period, $recordIds),
            default => $this->buildReport($entityType, 0, 0, [], [], []),
        };
    }

    /**
     * Resolve the effective Neo Feeder financing code (1/2/3) considering active student scholarships for the period.
     */
    public function resolveEffectiveFinancingCode(Student $student, ?AcademicPeriod $period = null): ?string
    {
        $student->loadMissing(['studentScholarships.scholarship', 'studentScholarships.startPeriod', 'studentScholarships.endPeriod', 'entryPeriod']);

        $targetPeriod = $period ?? $student->entryPeriod;

        if ($targetPeriod !== null) {
            $activeScholarship = $student->studentScholarships
                ->first(static fn ($assignment): bool => $assignment->appliesToPeriod($targetPeriod));

            if ($activeScholarship !== null && $activeScholarship->scholarship !== null) {
                $scholarshipCode = trim((string) $activeScholarship->scholarship->feeder_financing_code);

                return $scholarshipCode !== '' ? $scholarshipCode : null;
            }
        }

        $studentCode = trim((string) ($student->feeder_financing_code ?? ''));

        return $studentCode !== '' ? $studentCode : null;
    }

    /**
     * Validate Student Biodata records (Stage 1: InsertBiodataMahasiswa).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkStudentBiodata(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->with(['religion', 'districtRegion']);

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $students = $query->orderBy('id')->get();
        $validDistrictCodes = Region::query()
            ->where('level', RegionLevel::District->value)
            ->pluck('feeder_region_id')
            ->map(static fn (mixed $code): string => trim((string) $code))
            ->flip()
            ->all();

        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($students as $student) {
            if (filled($student->feeder_id)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $label = sprintf('%s — %s', $student->nim ?: ('#'.$student->id), $student->full_name);
            $editUrl = $this->safeResourceUrl(StudentResource::class, 'edit', ['record' => $student->id]);

            $nik = trim((string) ($student->national_id_number ?? ''));
            if (preg_match('/^\d{16}$/', $nik) !== 1) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentBiodata,
                    $student->id,
                    $label,
                    'invalid_nik',
                    'feeder.preflight.reasons.invalid_nik',
                    ['nik' => $nik !== '' ? $nik : '-'],
                    $editUrl,
                );
            }

            if (blank($student->mother_name)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentBiodata,
                    $student->id,
                    $label,
                    'missing_mother_name',
                    'feeder.preflight.reasons.missing_mother_name',
                    [],
                    $editUrl,
                );
            }

            if ($student->birth_date === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentBiodata,
                    $student->id,
                    $label,
                    'missing_birth_date',
                    'feeder.preflight.reasons.missing_birth_date',
                    [],
                    $editUrl,
                );
            }

            $regionCode = trim((string) ($student->feeder_region_id ?? ''));
            if ($regionCode === '' || ! isset($validDistrictCodes[$regionCode])) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentBiodata,
                    $student->id,
                    $label,
                    'invalid_region',
                    'feeder.preflight.reasons.invalid_region',
                    ['region' => $regionCode !== '' ? $regionCode : '-'],
                    $editUrl,
                );
            }

            if ($student->religion === null || blank($student->religion->feeder_code)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentBiodata,
                    $student->id,
                    $label,
                    'missing_religion',
                    'feeder.preflight.reasons.missing_religion',
                    [],
                    $editUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $student->id;
            } else {
                $blockedIds[] = $student->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::StudentBiodata,
            $students->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Student Registration / NIM records (Stage 2: InsertRiwayatPendidikanMahasiswa).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkStudentRegistrations(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'entryPeriod', 'registrationType', 'studentScholarships.scholarship', 'studentScholarships.startPeriod', 'studentScholarships.endPeriod']);

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $students = $query->orderBy('id')->get();

        // Detect duplicate NIMs across all students using case-insensitive trimmed normalization.
        $nimCounts = Student::query()
            ->withoutUnitScope()
            ->pluck('nim')
            ->map(static fn (mixed $nim): string => strtolower(trim((string) $nim)))
            ->filter(static fn (string $nim): bool => $nim !== '')
            ->countBy()
            ->all();

        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($students as $student) {
            if (filled($student->feeder_registration_id)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $label = sprintf('%s — %s', $student->nim ?: ('#'.$student->id), $student->full_name);
            $editUrl = $this->safeResourceUrl(StudentResource::class, 'edit', ['record' => $student->id]);

            if (blank($student->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentRegistration,
                    $student->id,
                    $label,
                    'missing_student_biodata_uuid',
                    'feeder.preflight.reasons.missing_student_biodata_uuid',
                    [],
                    $editUrl,
                );
            }

            $normalizedNim = strtolower(trim((string) ($student->nim ?? '')));
            if ($normalizedNim === '') {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentRegistration,
                    $student->id,
                    $label,
                    'missing_nim',
                    'feeder.preflight.reasons.missing_nim',
                    [],
                    $editUrl,
                );
            } elseif (($nimCounts[$normalizedNim] ?? 0) > 1) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentRegistration,
                    $student->id,
                    $label,
                    'duplicate_nim',
                    'feeder.preflight.reasons.duplicate_nim',
                    ['nim' => trim((string) $student->nim)],
                    $editUrl,
                );
            }

            if ($student->studyProgram === null || blank($student->studyProgram->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentRegistration,
                    $student->id,
                    $label,
                    'missing_study_program_uuid',
                    'feeder.preflight.reasons.missing_study_program_uuid',
                    [],
                    $editUrl,
                );
            }

            if ($student->entryPeriod === null || blank($student->entryPeriod->code)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentRegistration,
                    $student->id,
                    $label,
                    'missing_entry_period',
                    'feeder.preflight.reasons.missing_entry_period',
                    [],
                    $editUrl,
                );
            }

            $financingCode = $this->resolveEffectiveFinancingCode($student, $period);
            if ($financingCode === null || FeederFinancingCode::tryFrom($financingCode) === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentRegistration,
                    $student->id,
                    $label,
                    'invalid_financing_code',
                    'feeder.preflight.reasons.invalid_financing_code',
                    ['code' => $financingCode ?? '-'],
                    $editUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $student->id;
            } else {
                $blockedIds[] = $student->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::StudentRegistration,
            $students->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Curriculum records (Stage 3a: InsertKurikulum).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkCurriculums(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = Curriculum::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'academicPeriod']);

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $curriculums = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($curriculums as $curriculum) {
            if (filled($curriculum->feeder_id)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $label = sprintf('%s — %s', $curriculum->code, $curriculum->name);
            $editUrl = $this->safeResourceUrl(CurriculumResource::class, 'edit', ['record' => $curriculum->id]);

            if ($curriculum->studyProgram === null || blank($curriculum->studyProgram->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Curriculum,
                    $curriculum->id,
                    $label,
                    'missing_study_program_uuid',
                    'feeder.preflight.reasons.missing_study_program_uuid',
                    [],
                    $editUrl,
                );
            }

            if ($curriculum->academicPeriod === null || blank($curriculum->academicPeriod->code)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Curriculum,
                    $curriculum->id,
                    $label,
                    'missing_academic_period',
                    'feeder.preflight.reasons.missing_academic_period',
                    [],
                    $editUrl,
                );
            }

            $sumCredits = (int) $curriculum->mandatory_credits + (int) $curriculum->elective_credits;
            if ((int) $curriculum->total_credits_required <= 0 || $sumCredits !== (int) $curriculum->total_credits_required) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Curriculum,
                    $curriculum->id,
                    $label,
                    'inconsistent_curriculum_credits',
                    'feeder.preflight.reasons.inconsistent_curriculum_credits',
                    [
                        'required' => $curriculum->total_credits_required,
                        'sum' => $sumCredits,
                    ],
                    $editUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $curriculum->id;
            } else {
                $blockedIds[] = $curriculum->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::Curriculum,
            $curriculums->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Course master records (Stage 3b: InsertMataKuliah).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkCourses(?array $recordIds): array
    {
        $query = Course::query()
            ->withoutUnitScope()
            ->with('studyProgram');

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $courses = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($courses as $course) {
            if (filled($course->feeder_id)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $label = sprintf('%s — %s', $course->code, $course->name);
            $editUrl = $this->safeResourceUrl(CourseResource::class, 'edit', ['record' => $course->id]);

            if ($course->studyProgram === null || blank($course->studyProgram->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Course,
                    $course->id,
                    $label,
                    'missing_study_program_uuid',
                    'feeder.preflight.reasons.missing_study_program_uuid',
                    [],
                    $editUrl,
                );
            }

            if (blank($course->code)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Course,
                    $course->id,
                    $label,
                    'missing_course_code',
                    'feeder.preflight.reasons.missing_course_code',
                    [],
                    $editUrl,
                );
            }

            if ((int) $course->total_credits <= 0) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Course,
                    $course->id,
                    $label,
                    'invalid_course_credits',
                    'feeder.preflight.reasons.invalid_course_credits',
                    [],
                    $editUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $course->id;
            } else {
                $blockedIds[] = $course->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::Course,
            $courses->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Curriculum-Course pivot records (Stage 3c: InsertMatkulKurikulum).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkCurriculumCourses(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = CurriculumCourse::query()
            ->with(['curriculum', 'course']);

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $items = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($items as $item) {
            if (filled($item->feeder_synced_at)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $label = sprintf(
                '%s / %s',
                $item->curriculum?->code ?? ('#'.$item->curriculum_id),
                $item->course?->code ?? ('#'.$item->course_id),
            );
            $editUrl = $this->safeResourceUrl(CurriculumResource::class, 'edit', ['record' => $item->curriculum_id]);

            if ($item->curriculum === null || blank($item->curriculum->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CurriculumCourse,
                    $item->id,
                    $label,
                    'missing_curriculum_uuid',
                    'feeder.preflight.reasons.missing_curriculum_uuid',
                    [],
                    $editUrl,
                );
            }

            if ($item->course === null || blank($item->course->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CurriculumCourse,
                    $item->id,
                    $label,
                    'missing_course_uuid',
                    'feeder.preflight.reasons.missing_course_uuid',
                    [],
                    $editUrl,
                );
            }

            if ((int) $item->semester_number < 1) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CurriculumCourse,
                    $item->id,
                    $label,
                    'invalid_curriculum_semester',
                    'feeder.preflight.reasons.invalid_curriculum_semester',
                    [],
                    $editUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $item->id;
            } else {
                $blockedIds[] = $item->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::CurriculumCourse,
            $items->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Course Classes (Stage 4a: InsertKelasKuliah).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkCourseClasses(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = CourseClass::query()
            ->withoutUnitScope()
            ->with(['studyProgram', 'academicPeriod', 'course', 'classLecturers.lecturer']);

        if ($period !== null) {
            $query->where('academic_period_id', $period->id);
        }

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $classes = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($classes as $courseClass) {
            if (filled($courseClass->feeder_id)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $label = sprintf(
                '%s — %s (%s)',
                $courseClass->course?->code ?? '-',
                $courseClass->name,
                $courseClass->academicPeriod?->code ?? '-',
            );
            $editUrl = $this->safeResourceUrl(CourseClassResource::class, 'edit', ['record' => $courseClass->id]);

            if ($courseClass->studyProgram === null || blank($courseClass->studyProgram->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseClass,
                    $courseClass->id,
                    $label,
                    'missing_study_program_uuid',
                    'feeder.preflight.reasons.missing_study_program_uuid',
                    [],
                    $editUrl,
                );
            }

            if ($courseClass->course === null || blank($courseClass->course->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseClass,
                    $courseClass->id,
                    $label,
                    'missing_course_uuid',
                    'feeder.preflight.reasons.missing_course_uuid',
                    [],
                    $editUrl,
                );
            }

            if ($courseClass->classLecturers->isEmpty()) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseClass,
                    $courseClass->id,
                    $label,
                    'missing_class_lecturer',
                    'feeder.preflight.reasons.missing_class_lecturer',
                    [],
                    $editUrl,
                );
            } else {
                $allocatedCredits = round((float) $courseClass->classLecturers->sum('credit_allocation'), 2);
                $courseCredits = (float) ($courseClass->course?->total_credits ?? 0);

                if ($courseCredits > 0 && $allocatedCredits > $courseCredits) {
                    $itemBlockers[] = $this->makeBlocker(
                        FeederEntityType::CourseClass,
                        $courseClass->id,
                        $label,
                        'credit_allocation_exceeds_course',
                        'feeder.preflight.reasons.credit_allocation_exceeds_course',
                        [
                            'allocated' => $allocatedCredits,
                            'course_credits' => $courseCredits,
                        ],
                        $editUrl,
                    );
                }
            }

            if ($itemBlockers === []) {
                $readyIds[] = $courseClass->id;
            } else {
                $blockedIds[] = $courseClass->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::CourseClass,
            $classes->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Teaching Lecturer Assignments (Stage 4b: InsertDosenPengajarKelasKuliah).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkClassLecturers(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = ClassLecturer::query()
            ->with(['courseClass.course', 'courseClass.classLecturers', 'lecturer']);

        if ($period !== null) {
            $query->whereHas('courseClass', static function (Builder $builder) use ($period): void {
                $builder->withoutUnitScope()->where('academic_period_id', $period->id);
            });
        }

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $assignments = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($assignments as $assignment) {
            if (filled($assignment->feeder_id)) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $lecturer = $assignment->lecturer;
            $courseClass = $assignment->courseClass;

            $label = sprintf(
                '%s — %s (%s)',
                $lecturer?->full_name ?? ('#'.$assignment->lecturer_id),
                $courseClass?->course?->code ?? '-',
                $courseClass?->name ?? '-',
            );
            $lecturerEditUrl = $lecturer !== null
                ? $this->safeResourceUrl(LecturerResource::class, 'edit', ['record' => $lecturer->id])
                : null;
            $classEditUrl = $courseClass !== null
                ? $this->safeResourceUrl(CourseClassResource::class, 'edit', ['record' => $courseClass->id])
                : null;

            if ($courseClass === null || blank($courseClass->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::ClassLecturer,
                    $assignment->id,
                    $label,
                    'missing_course_class_uuid',
                    'feeder.preflight.reasons.missing_course_class_uuid',
                    [],
                    $classEditUrl,
                );
            }

            if ($lecturer === null || ! $lecturer->is_active) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::ClassLecturer,
                    $assignment->id,
                    $label,
                    'inactive_lecturer',
                    'feeder.preflight.reasons.inactive_lecturer',
                    [],
                    $lecturerEditUrl,
                );
            }

            if ($lecturer !== null && blank($lecturer->nidn) && blank($lecturer->nuptk)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::ClassLecturer,
                    $assignment->id,
                    $label,
                    'missing_lecturer_national_id',
                    'feeder.preflight.reasons.missing_lecturer_national_id',
                    [],
                    $lecturerEditUrl,
                );
            }

            if ($lecturer === null || blank($lecturer->feeder_assignment_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::ClassLecturer,
                    $assignment->id,
                    $label,
                    'missing_lecturer_assignment',
                    'feeder.preflight.reasons.missing_lecturer_assignment',
                    [],
                    $lecturerEditUrl,
                );
            }

            if ((float) $assignment->credit_allocation <= 0.0) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::ClassLecturer,
                    $assignment->id,
                    $label,
                    'invalid_credit_allocation',
                    'feeder.preflight.reasons.invalid_credit_allocation',
                    [],
                    $classEditUrl,
                );
            } elseif ($courseClass !== null && $courseClass->course !== null) {
                $totalAllocated = round((float) $courseClass->classLecturers->sum('credit_allocation'), 2);
                $courseCredits = (float) $courseClass->course->total_credits;

                if ($courseCredits > 0 && $totalAllocated > $courseCredits) {
                    $itemBlockers[] = $this->makeBlocker(
                        FeederEntityType::ClassLecturer,
                        $assignment->id,
                        $label,
                        'credit_allocation_exceeds_course',
                        'feeder.preflight.reasons.credit_allocation_exceeds_course',
                        [
                            'allocated' => $totalAllocated,
                            'course_credits' => $courseCredits,
                        ],
                        $classEditUrl,
                    );
                }
            }

            if ($itemBlockers === []) {
                $readyIds[] = $assignment->id;
            } else {
                $blockedIds[] = $assignment->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::ClassLecturer,
            $assignments->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Study Plan Class Participants (Stage 5: InsertPesertaKelasKuliah).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkStudyPlanItems(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = StudyPlanItem::query()
            ->with(['studyPlan.student', 'courseClass.course', 'course']);

        if ($period !== null) {
            $query->whereHas('studyPlan', static function (Builder $builder) use ($period): void {
                $builder->where('academic_period_id', $period->id);
            });
        }

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $items = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($items as $item) {
            if ($item->feeder_enrollment_synced_at !== null) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $studyPlan = $item->studyPlan;
            $student = $studyPlan?->student;
            $courseClass = $item->courseClass;

            $label = sprintf(
                '%s — %s (%s)',
                $student?->nim ?? '-',
                $item->course?->code ?? '-',
                $courseClass?->name ?? '-',
            );
            $studyPlanUrl = $studyPlan !== null
                ? $this->safeResourceUrl(StudyPlanResource::class, 'view', ['record' => $studyPlan->id])
                : null;
            $studentEditUrl = $student !== null
                ? $this->safeResourceUrl(StudentResource::class, 'edit', ['record' => $student->id])
                : $studyPlanUrl;
            $classEditUrl = $courseClass !== null
                ? $this->safeResourceUrl(CourseClassResource::class, 'edit', ['record' => $courseClass->id])
                : $studyPlanUrl;

            if ($studyPlan === null || $studyPlan->status !== StudyPlanStatus::Approved) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudyPlanItem,
                    $item->id,
                    $label,
                    'study_plan_not_approved',
                    'feeder.preflight.reasons.study_plan_not_approved',
                    [],
                    $studyPlanUrl,
                );
            }

            if ($student === null || blank($student->feeder_registration_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudyPlanItem,
                    $item->id,
                    $label,
                    'missing_student_registration_uuid',
                    'feeder.preflight.reasons.missing_student_registration_uuid',
                    [],
                    $studentEditUrl,
                );
            }

            if ($courseClass === null || blank($courseClass->feeder_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudyPlanItem,
                    $item->id,
                    $label,
                    'missing_course_class_uuid',
                    'feeder.preflight.reasons.missing_course_class_uuid',
                    [],
                    $classEditUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $item->id;
            } else {
                $blockedIds[] = $item->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::StudyPlanItem,
            $items->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Course Grades (Stage 6: UpdateNilaiPerkuliahanKelas).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkCourseGrades(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = StudyPlanItem::query()
            ->with(['studyPlan.student', 'courseClass', 'course']);

        if ($period !== null) {
            $query->whereHas('studyPlan', static function (Builder $builder) use ($period): void {
                $builder->where('academic_period_id', $period->id);
            });
        }

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $items = $query->orderBy('id')->get();
        $activeScales = GradeScale::query()->active()->get();

        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($items as $item) {
            if ($item->feeder_grade_synced_at !== null) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $studyPlan = $item->studyPlan;
            $student = $studyPlan?->student;
            $courseClass = $item->courseClass;

            $label = sprintf(
                '%s — %s (%s)',
                $student?->nim ?? '-',
                $item->course?->code ?? '-',
                $courseClass?->name ?? '-',
            );
            $studyPlanUrl = $studyPlan !== null
                ? $this->safeResourceUrl(StudyPlanResource::class, 'view', ['record' => $studyPlan->id])
                : null;

            if ($studyPlan === null || $studyPlan->status !== StudyPlanStatus::Approved) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseGrade,
                    $item->id,
                    $label,
                    'study_plan_not_approved',
                    'feeder.preflight.reasons.study_plan_not_approved',
                    [],
                    $studyPlanUrl,
                );
            }

            if ($item->feeder_enrollment_synced_at === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseGrade,
                    $item->id,
                    $label,
                    'participant_not_synced',
                    'feeder.preflight.reasons.participant_not_synced',
                    [],
                    $studyPlanUrl,
                );
            }

            if ($item->numeric_score === null || (float) $item->numeric_score < 0.0 || (float) $item->numeric_score > 100.0) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseGrade,
                    $item->id,
                    $label,
                    'invalid_numeric_score',
                    'feeder.preflight.reasons.invalid_numeric_score',
                    [],
                    $studyPlanUrl,
                );
            }

            if (blank($item->grade_letter) || $item->grade_point === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseGrade,
                    $item->id,
                    $label,
                    'missing_grade_letter_or_point',
                    'feeder.preflight.reasons.missing_grade_letter_or_point',
                    [],
                    $studyPlanUrl,
                );
            } elseif (! $this->matchesGradeScale($activeScales, $student?->study_program_id, (string) $item->grade_letter, (float) $item->grade_point)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::CourseGrade,
                    $item->id,
                    $label,
                    'grade_scale_mismatch',
                    'feeder.preflight.reasons.grade_scale_mismatch',
                    ['letter' => $item->grade_letter, 'point' => $item->grade_point],
                    $studyPlanUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $item->id;
            } else {
                $blockedIds[] = $item->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::CourseGrade,
            $items->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Student Semester Activities / AKM (Stage 7: InsertPerkuliahanMahasiswa).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkStudentActivities(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = StudentActivity::query()
            ->with(['student.studentScholarships.scholarship', 'student.studentScholarships.startPeriod', 'student.studentScholarships.endPeriod', 'academicPeriod']);

        if ($period !== null) {
            $query->where('academic_period_id', $period->id);
        }

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $activities = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($activities as $activity) {
            if ($activity->feeder_synced_at !== null) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $student = $activity->student;
            $label = sprintf(
                '%s — %s (%s)',
                $student?->nim ?? ('#'.$activity->student_id),
                $student?->full_name ?? '-',
                $activity->academicPeriod?->code ?? '-',
            );
            $editUrl = $student !== null
                ? $this->safeResourceUrl(StudentResource::class, 'edit', ['record' => $student->id])
                : $this->safeResourceUrl(StudentActivityResource::class, 'index');

            if ($student === null || blank($student->feeder_registration_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentActivity,
                    $activity->id,
                    $label,
                    'missing_student_registration_uuid',
                    'feeder.preflight.reasons.missing_student_registration_uuid',
                    [],
                    $editUrl,
                );
            }

            $semesterGpa = (float) $activity->semester_gpa;
            $cumulativeGpa = (float) $activity->cumulative_gpa;
            $semesterCredits = (int) $activity->semester_credits;
            $totalCredits = (int) $activity->total_credits;

            if ($semesterGpa < 0.0 || $semesterGpa > 4.0 || $cumulativeGpa < 0.0 || $cumulativeGpa > 4.0) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentActivity,
                    $activity->id,
                    $label,
                    'invalid_akm_gpa_range',
                    'feeder.preflight.reasons.invalid_akm_gpa_range',
                    ['ips' => $semesterGpa, 'ipk' => $cumulativeGpa],
                    $editUrl,
                );
            }

            if ($semesterCredits < 0 || $semesterCredits > 24) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentActivity,
                    $activity->id,
                    $label,
                    'invalid_akm_semester_credits',
                    'feeder.preflight.reasons.invalid_akm_semester_credits',
                    ['credits' => $semesterCredits],
                    $editUrl,
                );
            }

            if ($totalCredits < $semesterCredits || ($semesterCredits === 0 && $semesterGpa > 0.0) || ($totalCredits === 0 && $cumulativeGpa > 0.0)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentActivity,
                    $activity->id,
                    $label,
                    'inconsistent_akm_credits_gpa',
                    'feeder.preflight.reasons.inconsistent_akm_credits_gpa',
                    [
                        'semester_credits' => $semesterCredits,
                        'total_credits' => $totalCredits,
                        'ips' => $semesterGpa,
                        'ipk' => $cumulativeGpa,
                    ],
                    $editUrl,
                );
            }

            $effectiveFinancingCode = filled($activity->feeder_financing_code)
                ? trim((string) $activity->feeder_financing_code)
                : ($student !== null ? $this->resolveEffectiveFinancingCode($student, $activity->academicPeriod) : null);

            if ($effectiveFinancingCode === null || FeederFinancingCode::tryFrom($effectiveFinancingCode) === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentActivity,
                    $activity->id,
                    $label,
                    'invalid_financing_code',
                    'feeder.preflight.reasons.invalid_financing_code',
                    ['code' => $effectiveFinancingCode ?? '-'],
                    $editUrl,
                );
            }

            if ($activity->tuition_fee === null || (float) $activity->tuition_fee < 0.0) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::StudentActivity,
                    $activity->id,
                    $label,
                    'invalid_akm_tuition_fee',
                    'feeder.preflight.reasons.invalid_akm_tuition_fee',
                    [],
                    $editUrl,
                );
            }

            if ($itemBlockers === []) {
                $readyIds[] = $activity->id;
            } else {
                $blockedIds[] = $activity->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::StudentActivity,
            $activities->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Validate Graduation / Drop-Out / Withdrawal records (Stage 8: InsertMahasiswaLulusDO).
     *
     * @param  list<int>|null  $recordIds
     * @return array<string, mixed>
     */
    private function checkGraduations(?AcademicPeriod $period, ?array $recordIds): array
    {
        $query = Graduation::query()
            ->with(['student.studentActivities', 'academicPeriod']);

        if ($period !== null) {
            $query->where('academic_period_id', $period->id);
        }

        if ($recordIds !== null) {
            $query->whereIn('id', $recordIds);
        }

        $graduations = $query->orderBy('id')->get();
        $readyIds = [];
        $blockedIds = [];
        $blockers = [];
        $syncedCount = 0;

        foreach ($graduations as $graduation) {
            if ($graduation->feeder_synced_at !== null) {
                $syncedCount++;
            }

            $itemBlockers = [];
            $student = $graduation->student;
            $label = sprintf(
                '%s — %s (%s)',
                $student?->nim ?? ('#'.$graduation->student_id),
                $student?->full_name ?? '-',
                $graduation->exit_type?->getLabel() ?? '-',
            );
            $editUrl = $this->safeResourceUrl(GraduationResource::class, 'edit', ['record' => $graduation->id]);

            if ($graduation->status !== GraduationStatus::Approved) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Graduation,
                    $graduation->id,
                    $label,
                    'graduation_not_approved',
                    'feeder.preflight.reasons.graduation_not_approved',
                    [],
                    $editUrl,
                );
            }

            if ($student === null || blank($student->feeder_registration_id)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Graduation,
                    $graduation->id,
                    $label,
                    'missing_student_registration_uuid',
                    'feeder.preflight.reasons.missing_student_registration_uuid',
                    [],
                    $editUrl,
                );
            }

            if ($graduation->academicPeriod === null || blank($graduation->academicPeriod->code)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Graduation,
                    $graduation->id,
                    $label,
                    'missing_academic_period',
                    'feeder.preflight.reasons.missing_academic_period',
                    [],
                    $editUrl,
                );
            }

            if ($student !== null) {
                $unsyncedActivitiesCount = $student->studentActivities
                    ->whereNull('feeder_synced_at')
                    ->count();

                if ($unsyncedActivitiesCount > 0) {
                    $itemBlockers[] = $this->makeBlocker(
                        FeederEntityType::Graduation,
                        $graduation->id,
                        $label,
                        'unsynced_student_activities',
                        'feeder.preflight.reasons.unsynced_student_activities',
                        ['count' => $unsyncedActivitiesCount],
                        $editUrl,
                    );
                }
            }

            if ($graduation->graduation_date === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Graduation,
                    $graduation->id,
                    $label,
                    'missing_graduation_date',
                    'feeder.preflight.reasons.missing_graduation_date',
                    [],
                    $editUrl,
                );
            }

            if (blank($graduation->decree_number)) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Graduation,
                    $graduation->id,
                    $label,
                    'missing_decree_number',
                    'feeder.preflight.reasons.missing_decree_number',
                    [],
                    $editUrl,
                );
            }

            if ($graduation->decree_date === null) {
                $itemBlockers[] = $this->makeBlocker(
                    FeederEntityType::Graduation,
                    $graduation->id,
                    $label,
                    'missing_decree_date',
                    'feeder.preflight.reasons.missing_decree_date',
                    [],
                    $editUrl,
                );
            }

            if ($graduation->exit_type === GraduationExitType::Graduated) {
                if (blank($graduation->national_diploma_number)) {
                    $itemBlockers[] = $this->makeBlocker(
                        FeederEntityType::Graduation,
                        $graduation->id,
                        $label,
                        'missing_national_diploma_number',
                        'feeder.preflight.reasons.missing_national_diploma_number',
                        [],
                        $editUrl,
                    );
                }

                $finalGpa = (float) $graduation->final_gpa;
                if ($finalGpa <= 0.0 || $finalGpa > 4.0) {
                    $itemBlockers[] = $this->makeBlocker(
                        FeederEntityType::Graduation,
                        $graduation->id,
                        $label,
                        'invalid_graduation_gpa',
                        'feeder.preflight.reasons.invalid_graduation_gpa',
                        ['gpa' => number_format($finalGpa, 2)],
                        $editUrl,
                    );
                }
            }

            if ($itemBlockers === []) {
                $readyIds[] = $graduation->id;
            } else {
                $blockedIds[] = $graduation->id;
                $blockers = array_merge($blockers, $itemBlockers);
            }
        }

        return $this->buildReport(
            FeederEntityType::Graduation,
            $graduations->count(),
            $syncedCount,
            $readyIds,
            $blockedIds,
            $blockers,
        );
    }

    /**
     * Check whether a letter grade and grade point exist in the active grade scales for the student's study program.
     *
     * @param  Collection<int, GradeScale>  $activeScales
     */
    private function matchesGradeScale(
        Collection $activeScales,
        ?int $studyProgramId,
        string $gradeLetter,
        float $gradePoint,
    ): bool {
        $programScales = $studyProgramId !== null
            ? $activeScales->where('study_program_id', $studyProgramId)
            : collect();

        $applicableScales = $programScales->isNotEmpty()
            ? $programScales
            : $activeScales->whereNull('study_program_id');

        if ($applicableScales->isEmpty()) {
            return true;
        }

        return $applicableScales->contains(static function (GradeScale $scale) use ($gradeLetter, $gradePoint): bool {
            return strtoupper(trim($scale->grade_letter)) === strtoupper(trim($gradeLetter))
                && abs((float) $scale->grade_point - $gradePoint) < 0.01;
        });
    }

    /**
     * Construct a standardized pre-flight blocker entry.
     *
     * @param  array<string, mixed>  $params
     * @return array{
     *     entity_type: string,
     *     entity_label: string,
     *     entity_id: int,
     *     record_label: string,
     *     code: string,
     *     message_key: string,
     *     message: string,
     *     edit_url: ?string
     * }
     */
    private function makeBlocker(
        FeederEntityType $entityType,
        int $entityId,
        string $recordLabel,
        string $code,
        string $messageKey,
        array $params,
        ?string $editUrl,
    ): array {
        return [
            'entity_type' => $entityType->value,
            'entity_label' => $entityType->getLabel(),
            'entity_id' => $entityId,
            'record_label' => $recordLabel,
            'code' => $code,
            'message_key' => $messageKey,
            'message' => (string) __($messageKey, $params),
            'edit_url' => $editUrl,
        ];
    }

    /**
     * Build the structured per-entity pre-flight summary array including recent failed sync log count.
     *
     * @param  list<int>  $readyIds
     * @param  list<int>  $blockedIds
     * @param  list<array<string, mixed>>  $blockers
     * @return array<string, mixed>
     */
    private function buildReport(
        FeederEntityType $entityType,
        int $totalCount,
        int $syncedCount,
        array $readyIds,
        array $blockedIds,
        array $blockers,
    ): array {
        $failedCount = FeederSyncLog::query()
            ->where('entity_type', $entityType->value)
            ->where('status', FeederLogStatus::Failed->value)
            ->distinct('entity_id')
            ->count('entity_id');

        return [
            'entity_type' => $entityType->value,
            'total_count' => $totalCount,
            'synced_count' => $syncedCount,
            'not_synced_count' => max(0, $totalCount - $syncedCount),
            'ready_count' => count($readyIds),
            'blocked_count' => count($blockedIds),
            'failed_count' => $failedCount,
            'ready_ids' => $readyIds,
            'blocked_ids' => $blockedIds,
            'blockers' => $blockers,
        ];
    }

    /**
     * Safely resolve a Filament admin panel resource URL without throwing outside HTTP requests.
     *
     * @param  class-string  $resourceClass
     * @param  array<string, mixed>  $parameters
     */
    private function safeResourceUrl(string $resourceClass, string $page, array $parameters = []): ?string
    {
        try {
            return $resourceClass::getUrl($page, $parameters, panel: 'academic');
        } catch (Throwable) {
            return null;
        }
    }
}
