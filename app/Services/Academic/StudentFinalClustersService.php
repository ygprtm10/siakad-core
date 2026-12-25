<?php

namespace App\Services\Academic;

use App\Enums\Gender;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Course;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentAdmissionProfile;
use App\Models\Academic\StudentGraduation;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefCurriculumYear;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Reusable business & view-model service powering the final 3 StudentResource sub-navigation clusters:
 * - Sunting KRS (ManageStudentKrsEdits, CreateStudentKrsEdit, ViewStudentKrsEdit, EditStudentKrsEdit)
 * - Riwayat Pendaftaran (ViewStudentAdmissionHistory)
 * - Wisuda (ViewStudentGraduation)
 *
 * All helper methods are public for cross-service & page reuse with zero @php in Blade.
 */
class StudentFinalClustersService
{
    public function __construct(
        public readonly StudentAcademicProgressService $progressService,
        public readonly LectureClassGradingService $gradingService,
    ) {}

    /**
     * Resolve the currently active academic period (is_active = true, fallback latest code desc).
     */
    public function resolveActivePeriod(): ?AcademicPeriod
    {
        return AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->first()
            ?? AcademicPeriod::query()
                ->orderByDesc('code')
                ->first();
    }

    /**
     * Enforce SEVIMA's exact Sunting KRS period rule:
     * Returns true ONLY for past periods strictly before the active period (period < active_period).
     * Active or future periods (period >= active_period) lock direct grade entry/editing.
     */
    public function isPeriodEditableForGrades(AcademicPeriod $period): bool
    {
        $activePeriod = $this->resolveActivePeriod();

        if (! $activePeriod instanceof AcademicPeriod) {
            return false;
        }

        return strcmp((string) $period->code, (string) $activePeriod->code) < 0;
    }

    /**
     * Convenience wrapper evaluating period grade-editability by period ID.
     */
    public function isPeriodIdEditableForGrades(?int $academicPeriodId): bool
    {
        if ($academicPeriodId === null || $academicPeriodId <= 0) {
            return false;
        }

        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return false;
        }

        return $this->isPeriodEditableForGrades($period);
    }

    /**
     * Build complete logic-free list data for Sunting KRS (ManageStudentKrsEdits).
     *
     * @return array<string, mixed>
     */
    public function buildKrsEditListData(Student $student, ?int $academicPeriodId): array
    {
        $period = $this->progressService->resolveTargetPeriodForStudent($student, $academicPeriodId);
        $periodId = $period?->getKey();
        $isEditable = $period instanceof AcademicPeriod ? $this->isPeriodEditableForGrades($period) : false;

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $periodId !== null
            ? $this->progressService->queryStudentEnrollments($student)
                ->whereHas('lectureClass', static fn ($q) => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
                ->get()
                ->sort(static function (LectureClassEnrollment $a, LectureClassEnrollment $b): int {
                    $codeCmp = strcmp(
                        (string) ($a->lectureClass?->course?->code ?? ''),
                        (string) ($b->lectureClass?->course?->code ?? ''),
                    );
                    if ($codeCmp !== 0) {
                        return $codeCmp;
                    }

                    return strcmp(
                        (string) ($a->lectureClass?->name ?? ''),
                        (string) ($b->lectureClass?->name ?? ''),
                    );
                })
                ->values()
            : collect();

        $rows = [];
        $totalSks = 0;
        $no = 1;

        foreach ($enrollments as $enrollment) {
            /** @var LectureClass|null $class */
            $class = $enrollment->lectureClass;
            /** @var Course|null $course */
            $course = $class?->course;

            $credits = $this->progressService->resolveEnrollmentCredits($enrollment);
            $totalSks += $credits;

            $isValidLocked = $enrollment->effective_grade_locked;
            $isPassed = $enrollment->is_passed !== null
                ? (bool) $enrollment->is_passed
                : ($enrollment->grade_point !== null && (float) $enrollment->grade_point >= 1.00);

            $rows[] = [
                'no' => $no++,
                'id' => (int) $enrollment->getKey(),
                'curriculum_year' => (string) ($class?->curriculum_year ?: $course?->curriculum_year ?: $student->curriculum_year ?: '-'),
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'class_name' => (string) ($class?->name ?? '-'),
                'credits' => $credits,
                'numeric_score_formatted' => $enrollment->final_score !== null
                    ? number_format((float) $enrollment->final_score, 2, ',', '.')
                    : '-',
                'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
                'grade_point_formatted' => $enrollment->grade_point !== null
                    ? number_format((float) $enrollment->grade_point, 2, ',', '.')
                    : '-',
                'is_valid_locked' => $isValidLocked,
                'is_passed' => $isPassed,
                'is_krs_edited' => (bool) ($enrollment->is_krs_edited ?? false),
                'view_url' => StudentResource::getUrl('view-krs-edit', [
                    'record' => $student,
                    'enrollment' => $enrollment->getKey(),
                ], panel: 'academic'),
                'edit_url' => StudentResource::getUrl('edit-krs-edit', [
                    'record' => $student,
                    'enrollment' => $enrollment->getKey(),
                ], panel: 'academic'),
            ];
        }

        return [
            'period_id' => $periodId !== null ? (int) $periodId : null,
            'period_code' => (string) ($period?->code ?? '-'),
            'period_name' => (string) ($period?->name ?? '-'),
            'is_period_editable' => $isEditable,
            'rows' => $rows,
            'total_sks' => $totalSks,
        ];
    }

    /**
     * Build logic-free detail view data for ViewStudentKrsEdit and read-only sections of EditStudentKrsEdit.
     *
     * @return array<string, mixed>
     */
    public function buildKrsEnrollmentDetailData(LectureClassEnrollment $enrollment): array
    {
        $enrollment->loadMissing(['lectureClass.academicPeriod', 'lectureClass.course', 'student']);

        $class = $enrollment->lectureClass;
        $period = $class?->academicPeriod;
        $course = $class?->course;

        $courseLabel = $course instanceof Course
            ? sprintf('%s - %s (%d SKS)', $course->code, $course->name, $this->progressService->resolveEnrollmentCredits($enrollment))
            : '-';

        $isPeriodEditable = $period instanceof AcademicPeriod
            ? $this->isPeriodEditableForGrades($period)
            : false;

        $isPassed = $enrollment->is_passed !== null
            ? (bool) $enrollment->is_passed
            : ($enrollment->grade_point !== null && (float) $enrollment->grade_point >= 1.00);

        return [
            'id' => (int) $enrollment->getKey(),
            'period_id' => $period?->getKey() !== null ? (int) $period->getKey() : null,
            'period_label' => $period instanceof AcademicPeriod
                ? sprintf('%s - %s', $period->code, $period->name)
                : '-',
            'curriculum_year' => (string) ($class?->curriculum_year ?: $course?->curriculum_year ?: $enrollment->student?->curriculum_year ?: '-'),
            'course_label' => $courseLabel,
            'class_name' => (string) ($class?->name ?? '-'),
            'numeric_score_formatted' => $enrollment->final_score !== null
                ? number_format((float) $enrollment->final_score, 2, ',', '.')
                : '-',
            'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
            'grade_point_formatted' => $enrollment->grade_point !== null
                ? number_format((float) $enrollment->grade_point, 2, ',', '.')
                : '-',
            'is_passed' => $isPassed,
            'is_default_grade' => (bool) ($enrollment->is_default_grade ?? false),
            'is_retake' => (bool) ($enrollment->is_retake ?? false),
            'is_grade_deferred' => (bool) ($enrollment->is_grade_deferred ?? false),
            'is_krs_edited' => (bool) ($enrollment->is_krs_edited ?? false),
            'is_valid_locked' => $enrollment->effective_grade_locked,
            'is_period_editable' => $isPeriodEditable,
        ];
    }

    /**
     * Resolve selectable curriculum year options (latest descending).
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(Student $student): array
    {
        $years = collect();

        if (Schema::hasTable('ref_curriculum_years')) {
            $years = $years->merge(RefCurriculumYear::query()->pluck('year'));
        }

        if (Schema::hasTable('lecture_classes')) {
            $years = $years->merge(
                LectureClass::query()->withoutUnitScope()->distinct()->pluck('curriculum_year'),
            );
        }

        if (filled($student->curriculum_year)) {
            $years->push((string) $student->curriculum_year);
        }

        $normalized = $years
            ->map(static fn (mixed $y): string => trim((string) $y))
            ->filter(static fn (string $y): bool => $y !== '')
            ->unique()
            ->sortDesc()
            ->values();

        if ($normalized->isEmpty()) {
            $normalized = collect(['2026']);
        }

        return $normalized->mapWithKeys(static fn (string $year): array => [$year => $year])->all();
    }

    /**
     * Resolve courses offered as LectureClasses for the selected academic period & curriculum year.
     *
     * @return array<int, string>
     */
    public function getCourseOptionsForPeriodAndCurriculum(?int $academicPeriodId, ?string $curriculumYear): array
    {
        if ($academicPeriodId === null || $academicPeriodId <= 0) {
            return [];
        }

        $query = LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->with('course');

        if (filled($curriculumYear)) {
            $trimmedYear = trim((string) $curriculumYear);
            $query->where(static function ($q) use ($trimmedYear): void {
                $q->where('curriculum_year', $trimmedYear)
                    ->orWhereHas('course', static fn ($cq) => $cq->withoutUnitScope()->where('curriculum_year', $trimmedYear));
            });
        }

        /** @var Collection<int, Course> $courses */
        $courses = $query->get()
            ->pluck('course')
            ->filter(static fn (mixed $c): bool => $c instanceof Course)
            ->unique('id')
            ->sortBy('code')
            ->values();

        return $courses->mapWithKeys(static function (Course $course): array {
            $credits = (int) round((float) ($course->credits ?: $course->total_credits ?: 0));

            return [
                (int) $course->getKey() => sprintf('%s - %s (%d SKS)', $course->code, $course->name, $credits),
            ];
        })->all();
    }

    /**
     * Resolve selectable LectureClass options for the chosen period and course.
     *
     * @return array<int, string>
     */
    public function getLectureClassOptionsForPeriodAndCourse(?int $academicPeriodId, ?int $courseId): array
    {
        if ($academicPeriodId === null || $academicPeriodId <= 0 || $courseId === null || $courseId <= 0) {
            return [];
        }

        return LectureClass::query()
            ->withoutUnitScope()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->where('course_id', $courseId)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static fn (LectureClass $class): array => [
                (int) $class->getKey() => sprintf(
                    '%s (%d/%d)',
                    (string) $class->name,
                    (int) ($class->enrolled_count ?? 0),
                    (int) ($class->capacity ?? 0),
                ),
            ])
            ->all();
    }

    /**
     * Resolve parallel class options for the same academic period and course as the given enrollment.
     *
     * @return array<int, string>
     */
    public function getParallelClassOptionsForEnrollment(LectureClassEnrollment $enrollment): array
    {
        $enrollment->loadMissing('lectureClass');
        $class = $enrollment->lectureClass;

        if (! $class instanceof LectureClass) {
            return [];
        }

        return $this->getLectureClassOptionsForPeriodAndCourse(
            (int) $class->ref_academic_period_id,
            (int) $class->course_id,
        );
    }

    /**
     * Resolve grade letter options for a LectureClass from its active grading scale.
     *
     * @return array<string, string>
     */
    public function getGradeLetterOptionsForClass(?LectureClass $class): array
    {
        $scales = $class instanceof LectureClass
            ? $this->gradingService->resolveClassGradeScales($class)
            : [];

        if ($scales === []) {
            $defaultGrades = [
                'A' => 'A (4,00)',
                'A-' => 'A- (3,75)',
                'B+' => 'B+ (3,50)',
                'B' => 'B (3,00)',
                'B-' => 'B- (2,75)',
                'C+' => 'C+ (2,50)',
                'C' => 'C (2,00)',
                'D' => 'D (1,00)',
                'E' => 'E (0,00)',
            ];

            return $defaultGrades;
        }

        $options = [];
        foreach ($scales as $scale) {
            $grade = (string) $scale['grade'];
            $point = number_format((float) $scale['grade_point'], 2, ',', '.');
            $options[$grade] = sprintf('%s (%s)', $grade, $point);
        }

        return $options;
    }

    /**
     * Map a numeric score (0..100) to grade_letter, grade_point, and is_passed via LectureClassGradingService.
     *
     * @return array{grade_letter: ?string, grade_point: ?float, is_passed: ?bool}
     */
    public function resolveGradeFromNumericScore(?LectureClass $class, mixed $numericScore): array
    {
        if ($numericScore === null || $numericScore === '' || ! is_numeric($numericScore)) {
            return [
                'grade_letter' => null,
                'grade_point' => null,
                'is_passed' => null,
            ];
        }

        $score = round(min(100.0, max(0.0, (float) $numericScore)), 2);
        $scales = $class instanceof LectureClass
            ? $this->gradingService->resolveClassGradeScales($class)
            : [];

        $matched = $scales !== [] ? $this->gradingService->matchScaleForScore($score, $scales) : null;

        if ($matched === null) {
            return $this->fallbackGradeFromNumericScore($score);
        }

        $point = round((float) $matched['grade_point'], 2);

        return [
            'grade_letter' => (string) $matched['grade'],
            'grade_point' => $point,
            'is_passed' => $point >= 1.00,
        ];
    }

    /**
     * Map a manually selected grade letter to grade_point and is_passed via class grading scale.
     *
     * @return array{grade_point: ?float, is_passed: ?bool}
     */
    public function resolveGradePointFromLetter(?LectureClass $class, ?string $gradeLetter): array
    {
        $normalized = strtoupper(trim((string) $gradeLetter));

        if ($normalized === '') {
            return ['grade_point' => null, 'is_passed' => null];
        }

        if ($class instanceof LectureClass) {
            foreach ($this->gradingService->resolveClassGradeScales($class) as $scale) {
                if (strtoupper(trim((string) $scale['grade'])) === $normalized) {
                    $point = round((float) $scale['grade_point'], 2);

                    return [
                        'grade_point' => $point,
                        'is_passed' => $point >= 1.00,
                    ];
                }
            }
        }

        $fallbackPoints = [
            'A' => 4.00,
            'A-' => 3.75,
            'B+' => 3.50,
            'B' => 3.00,
            'B-' => 2.75,
            'C+' => 2.50,
            'C' => 2.00,
            'C-' => 1.75,
            'D+' => 1.50,
            'D' => 1.00,
            'E' => 0.00,
        ];

        $point = $fallbackPoints[$normalized] ?? null;

        return [
            'grade_point' => $point,
            'is_passed' => $point !== null ? $point >= 1.00 : null,
        ];
    }

    /**
     * Add a student to a LectureClass via Sunting KRS inside a DB transaction.
     * Enforces duplicate enrollment checks, syncs enrolled_count, and ONLY applies grade inputs
     * when the target class period is a past period (period < active_period).
     *
     * @param  array<string, mixed>  $data
     */
    public function addStudentToClassViaSuntingKrs(Student $student, array $data): LectureClassEnrollment
    {
        $classId = (int) ($data['lecture_class_id'] ?? 0);

        if ($classId <= 0) {
            throw new InvalidArgumentException(__('academic.student_krs_edits.errors.class_required'));
        }

        return DB::transaction(function () use ($student, $classId, $data): LectureClassEnrollment {
            /** @var LectureClass $class */
            $class = LectureClass::query()
                ->withoutUnitScope()
                ->with(['academicPeriod', 'course'])
                ->lockForUpdate()
                ->findOrFail($classId);

            $duplicateExists = LectureClassEnrollment::query()
                ->where('lecture_class_id', $class->getKey())
                ->where(static function ($q) use ($student): void {
                    $q->where('student_id', $student->getKey());
                    if (filled($student->nim)) {
                        $q->orWhere('student_nim', (string) $student->nim);
                    }
                })
                ->exists();

            if ($duplicateExists) {
                throw new InvalidArgumentException(__('academic.student_krs_edits.errors.already_enrolled'));
            }

            $attributes = [
                'lecture_class_id' => $class->getKey(),
                'student_id' => $student->getKey(),
                'student_nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program_id' => $student->study_program_id ?? $class->study_program_id,
                'entry_year' => (string) $student->getCohortYear(),
                'krs_status' => LectureClassEnrollment::KRS_STATUS_APPROVED,
                'is_krs_edited' => false,
                'is_default_grade' => false,
                'is_grade_deferred' => false,
                'is_grade_locked_override' => null,
            ];

            $period = $class->academicPeriod;
            $isPastPeriod = $period instanceof AcademicPeriod && $this->isPeriodEditableForGrades($period);

            if ($isPastPeriod && $this->hasAnyGradeMutationInput($data)) {
                $attributes = array_merge($attributes, $this->resolvePastPeriodGradeAttributes($class, $data));
            }

            $enrollment = LectureClassEnrollment::query()->create($attributes);

            $class->forceFill([
                'enrolled_count' => $class->enrollments()->count(),
            ])->save();

            return $enrollment->fresh(['lectureClass.academicPeriod', 'lectureClass.course']) ?? $enrollment;
        });
    }

    /**
     * Update a student's KRS enrollment via Sunting KRS inside a DB transaction.
     * - Always allows switching lecture_class_id to a parallel class in the same period & course,
     *   syncing enrolled_count on both old and new classes cleanly.
     * - ONLY mutates grades & status flags when period < active_period (and auto-flags is_krs_edited = true).
     * - On active or future periods (period >= active_period), strictly ignores/guards any grade mutation server-side!
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStudentKrsEnrollment(LectureClassEnrollment $enrollment, array $data): LectureClassEnrollment
    {
        return DB::transaction(function () use ($enrollment, $data): LectureClassEnrollment {
            /** @var LectureClassEnrollment $lockedEnrollment */
            $lockedEnrollment = LectureClassEnrollment::query()
                ->with(['lectureClass.academicPeriod', 'lectureClass.course', 'student'])
                ->whereKey($enrollment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            /** @var LectureClass $oldClass */
            $oldClass = LectureClass::query()
                ->withoutUnitScope()
                ->with(['academicPeriod', 'course'])
                ->lockForUpdate()
                ->findOrFail($lockedEnrollment->lecture_class_id);

            $activeClass = $oldClass;
            $requestedClassId = isset($data['lecture_class_id']) && is_numeric($data['lecture_class_id'])
                ? (int) $data['lecture_class_id']
                : (int) $oldClass->getKey();

            $classChanged = false;

            if ($requestedClassId > 0 && $requestedClassId !== (int) $oldClass->getKey()) {
                /** @var LectureClass $newClass */
                $newClass = LectureClass::query()
                    ->withoutUnitScope()
                    ->with(['academicPeriod', 'course'])
                    ->lockForUpdate()
                    ->findOrFail($requestedClassId);

                if (
                    (int) $newClass->ref_academic_period_id !== (int) $oldClass->ref_academic_period_id
                    || (int) $newClass->course_id !== (int) $oldClass->course_id
                ) {
                    throw new InvalidArgumentException(__('academic.student_krs_edits.errors.invalid_parallel_class'));
                }

                $duplicateInTarget = LectureClassEnrollment::query()
                    ->where('lecture_class_id', $newClass->getKey())
                    ->where('id', '!=', $lockedEnrollment->getKey())
                    ->where(static function ($q) use ($lockedEnrollment): void {
                        if ($lockedEnrollment->student_id !== null) {
                            $q->where('student_id', $lockedEnrollment->student_id);
                        }
                        if (filled($lockedEnrollment->student_nim)) {
                            $q->orWhere('student_nim', (string) $lockedEnrollment->student_nim);
                        }
                    })
                    ->exists();

                if ($duplicateInTarget) {
                    throw new InvalidArgumentException(__('academic.student_krs_edits.errors.already_enrolled'));
                }

                $lockedEnrollment->lecture_class_id = $newClass->getKey();
                $activeClass = $newClass;
                $classChanged = true;
            }

            $period = $activeClass->academicPeriod;
            $isPastPeriod = $period instanceof AcademicPeriod && $this->isPeriodEditableForGrades($period);

            // Server-side SEVIMA period guard: NEVER allow grade/flag changes on active or future periods
            if ($isPastPeriod) {
                $gradeUpdates = $this->resolvePastPeriodGradeAttributes($activeClass, $data, $lockedEnrollment);
                $lockedEnrollment->forceFill($gradeUpdates);
            }

            $lockedEnrollment->save();

            if ($classChanged) {
                $oldClass->forceFill([
                    'enrolled_count' => $oldClass->enrollments()->count(),
                ])->save();

                $activeClass->forceFill([
                    'enrolled_count' => $activeClass->enrollments()->count(),
                ])->save();
            }

            return $lockedEnrollment->fresh(['lectureClass.academicPeriod', 'lectureClass.course']) ?? $lockedEnrollment;
        });
    }

    /**
     * Delete a student's KRS enrollment and synchronize lecture_classes.enrolled_count cleanly.
     */
    public function deleteStudentKrsEnrollment(LectureClassEnrollment $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            /** @var LectureClassEnrollment $locked */
            $locked = LectureClassEnrollment::query()
                ->whereKey($enrollment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $classId = (int) $locked->lecture_class_id;
            $locked->delete();

            /** @var LectureClass|null $class */
            $class = LectureClass::query()
                ->withoutUnitScope()
                ->whereKey($classId)
                ->lockForUpdate()
                ->first();

            if ($class instanceof LectureClass) {
                $class->forceFill([
                    'enrolled_count' => $class->enrollments()->count(),
                ])->save();
            }
        });
    }

    /**
     * Build complete logic-free view data for Riwayat Pendaftaran (ViewStudentAdmissionHistory),
     * merging student_admission_profiles with fallback fields from academic_students.
     *
     * @return array<string, mixed>
     */
    public function buildAdmissionHistoryViewData(Student $student): array
    {
        $student->loadMissing([
            'admissionProfile',
            'entryPeriod',
            'religion',
            'domicileRegency',
            'ktpRegency',
            'occupation',
            'school',
        ]);

        /** @var StudentAdmissionProfile|null $profile */
        $profile = Schema::hasTable('student_admission_profiles')
            ? $student->admissionProfile
            : null;

        $genderLabel = '-';
        if ($student->gender instanceof Gender) {
            $genderLabel = $student->gender->getLabel();
        } elseif (filled($student->gender)) {
            $genderEnum = Gender::tryFrom((string) $student->gender);
            $genderLabel = $genderEnum instanceof Gender ? $genderEnum->getLabel() : (string) $student->gender;
        }

        $birthDateDisplay = $student->birth_date !== null
            ? $student->birth_date->locale(app()->getLocale())->translatedFormat('d F Y')
            : '-';

        $registeredAtDisplay = $profile?->registered_at !== null
            ? $profile->registered_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i')
            : ($student->entry_date !== null
                ? $student->entry_date->locale(app()->getLocale())->translatedFormat('d F Y')
                : '-');

        $activatedAtDisplay = $profile?->account_activated_at !== null
            ? $profile->account_activated_at->locale(app()->getLocale())->translatedFormat('d F Y, H:i')
            : '-';

        $periodLabel = filled($profile?->admission_period_label)
            ? (string) $profile->admission_period_label
            : ($student->entryPeriod !== null
                ? sprintf('%s - %s', $student->entryPeriod->code, $student->entryPeriod->name)
                : (string) ($student->entry_period_code ?: '-'));

        $addressFallback = $student->domicile_address
            ?: ($student->ktp_address ?: ($student->street_address ?: $student->address));
        $rtFallback = $student->domicile_rt ?: ($student->ktp_rt ?: $student->rt);
        $rwFallback = $student->domicile_rw ?: ($student->ktp_rw ?: $student->rw);
        $hamletFallback = $student->domicile_hamlet ?: $student->ktp_hamlet;
        $regencyFallback = $student->domicileRegency?->name ?: $student->ktpRegency?->name;
        $postalFallback = $student->domicile_postal_code ?: ($student->ktp_postal_code ?: $student->postal_code);

        return [
            'has_profile' => $profile instanceof StudentAdmissionProfile,
            'header_left' => [
                'applicant_code' => $this->dashIfBlank($profile?->applicant_code ?: $student->nim),
                'program_type' => $this->dashIfBlank($profile?->program_type),
                'nim' => $this->dashIfBlank($student->nim),
                'full_name' => $this->dashIfBlank($student->full_name),
                'birth_place' => $this->dashIfBlank($student->birth_place),
                'birth_date' => $birthDateDisplay,
                'gender' => $genderLabel,
                'religion' => $this->dashIfBlank($student->religion?->name),
            ],
            'header_right' => [
                'period' => $this->dashIfBlank($periodLabel),
                'registered_at' => $registeredAtDisplay,
                'account_activated_at' => $activatedAtDisplay,
                'is_account_active' => $profile instanceof StudentAdmissionProfile ? (bool) $profile->is_account_active : true,
                'is_finalized' => $profile instanceof StudentAdmissionProfile ? (bool) $profile->is_finalized : true,
                'is_online_registration' => $profile instanceof StudentAdmissionProfile ? (bool) $profile->is_online_registration : true,
                'is_kip_recipient' => $profile instanceof StudentAdmissionProfile ? (bool) $profile->is_kip_recipient : false,
                'recommender_name' => $this->dashIfBlank($profile?->recommender_name),
            ],
            'tabs' => [
                'pelengkap' => [
                    'left' => [
                        'nik' => $this->dashIfBlank($profile?->nik ?: ($student->nik ?: $student->national_id_number)),
                        'kk_number' => $this->dashIfBlank($profile?->kk_number ?: $student->family_card_number),
                        'email' => $this->dashIfBlank($profile?->email ?: ($student->personal_email ?: ($student->email ?: $student->campus_email))),
                        'telephone' => $this->dashIfBlank($profile?->telephone ?: $student->phone),
                    ],
                    'right' => [
                        'mobile_phone' => $this->dashIfBlank($profile?->mobile_phone ?: ($student->mobile_phone ?: $student->phone)),
                        'nisn' => $this->dashIfBlank($profile?->nisn ?: ($student->nisn ?: $student->national_student_id)),
                        'npsn' => $this->dashIfBlank($profile?->npsn ?: $student->school?->npsn),
                    ],
                ],
                'domisili' => [
                    'left' => [
                        'address' => $this->dashIfBlank($profile?->address ?: $addressFallback),
                        'rt' => $this->dashIfBlank($profile?->rt ?: $rtFallback),
                        'rw' => $this->dashIfBlank($profile?->rw ?: $rwFallback),
                        'hamlet' => $this->dashIfBlank($profile?->hamlet ?: $hamletFallback),
                    ],
                    'right' => [
                        'regency_city' => $this->dashIfBlank($profile?->regency_city ?: $regencyFallback),
                        'country' => $this->dashIfBlank($profile?->country ?: 'IDN - Indonesia'),
                        'postal_code' => $this->dashIfBlank($profile?->postal_code ?: $postalFallback),
                    ],
                ],
                'pesantren' => [
                    'left' => [
                        'has_pesantren_history' => $profile instanceof StudentAdmissionProfile ? (bool) $profile->has_pesantren_history : false,
                        'pesantren_name' => $this->dashIfBlank($profile?->pesantren_name),
                    ],
                    'right' => [
                        'pesantren_duration_years' => $profile?->pesantren_duration_years !== null
                            ? (string) $profile->pesantren_duration_years
                            : '-',
                        'pesantren_address' => $this->dashIfBlank($profile?->pesantren_address),
                    ],
                ],
                'pekerjaan' => [
                    'left' => [
                        'occupation' => $this->dashIfBlank($profile?->occupation ?: $student->occupation?->name),
                    ],
                    'right' => [
                        'workplace' => $this->dashIfBlank($profile?->workplace ?: $student->employer_name),
                    ],
                ],
            ],
        ];
    }

    /**
     * Build complete logic-free view data for Wisuda (ViewStudentGraduation).
     *
     * @return array{is_scheduled: bool, unscheduled_message: string, graduation: ?array<string, mixed>}
     */
    public function buildGraduationViewData(Student $student): array
    {
        /** @var StudentGraduation|null $graduation */
        $graduation = Schema::hasTable('student_graduations')
            ? $student->studentGraduation()->first()
            : null;

        $unscheduledMessage = __('academic.student_graduation.unscheduled_alert', [
            'nim' => (string) $student->nim,
            'name' => (string) $student->full_name,
        ]);

        if (! $graduation instanceof StudentGraduation) {
            return [
                'is_scheduled' => false,
                'unscheduled_message' => $unscheduledMessage,
                'graduation' => null,
            ];
        }

        $attendanceStatus = (string) ($graduation->attendance_status ?: StudentGraduation::ATTENDANCE_CONFIRMED);
        $validationStatus = (string) ($graduation->validation_status ?: StudentGraduation::VALIDATION_VALID);

        $attendanceColor = match ($attendanceStatus) {
            StudentGraduation::ATTENDANCE_CONFIRMED => 'success',
            StudentGraduation::ATTENDANCE_ABSENT => 'danger',
            default => 'warning',
        };

        $validationColor = match ($validationStatus) {
            StudentGraduation::VALIDATION_VALID => 'success',
            default => 'warning',
        };

        return [
            'is_scheduled' => true,
            'unscheduled_message' => $unscheduledMessage,
            'graduation' => [
                'id' => (int) $graduation->getKey(),
                'graduation_period_name' => $this->dashIfBlank($graduation->graduation_period_name),
                'session_group' => $this->dashIfBlank($graduation->session_group),
                'graduation_date' => $graduation->graduation_date !== null
                    ? $graduation->graduation_date->locale(app()->getLocale())->translatedFormat('d F Y')
                    : '-',
                'venue' => $this->dashIfBlank($graduation->venue),
                'seat_number' => $this->dashIfBlank($graduation->seat_number),
                'registered_at' => $graduation->registered_at !== null
                    ? $graduation->registered_at->locale(app()->getLocale())->translatedFormat('d F Y')
                    : '-',
                'yudisium_period_name' => $this->dashIfBlank($graduation->yudisium_period_name),
                'yudisium_sk_number' => $this->dashIfBlank($graduation->yudisium_sk_number),
                'graduated_at' => $graduation->graduated_at !== null
                    ? $graduation->graduated_at->locale(app()->getLocale())->translatedFormat('d F Y')
                    : '-',
                'graduation_predicate' => $this->dashIfBlank($graduation->graduation_predicate),
                'gown_size' => $this->dashIfBlank($graduation->gown_size),
                'gown_size_raw' => $graduation->gown_size,
                'invitation_count' => (int) ($graduation->invitation_count ?? 2),
                'attendance_status' => $attendanceStatus,
                'attendance_status_label' => __('academic.student_graduation.attendance_statuses.'.$attendanceStatus),
                'attendance_status_color' => $attendanceColor,
                'validation_status' => $validationStatus,
                'validation_status_label' => __('academic.student_graduation.validation_statuses.'.$validationStatus),
                'validation_status_color' => $validationColor,
                'notes' => $this->dashIfBlank($graduation->notes),
                'notes_raw' => $graduation->notes,
            ],
        ];
    }

    /**
     * Update editable ceremony logistics fields (gown size, invitations, attendance, validation, notes)
     * on an existing scheduled StudentGraduation record inside a DB transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateStudentGraduationDetails(Student $student, array $data): StudentGraduation
    {
        return DB::transaction(function () use ($student, $data): StudentGraduation {
            /** @var StudentGraduation|null $graduation */
            $graduation = StudentGraduation::query()
                ->where('student_id', $student->getKey())
                ->lockForUpdate()
                ->first();

            if (! $graduation instanceof StudentGraduation) {
                throw new InvalidArgumentException(__('academic.student_graduation.errors.not_scheduled'));
            }

            $gownSize = filled($data['gown_size'] ?? null) ? strtoupper(trim((string) $data['gown_size'])) : null;
            $invitations = isset($data['invitation_count']) && is_numeric($data['invitation_count'])
                ? max(0, min(20, (int) $data['invitation_count']))
                : (int) $graduation->invitation_count;

            $attendance = (string) ($data['attendance_status'] ?? $graduation->attendance_status);
            if (! array_key_exists($attendance, $this->getGraduationAttendanceOptions())) {
                $attendance = StudentGraduation::ATTENDANCE_CONFIRMED;
            }

            $validation = (string) ($data['validation_status'] ?? $graduation->validation_status);
            if (! array_key_exists($validation, $this->getGraduationValidationOptions())) {
                $validation = StudentGraduation::VALIDATION_VALID;
            }

            $graduation->forceFill([
                'gown_size' => $gownSize,
                'invitation_count' => $invitations,
                'attendance_status' => $attendance,
                'validation_status' => $validation,
                'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            ])->save();

            return $graduation->fresh() ?? $graduation;
        });
    }

    /**
     * Selectable gown size options for Wisuda Edit modal.
     *
     * @return array<string, string>
     */
    public function getGraduationGownSizeOptions(): array
    {
        return [
            'S' => 'S',
            'M' => 'M',
            'L' => 'L',
            'XL' => 'XL',
            'XXL' => 'XXL',
        ];
    }

    /**
     * Selectable attendance status options for Wisuda Edit modal.
     *
     * @return array<string, string>
     */
    public function getGraduationAttendanceOptions(): array
    {
        return [
            StudentGraduation::ATTENDANCE_CONFIRMED => __('academic.student_graduation.attendance_statuses.confirmed'),
            StudentGraduation::ATTENDANCE_PENDING => __('academic.student_graduation.attendance_statuses.pending'),
            StudentGraduation::ATTENDANCE_ABSENT => __('academic.student_graduation.attendance_statuses.absent'),
        ];
    }

    /**
     * Selectable validation status options for Wisuda Edit modal.
     *
     * @return array<string, string>
     */
    public function getGraduationValidationOptions(): array
    {
        return [
            StudentGraduation::VALIDATION_VALID => __('academic.student_graduation.validation_statuses.valid'),
            StudentGraduation::VALIDATION_PENDING => __('academic.student_graduation.validation_statuses.pending'),
        ];
    }

    /**
     * Determine whether any grade or status flag input was supplied on past-period Sunting KRS create.
     *
     * @param  array<string, mixed>  $data
     */
    public function hasAnyGradeMutationInput(array $data): bool
    {
        return filled($data['final_score'] ?? null)
            || filled($data['grade_letter'] ?? null)
            || filter_var($data['is_passed'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || filter_var($data['is_default_grade'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || filter_var($data['is_grade_deferred'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || filter_var($data['is_valid_locked'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Compute normalized grade & status columns for past-period Sunting KRS persistence
     * and automatically flag is_krs_edited = true.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function resolvePastPeriodGradeAttributes(
        LectureClass $class,
        array $data,
        ?LectureClassEnrollment $existing = null,
    ): array {
        $rawScore = $data['final_score'] ?? null;
        $finalScore = ($rawScore !== null && $rawScore !== '' && is_numeric($rawScore))
            ? round(min(100.0, max(0.0, (float) $rawScore)), 2)
            : null;

        $submittedLetter = filled($data['grade_letter'] ?? null)
            ? strtoupper(trim((string) $data['grade_letter']))
            : null;

        $resolvedFromScore = $finalScore !== null
            ? $this->resolveGradeFromNumericScore($class, $finalScore)
            : ['grade_letter' => null, 'grade_point' => null, 'is_passed' => null];

        $gradeLetter = $submittedLetter ?: $resolvedFromScore['grade_letter'];

        if ($submittedLetter !== null) {
            $fromLetter = $this->resolveGradePointFromLetter($class, $submittedLetter);
            $gradePoint = $fromLetter['grade_point'] ?? $resolvedFromScore['grade_point'];
            $derivedPassed = $fromLetter['is_passed'] ?? $resolvedFromScore['is_passed'];
        } else {
            $gradePoint = $resolvedFromScore['grade_point'];
            $derivedPassed = $resolvedFromScore['is_passed'];
        }

        $isPassed = array_key_exists('is_passed', $data) && $data['is_passed'] !== null
            ? filter_var($data['is_passed'], FILTER_VALIDATE_BOOLEAN)
            : $derivedPassed;

        $isDefaultGrade = array_key_exists('is_default_grade', $data)
            ? filter_var($data['is_default_grade'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($existing?->is_default_grade ?? false);

        $isGradeDeferred = array_key_exists('is_grade_deferred', $data)
            ? filter_var($data['is_grade_deferred'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($existing?->is_grade_deferred ?? false);

        $isValidLocked = array_key_exists('is_valid_locked', $data)
            ? filter_var($data['is_valid_locked'], FILTER_VALIDATE_BOOLEAN)
            : ($existing?->is_grade_locked_override);

        return [
            'final_score' => $finalScore,
            'grade_letter' => $gradeLetter,
            'grade_point' => $gradePoint,
            'is_passed' => $isPassed,
            'is_default_grade' => $isDefaultGrade,
            'is_grade_deferred' => $isGradeDeferred,
            'is_grade_locked_override' => $isValidLocked !== null ? (bool) $isValidLocked : null,
            'is_krs_edited' => true,
        ];
    }

    /**
     * Fallback standard Indonesian A-E scale when no database grading scale rows exist.
     *
     * @return array{grade_letter: string, grade_point: float, is_passed: bool}
     */
    public function fallbackGradeFromNumericScore(float $score): array
    {
        if ($score >= 85.0) {
            return ['grade_letter' => 'A', 'grade_point' => 4.00, 'is_passed' => true];
        }
        if ($score >= 75.0) {
            return ['grade_letter' => 'B+', 'grade_point' => 3.50, 'is_passed' => true];
        }
        if ($score >= 70.0) {
            return ['grade_letter' => 'B', 'grade_point' => 3.00, 'is_passed' => true];
        }
        if ($score >= 60.0) {
            return ['grade_letter' => 'C', 'grade_point' => 2.00, 'is_passed' => true];
        }
        if ($score >= 45.0) {
            return ['grade_letter' => 'D', 'grade_point' => 1.00, 'is_passed' => true];
        }

        return ['grade_letter' => 'E', 'grade_point' => 0.00, 'is_passed' => false];
    }

    /**
     * Format nullable strings cleanly with '-' fallback.
     */
    public function dashIfBlank(mixed $value): string
    {
        $text = trim((string) ($value ?? ''));

        return $text !== '' ? $text : '-';
    }
}
