<?php

namespace App\Services\Academic;

use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Models\Academic\Course;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Academic\Student;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyLeave;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Reusable business & view-model service powering 5 StudentResource sub-navigation pages:
 * - Kuesioner (ViewStudentQuestionnaires)
 * - Berhenti Studi (ManageStudentStudyLeaves)
 * - MK Mengulang (ViewStudentRepeatedCourses)
 * - Nilai Konversi (ViewStudentGradeConversions)
 * - Kurikulum Mahasiswa (ViewStudentCurriculum)
 *
 * All helper methods are public for cross-service & page reuse with zero @php in Blade.
 */
class StudentAcademicRecordsService
{
    public function __construct(
        public readonly StudentAcademicProgressService $progressService,
        public readonly StudentTranscriptAndKhsService $transcriptService,
    ) {}

    /**
     * Build complete logic-free view data for Kuesioner (ViewStudentQuestionnaires).
     *
     * @return array<string, mixed>
     */
    public function buildStudentQuestionnairesData(Student $student, ?int $academicPeriodId): array
    {
        $period = $this->progressService->resolveTargetPeriodForStudent($student, $academicPeriodId);
        $periodId = $period?->getKey();

        $activeQuestionIds = ($periodId !== null && Schema::hasTable('questionnaire_questions'))
            ? QuestionnaireQuestion::query()
                ->where('ref_academic_period_id', $periodId)
                ->where('is_active', true)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
            : collect();

        $isOpen = $activeQuestionIds->isNotEmpty();

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $periodId !== null
            ? $this->progressService->queryStudentEnrollments($student)
                ->whereHas('lectureClass', static fn ($q) => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                ->with([
                    'lectureClass.course',
                    'lectureClass.lecturers.employee',
                ])
                ->get()
                ->sortBy(static fn (LectureClassEnrollment $e): string => sprintf(
                    '%s-%s',
                    (string) ($e->lectureClass?->course?->code ?? ''),
                    (string) ($e->lectureClass?->name ?? ''),
                ))
                ->values()
            : collect();

        $enrollmentIds = $enrollments->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        /** @var Collection<string, Collection<int, LectureClassQuestionnaireAnswer>> $answersByPair */
        $answersByPair = ($enrollmentIds !== [] && Schema::hasTable('lecture_class_questionnaire_answers'))
            ? LectureClassQuestionnaireAnswer::query()
                ->whereIn('lecture_class_enrollment_id', $enrollmentIds)
                ->get()
                ->groupBy(static fn (LectureClassQuestionnaireAnswer $a): string => sprintf(
                    '%d-%d-%d',
                    (int) $a->lecture_class_id,
                    (int) $a->employee_id,
                    (int) $a->lecture_class_enrollment_id,
                ))
            : collect();

        $rows = [];
        $rowNo = 1;

        foreach ($enrollments as $enrollment) {
            /** @var LectureClass|null $class */
            $class = $enrollment->lectureClass;
            /** @var Course|null $course */
            $course = $class?->course;

            if (! $class instanceof LectureClass) {
                continue;
            }

            /** @var Collection<int, LectureClassLecturer> $lecturers */
            $lecturers = $class->lecturers;

            if ($lecturers->isEmpty()) {
                $rows[] = [
                    'no' => $rowNo++,
                    'course_code' => (string) ($course?->code ?? '-'),
                    'course_name' => (string) ($course?->name ?? '-'),
                    'class_name' => (string) ($class->name ?? '-'),
                    'lecturer_name' => '-',
                    'is_filled' => false,
                    'is_valid' => false,
                ];

                continue;
            }

            foreach ($lecturers as $assignment) {
                $employeeId = (int) $assignment->employee_id;
                $pairKey = sprintf('%d-%d-%d', (int) $class->getKey(), $employeeId, (int) $enrollment->getKey());
                /** @var Collection<int, LectureClassQuestionnaireAnswer> $pairAnswers */
                $pairAnswers = $answersByPair->get($pairKey, collect());

                $isFilled = $pairAnswers->isNotEmpty();
                $answeredQuestionIds = $pairAnswers->pluck('questionnaire_question_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->unique();

                $isValid = $isFilled
                    && (
                        $activeQuestionIds->isEmpty()
                        || $activeQuestionIds->diff($answeredQuestionIds)->isEmpty()
                    );

                $lecturerName = $assignment->employee !== null
                    ? (string) ($assignment->employee->full_name_with_titles ?: $assignment->employee->full_name)
                    : '-';

                $rows[] = [
                    'no' => $rowNo++,
                    'course_code' => (string) ($course?->code ?? '-'),
                    'course_name' => (string) ($course?->name ?? '-'),
                    'class_name' => (string) ($class->name ?? '-'),
                    'lecturer_name' => $lecturerName,
                    'is_filled' => $isFilled,
                    'is_valid' => $isValid,
                ];
            }
        }

        return [
            'period_id' => $periodId !== null ? (int) $periodId : null,
            'period_code' => (string) ($period?->code ?? '-'),
            'period_name' => (string) ($period?->name ?? '-'),
            'is_open' => $isOpen,
            'banner_message' => $isOpen
                ? __('academic.student_questionnaires.banners.open')
                : __('academic.student_questionnaires.banners.closed'),
            'rows' => $rows,
        ];
    }

    /**
     * Evaluate whether a student is eligible to submit a new Berhenti Studi request.
     *
     * Ineligible when:
     * - Student is in semester 1 (new student), OR
     * - Student is already graduated / dropout / withdrawn, OR
     * - Student already has a pending (non-cancelled) request in the active academic period.
     *
     * @return array{eligible: bool, reason: ?string, available_statuses: array<string, string>}
     */
    public function checkStudyLeaveEligibility(Student $student): array
    {
        $student->loadMissing(['semesterStatuses.academicPeriod']);

        $latestAkm = $student->resolveLatestSemesterStatus();
        $currentSemester = max(
            (int) ($latestAkm?->semester_number ?? 0),
            (int) ($student->current_semester ?? 1),
        );

        $statusCodeValue = $this->transcriptService->stringifyEnumOrScalar($student->status_code, 'A');
        $legacyStatusValue = $this->transcriptService->stringifyEnumOrScalar($student->status, 'active');
        $latestAkmStatus = (string) ($latestAkm?->status ?? '');

        $exitedCodes = [
            StudentStatusCode::Graduated->value,
            StudentStatusCode::DroppedOut->value,
            StudentStatusCode::Discontinued->value,
            StudentStatusCode::Withdrawn->value,
            StudentStatusCode::Deceased->value,
            StudentStatusCode::Missing->value,
        ];

        $exitedLegacy = [
            StudentStatus::Graduated->value,
            StudentStatus::DroppedOut->value,
            StudentStatus::Withdrawn->value,
        ];

        $exitedAkm = [
            StudentSemesterStatus::STATUS_GRADUATED,
            StudentSemesterStatus::STATUS_DROPOUT,
            StudentSemesterStatus::STATUS_WITHDRAWN,
        ];

        $isExited = in_array($statusCodeValue, $exitedCodes, true)
            || in_array($legacyStatusValue, $exitedLegacy, true)
            || in_array($latestAkmStatus, $exitedAkm, true);

        $activePeriodId = $this->progressService->semesterStatusService->resolveDefaultAcademicPeriodId();
        $hasPendingInActivePeriod = ($activePeriodId !== null && Schema::hasTable('student_study_leaves'))
            ? StudentStudyLeave::query()
                ->where('student_id', $student->getKey())
                ->where('ref_academic_period_id', $activePeriodId)
                ->where('approval_status', StudentStudyLeave::APPROVAL_PENDING)
                ->where('is_cancelled', false)
                ->exists()
            : false;

        if ($currentSemester <= 1 || $isExited || $hasPendingInActivePeriod) {
            return [
                'eligible' => false,
                'reason' => __('academic.student_study_leaves.ineligible_banner'),
                'available_statuses' => [],
            ];
        }

        return [
            'eligible' => true,
            'reason' => null,
            'available_statuses' => $this->getStudyLeaveRequestedStatusOptions(),
        ];
    }

    /**
     * Selectable status options for Berhenti Studi request submission.
     *
     * @return array<string, string>
     */
    public function getStudyLeaveRequestedStatusOptions(): array
    {
        return [
            StudentStudyLeave::REQUESTED_LEAVE => __('academic.student_study_leaves.requested_statuses.leave'),
            StudentStudyLeave::REQUESTED_WITHDRAWN => __('academic.student_study_leaves.requested_statuses.withdrawn'),
            StudentStudyLeave::REQUESTED_TRANSFER => __('academic.student_study_leaves.requested_statuses.transfer'),
        ];
    }

    /**
     * Build complete logic-free table data for Berhenti Studi (ManageStudentStudyLeaves).
     *
     * @return array<string, mixed>
     */
    public function buildStudyLeavesViewData(Student $student): array
    {
        if (! Schema::hasTable('student_study_leaves')) {
            return ['rows' => []];
        }

        $requestedLabels = $this->getStudyLeaveRequestedStatusOptions();
        $academicLabels = SemesterStatusService::semesterStatusOptions();

        /** @var Collection<int, StudentStudyLeave> $leaves */
        $leaves = StudentStudyLeave::query()
            ->where('student_id', $student->getKey())
            ->with(['academicPeriod', 'reviewer'])
            ->orderByDesc('requested_at')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        $no = 1;

        foreach ($leaves as $leave) {
            $approvalStatus = (string) $leave->approval_status;
            $approvalColor = match ($approvalStatus) {
                StudentStudyLeave::APPROVAL_APPROVED => 'success',
                StudentStudyLeave::APPROVAL_REJECTED => 'danger',
                StudentStudyLeave::APPROVAL_CANCELLED => 'gray',
                default => 'warning',
            };

            $attachmentUrl = null;
            if (filled($leave->attachment_path)) {
                $normalized = ltrim(str_replace('\\', '/', (string) $leave->attachment_path), '/');
                if (Storage::disk('public')->exists($normalized)) {
                    $attachmentUrl = asset('storage/'.$normalized);
                }
            }

            $rows[] = [
                'id' => (int) $leave->getKey(),
                'no' => $no++,
                'period_name' => (string) ($leave->academicPeriod?->name ?: $leave->academicPeriod?->code ?: '-'),
                'requested_status' => (string) $leave->requested_status,
                'requested_status_label' => $requestedLabels[$leave->requested_status] ?? (string) $leave->requested_status,
                'current_academic_status_label' => $academicLabels[$leave->current_academic_status] ?? (string) $leave->current_academic_status,
                'requested_at_display' => $leave->requested_at !== null
                    ? $leave->requested_at->locale(app()->getLocale())->translatedFormat('d M Y')
                    : '-',
                'reason' => (string) $leave->reason,
                'attachment_url' => $attachmentUrl,
                'approval_status' => $approvalStatus,
                'approval_status_label' => __('academic.student_study_leaves.approval_statuses.'.$approvalStatus),
                'approval_status_color' => $approvalColor,
                'is_cancelled' => (bool) $leave->is_cancelled,
                'can_decide' => $approvalStatus === StudentStudyLeave::APPROVAL_PENDING && ! $leave->is_cancelled,
            ];
        }

        return ['rows' => $rows];
    }

    /**
     * Persist a new Berhenti Studi request for an eligible student inside a transaction.
     *
     * @param  array<string, mixed>  $data
     */
    public function createStudyLeaveRequest(Student $student, array $data): StudentStudyLeave
    {
        $eligibility = $this->checkStudyLeaveEligibility($student);

        if (! $eligibility['eligible']) {
            throw new InvalidArgumentException((string) ($eligibility['reason'] ?: __('academic.student_study_leaves.ineligible_banner')));
        }

        $periodId = (int) ($data['ref_academic_period_id'] ?? 0);
        if ($periodId <= 0 || ! AcademicPeriod::query()->whereKey($periodId)->exists()) {
            throw new InvalidArgumentException(__('academic.student_study_leaves.errors.invalid_period'));
        }

        $requestedStatus = (string) ($data['requested_status'] ?? '');
        if (! array_key_exists($requestedStatus, $this->getStudyLeaveRequestedStatusOptions())) {
            throw new InvalidArgumentException(__('academic.student_study_leaves.errors.invalid_status'));
        }

        return DB::transaction(function () use ($student, $periodId, $requestedStatus, $data): StudentStudyLeave {
            $latestAkm = $student->resolveLatestSemesterStatus();
            $currentAcademicStatus = (string) ($latestAkm?->status
                ?: StudentSemesterStatus::statusCodeToSlug($student->status_code));

            return StudentStudyLeave::query()->create([
                'student_id' => $student->getKey(),
                'ref_academic_period_id' => $periodId,
                'requested_status' => $requestedStatus,
                'current_academic_status' => $currentAcademicStatus !== '' ? $currentAcademicStatus : StudentSemesterStatus::STATUS_ACTIVE,
                'requested_at' => now()->toDateString(),
                'reason' => trim((string) ($data['reason'] ?? '')),
                'attachment_path' => filled($data['attachment_path'] ?? null) ? (string) $data['attachment_path'] : null,
                'approval_status' => StudentStudyLeave::APPROVAL_PENDING,
                'is_cancelled' => false,
            ]);
        });
    }

    /**
     * Approve, reject, or cancel a Berhenti Studi request.
     * When approved, synchronizes the student's StudentSemesterStatus for that period cleanly.
     */
    public function updateStudyLeaveApproval(StudentStudyLeave $leave, string $decision, ?int $userId): void
    {
        $allowed = [
            StudentStudyLeave::APPROVAL_APPROVED,
            StudentStudyLeave::APPROVAL_REJECTED,
            StudentStudyLeave::APPROVAL_CANCELLED,
        ];

        if (! in_array($decision, $allowed, true)) {
            throw new InvalidArgumentException(__('academic.student_study_leaves.errors.invalid_decision'));
        }

        DB::transaction(function () use ($leave, $decision, $userId): void {
            /** @var StudentStudyLeave $locked */
            $locked = StudentStudyLeave::query()
                ->with('student')
                ->whereKey($leave->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'approval_status' => $decision,
                'is_cancelled' => $decision === StudentStudyLeave::APPROVAL_CANCELLED,
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
            ])->save();

            if ($decision !== StudentStudyLeave::APPROVAL_APPROVED) {
                return;
            }

            $targetAkmStatus = match ((string) $locked->requested_status) {
                StudentStudyLeave::REQUESTED_LEAVE => StudentSemesterStatus::STATUS_LEAVE,
                default => StudentSemesterStatus::STATUS_WITHDRAWN,
            };

            $targetStatusCode = StudentSemesterStatus::statusSlugToCode($targetAkmStatus);

            /** @var StudentSemesterStatus|null $existingAkm */
            $existingAkm = StudentSemesterStatus::query()
                ->where('student_id', $locked->student_id)
                ->where('ref_academic_period_id', $locked->ref_academic_period_id)
                ->lockForUpdate()
                ->first();

            if ($existingAkm instanceof StudentSemesterStatus) {
                $existingAkm->forceFill([
                    'status' => $targetAkmStatus,
                    'status_code' => $targetStatusCode,
                ])->save();
            } else {
                $student = $locked->student;
                $semesterNum = max(1, (int) ($student?->current_semester ?? 1));

                StudentSemesterStatus::query()->create([
                    'student_id' => $locked->student_id,
                    'ref_academic_period_id' => $locked->ref_academic_period_id,
                    'semester_number' => $semesterNum,
                    'semester_package' => $semesterNum,
                    'status' => $targetAkmStatus,
                    'status_code' => $targetStatusCode,
                ]);
            }
        });
    }

    /**
     * Recalculate repeated courses for a student inside a DB transaction,
     * updating lecture_class_enrollments.is_retake cleanly.
     *
     * @return array{repeated_courses: int, marked_rows: int}
     */
    public function recalculateRepeatedCourses(Student $student): array
    {
        return DB::transaction(function () use ($student): array {
            /** @var Collection<int, LectureClassEnrollment> $enrollments */
            $enrollments = $this->progressService->queryStudentEnrollments($student)
                ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
                ->lockForUpdate()
                ->get();

            $hasRetakeColumn = Schema::hasColumn('lecture_class_enrollments', 'is_retake');

            $grouped = $enrollments
                ->filter(static fn (LectureClassEnrollment $e): bool => $e->lectureClass?->course_id !== null)
                ->groupBy(static fn (LectureClassEnrollment $e): int => (int) $e->lectureClass->course_id);

            $retakeIds = [];
            $repeatedCourses = 0;

            foreach ($grouped as $courseEnrollments) {
                if ($courseEnrollments->count() <= 1) {
                    continue;
                }

                $repeatedCourses++;

                $ordered = $courseEnrollments->sort(static function (LectureClassEnrollment $a, LectureClassEnrollment $b): int {
                    $codeCmp = strcmp(
                        (string) ($a->lectureClass?->academicPeriod?->code ?? ''),
                        (string) ($b->lectureClass?->academicPeriod?->code ?? ''),
                    );
                    if ($codeCmp !== 0) {
                        return $codeCmp;
                    }

                    return $a->getKey() <=> $b->getKey();
                })->values();

                // Mark attempts after the initial attempt as retake rows.
                foreach ($ordered->slice(1) as $retakeRow) {
                    $retakeIds[(int) $retakeRow->getKey()] = true;
                }
            }

            if ($hasRetakeColumn) {
                foreach ($enrollments as $enrollment) {
                    $shouldBeRetake = isset($retakeIds[(int) $enrollment->getKey()]);

                    if ((bool) $enrollment->is_retake !== $shouldBeRetake) {
                        $enrollment->forceFill(['is_retake' => $shouldBeRetake])->save();
                    }
                }
            }

            return [
                'repeated_courses' => $repeatedCourses,
                'marked_rows' => count($retakeIds),
            ];
        });
    }

    /**
     * Build complete logic-free view data for MK Mengulang (ViewStudentRepeatedCourses).
     *
     * @return array<string, mixed>
     */
    public function buildRepeatedCoursesData(Student $student): array
    {
        $curriculumMeta = $this->transcriptService->resolveCurriculumCourseMetadataMap($student);

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $this->progressService->queryStudentEnrollments($student)
            ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
            ->get();

        $groupedByCourse = $enrollments
            ->filter(static fn (LectureClassEnrollment $e): bool => $e->lectureClass?->course_id !== null)
            ->groupBy(static fn (LectureClassEnrollment $e): int => (int) $e->lectureClass->course_id);

        $repeatedEnrollments = collect();

        foreach ($groupedByCourse as $courseEnrollments) {
            $hasExplicitRetake = $courseEnrollments->contains(static fn (LectureClassEnrollment $e): bool => (bool) ($e->is_retake ?? false));

            if ($courseEnrollments->count() > 1 || $hasExplicitRetake) {
                $repeatedEnrollments = $repeatedEnrollments->merge($courseEnrollments);
            }
        }

        $sorted = $repeatedEnrollments->sort(static function (LectureClassEnrollment $a, LectureClassEnrollment $b): int {
            $courseCmp = strcmp(
                (string) ($a->lectureClass?->course?->code ?? ''),
                (string) ($b->lectureClass?->course?->code ?? ''),
            );
            if ($courseCmp !== 0) {
                return $courseCmp;
            }

            $periodCmp = strcmp(
                (string) ($a->lectureClass?->academicPeriod?->code ?? ''),
                (string) ($b->lectureClass?->academicPeriod?->code ?? ''),
            );
            if ($periodCmp !== 0) {
                return $periodCmp;
            }

            return $a->getKey() <=> $b->getKey();
        })->values();

        $rows = [];
        $no = 1;

        foreach ($sorted as $enrollment) {
            $course = $enrollment->lectureClass?->course;
            $period = $enrollment->lectureClass?->academicPeriod;
            $courseId = $course?->getKey();
            $meta = $courseId !== null ? ($curriculumMeta[$courseId] ?? null) : null;

            $rows[] = [
                'id' => (int) $enrollment->getKey(),
                'no' => $no++,
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'period_label' => (string) ($period?->name ?: $period?->code ?: '-'),
                'credits' => $this->progressService->resolveEnrollmentCredits($enrollment),
                'semester' => (int) ($meta['semester'] ?? $course?->default_semester ?? 1),
                'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
                'is_retake' => (bool) ($enrollment->is_retake ?? false),
            ];
        }

        return [
            'rows' => $rows,
            'has_rows' => $rows !== [],
        ];
    }

    /**
     * Build complete logic-free view data for Nilai Konversi (ViewStudentGradeConversions).
     *
     * @return array<string, mixed>
     */
    public function buildGradeConversionsData(Student $student, ?int $academicPeriodId): array
    {
        $student->loadMissing(['studyProgram', 'entryPeriod', 'registrationType']);

        $programLabel = '-';
        if ($student->studyProgram !== null) {
            $degree = trim((string) ($student->studyProgram->degree_level ?? ''));
            $name = trim((string) ($student->studyProgram->name ?? ''));
            $programLabel = $degree !== '' ? sprintf('%s - %s', $degree, $name) : ($name !== '' ? $name : '-');
        }

        $transferStatus = filled($student->transfer_status)
            ? (string) $student->transfer_status
            : (filled($student->registrationType?->name)
                ? (string) $student->registrationType->name
                : __('academic.student_grade_conversions.default_transfer_status'));

        $header = [
            'nim' => (string) ($student->nim ?: '-'),
            'name' => (string) ($student->full_name ?: '-'),
            'study_program' => $programLabel,
            'transfer_status' => $transferStatus,
            'origin_nim' => filled($student->origin_nim) ? (string) $student->origin_nim : '-',
            'entry_year' => (string) $student->getCohortYear(),
            'curriculum_year' => filled($student->curriculum_year) ? (string) $student->curriculum_year : '-',
        ];

        if (! Schema::hasTable('student_grade_conversions')) {
            return [
                'header' => $header,
                'rows' => [],
                'has_rows' => false,
                'total_origin_credits' => 0,
                'total_target_credits' => 0,
            ];
        }

        /** @var Collection<int, StudentGradeConversion> $conversions */
        $conversions = StudentGradeConversion::query()
            ->where('student_id', $student->getKey())
            ->when($academicPeriodId !== null && $academicPeriodId > 0, static fn ($q) => $q->where('ref_academic_period_id', $academicPeriodId))
            ->with(['academicPeriod', 'course'])
            ->orderBy('origin_course_code')
            ->orderBy('id')
            ->get();

        $rows = [];
        $totalOriginCredits = 0;
        $totalTargetCredits = 0;
        $no = 1;

        foreach ($conversions as $conversion) {
            $originCredits = (int) $conversion->origin_credits;
            $targetCredits = (int) $conversion->target_credits;
            $totalOriginCredits += $originCredits;
            $totalTargetCredits += $targetCredits;

            $rows[] = [
                'id' => (int) $conversion->getKey(),
                'no' => $no++,
                'period_label' => (string) ($conversion->academicPeriod?->name ?: $conversion->academicPeriod?->code ?: '-'),
                'origin_course_code' => (string) $conversion->origin_course_code,
                'origin_course_name' => (string) $conversion->origin_course_name,
                'origin_credits' => $originCredits,
                'origin_grade' => (string) $conversion->origin_grade,
                'target_course_code' => (string) ($conversion->target_course_code ?: $conversion->course?->code ?: '-'),
                'target_course_name' => (string) ($conversion->target_course_name ?: $conversion->course?->name ?: '-'),
                'target_credits' => $targetCredits,
                'grade_letter' => (string) $conversion->grade_letter,
                'grade_point_formatted' => number_format((float) $conversion->grade_point, 2, ',', '.'),
                'is_passed' => (bool) $conversion->is_passed,
            ];
        }

        return [
            'header' => $header,
            'rows' => $rows,
            'has_rows' => $rows !== [],
            'total_origin_credits' => $totalOriginCredits,
            'total_target_credits' => $totalTargetCredits,
        ];
    }

    /**
     * Build complete logic-free view data for Kurikulum Mahasiswa (ViewStudentCurriculum).
     *
     * @return array<string, mixed>
     */
    public function buildStudentCurriculumData(
        Student $student,
        string $statusFilter = 'all',
        string $mandatoryFilter = 'all',
    ): array {
        $student->loadMissing(['studyProgram', 'curriculum']);

        [$minCreditsThreshold] = $this->progressService->resolveAcademicThresholds($student);
        $minCredits = $student->curriculum?->total_credits_required !== null && (int) $student->curriculum->total_credits_required > 0
            ? (int) $student->curriculum->total_credits_required
            : $minCreditsThreshold;

        $curriculum = null;
        if (Schema::hasTable('study_program_curricula') && $student->study_program_id !== null) {
            $query = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', (int) $student->study_program_id);

            if (filled($student->curriculum_year)) {
                $curriculum = (clone $query)
                    ->where('curriculum_year', (string) $student->curriculum_year)
                    ->first()
                    ?? $query->orderByDesc('curriculum_year')->first();
            } else {
                $curriculum = $query->orderByDesc('curriculum_year')->first();
            }
        }

        $curriculumYearLabel = $curriculum instanceof StudyProgramCurriculum
            ? (string) $curriculum->curriculum_year
            : (filled($student->curriculum_year) ? (string) $student->curriculum_year : '2026');

        /** @var Collection<int, StudyProgramCurriculumCourse> $curriculumCourses */
        $curriculumCourses = ($curriculum instanceof StudyProgramCurriculum && Schema::hasTable('study_program_curriculum_courses'))
            ? StudyProgramCurriculumCourse::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('is_active', true)
                ->with('course')
                ->get()
                ->sort(static function (StudyProgramCurriculumCourse $a, StudyProgramCurriculumCourse $b): int {
                    $semCmp = ((int) $a->semester) <=> ((int) $b->semester);
                    if ($semCmp !== 0) {
                        return $semCmp;
                    }

                    return strcmp((string) ($a->course?->code ?? ''), (string) ($b->course?->code ?? ''));
                })
                ->values()
            : collect();

        // Load student's KRS enrollments and grade conversions for matching
        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $this->progressService->queryStudentEnrollments($student)
            ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
            ->get();

        /** @var Collection<int, StudentGradeConversion> $conversions */
        $conversions = Schema::hasTable('student_grade_conversions')
            ? StudentGradeConversion::query()
                ->where('student_id', $student->getKey())
                ->with(['academicPeriod', 'course'])
                ->get()
            : collect();

        $enrollmentsByCourseId = [];
        $enrollmentsByCode = [];
        foreach ($enrollments as $enrollment) {
            $course = $enrollment->lectureClass?->course;
            if (! $course instanceof Course) {
                continue;
            }

            $enrollmentsByCourseId[(int) $course->getKey()][] = $enrollment;
            $codeKey = strtoupper(trim((string) $course->code));
            if ($codeKey !== '') {
                $enrollmentsByCode[$codeKey][] = $enrollment;
            }
        }

        $conversionsByCourseId = [];
        $conversionsByCode = [];
        foreach ($conversions as $conversion) {
            if ($conversion->course_id !== null) {
                $conversionsByCourseId[(int) $conversion->course_id][] = $conversion;
            }
            $codeKey = strtoupper(trim((string) ($conversion->target_course_code ?: $conversion->course?->code ?: '')));
            if ($codeKey !== '') {
                $conversionsByCode[$codeKey][] = $conversion;
            }
        }

        $passedCredits = 0;
        $remainingMandatoryCourses = 0;
        $preparedRows = [];

        foreach ($curriculumCourses as $cc) {
            /** @var Course|null $course */
            $course = $cc->course;
            if (! $course instanceof Course) {
                continue;
            }

            $courseId = (int) $course->getKey();
            $codeKey = strtoupper(trim((string) $course->code));
            $credits = (int) round((float) ($course->credits ?: $course->total_credits ?: 0));
            $isMandatory = (bool) $cc->is_mandatory;

            $matchedEnrollments = $enrollmentsByCourseId[$courseId] ?? $enrollmentsByCode[$codeKey] ?? [];
            $matchedConversions = $conversionsByCourseId[$courseId] ?? $conversionsByCode[$codeKey] ?? [];

            $history = $this->resolveBestCourseHistory($matchedEnrollments, $matchedConversions);

            if ($history['is_passed']) {
                $passedCredits += $credits;
            } elseif ($isMandatory) {
                $remainingMandatoryCourses++;
            }

            $preparedRows[] = [
                'semester' => (int) ($cc->semester ?? 0),
                'course_code' => (string) $course->code,
                'course_name' => (string) $course->name,
                'credits' => $credits,
                'is_mandatory' => $isMandatory,
                'mandatory_label' => $isMandatory
                    ? __('academic.student_curriculum.badges.mandatory')
                    : __('academic.student_curriculum.badges.elective'),
                'min_grade' => (string) ($cc->min_grade ?: 'D'),
                'has_history' => $history['has_history'],
                'origin_label' => $history['origin_label'],
                'period_code' => $history['period_code'],
                'grade_letter' => $history['grade_letter'],
                'grade_point_formatted' => $history['grade_point_formatted'],
                'is_locked' => $history['is_locked'],
                'lock_label' => $history['lock_label'],
                'is_passed' => $history['is_passed'],
            ];
        }

        $unpassedCredits = max(0, $minCredits - $passedCredits);

        // Apply display filters (Status MK & Wajib/Pilihan)
        $filteredRows = array_values(array_filter($preparedRows, static function (array $row) use ($statusFilter, $mandatoryFilter): bool {
            $matchesStatus = match ($statusFilter) {
                'passed' => $row['is_passed'] === true,
                'not_passed' => $row['is_passed'] === false,
                'taken' => $row['has_history'] === true,
                'not_taken' => $row['has_history'] === false,
                default => true,
            };

            if (! $matchesStatus) {
                return false;
            }

            return match ($mandatoryFilter) {
                'mandatory' => $row['is_mandatory'] === true,
                'elective' => $row['is_mandatory'] === false,
                default => true,
            };
        }));

        // Group filtered rows by semester, ensuring Semester 1..8 appear continuously when unfiltered
        $semesterMap = [];

        if ($statusFilter === 'all' && $mandatoryFilter === 'all') {
            for ($sem = 1; $sem <= 8; $sem++) {
                $semesterMap[$sem] = [
                    'semester' => $sem,
                    'heading' => __('academic.student_curriculum.semester_heading', ['number' => $sem]),
                    'rows' => [],
                    'total_sks' => 0,
                ];
            }
        }

        foreach ($filteredRows as $row) {
            $sem = (int) $row['semester'];
            if (! isset($semesterMap[$sem])) {
                $semesterMap[$sem] = [
                    'semester' => $sem,
                    'heading' => $sem > 0
                        ? __('academic.student_curriculum.semester_heading', ['number' => $sem])
                        : __('academic.student_curriculum.semester_unassigned'),
                    'rows' => [],
                    'total_sks' => 0,
                ];
            }

            $semesterMap[$sem]['rows'][] = $row;
            $semesterMap[$sem]['total_sks'] += (int) $row['credits'];
        }
        ksort($semesterMap);

        return [
            'curriculum_year' => $curriculumYearLabel,
            'summary' => [
                'min_credits' => $minCredits,
                'passed_credits' => $passedCredits,
                'unpassed_credits' => $unpassedCredits,
                'remaining_mandatory_courses' => $remainingMandatoryCourses,
            ],
            'semester_groups' => array_values($semesterMap),
            'has_rows' => $filteredRows !== [],
        ];
    }

    /**
     * Resolve the winning history record (KRS enrollment or grade conversion) for a curriculum course.
     *
     * @param  list<LectureClassEnrollment>  $enrollments
     * @param  list<StudentGradeConversion>  $conversions
     * @return array{
     *     has_history: bool,
     *     origin_label: string,
     *     period_code: string,
     *     grade_letter: string,
     *     grade_point_formatted: string,
     *     is_locked: bool,
     *     lock_label: string,
     *     is_passed: bool
     * }
     */
    public function resolveBestCourseHistory(array $enrollments, array $conversions): array
    {
        $candidates = [];

        foreach ($enrollments as $enrollment) {
            $isPassed = $this->transcriptService->isEnrollmentPassed($enrollment);
            $isLocked = $enrollment->is_grade_locked_override !== null
                ? (bool) $enrollment->is_grade_locked_override
                : (bool) ($enrollment->lectureClass?->is_grade_locked ?? false);
            $gradePoint = $enrollment->grade_point !== null ? (float) $enrollment->grade_point : -1.0;

            $candidates[] = [
                'sort_transcript' => (bool) ($enrollment->is_in_transcript ?? false) ? 1 : 0,
                'sort_passed' => $isPassed ? 1 : 0,
                'sort_point' => $gradePoint,
                'sort_period' => (string) ($enrollment->lectureClass?->academicPeriod?->code ?? ''),
                'has_history' => true,
                'origin_label' => __('academic.student_curriculum.origins.krs'),
                'period_code' => (string) ($enrollment->lectureClass?->academicPeriod?->code ?? '-'),
                'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
                'grade_point_formatted' => $enrollment->grade_point !== null
                    ? number_format((float) $enrollment->grade_point, 2, ',', '.')
                    : '-',
                'is_locked' => $isLocked,
                'lock_label' => $isLocked
                    ? __('academic.student_curriculum.badges.locked')
                    : __('academic.student_curriculum.badges.unlocked'),
                'is_passed' => $isPassed,
            ];
        }

        foreach ($conversions as $conversion) {
            $isPassed = (bool) $conversion->is_passed;
            $candidates[] = [
                'sort_transcript' => 1,
                'sort_passed' => $isPassed ? 1 : 0,
                'sort_point' => (float) $conversion->grade_point,
                'sort_period' => (string) ($conversion->academicPeriod?->code ?? ''),
                'has_history' => true,
                'origin_label' => __('academic.student_curriculum.origins.conversion'),
                'period_code' => (string) ($conversion->academicPeriod?->code ?? '-'),
                'grade_letter' => filled($conversion->grade_letter) ? (string) $conversion->grade_letter : '-',
                'grade_point_formatted' => number_format((float) $conversion->grade_point, 2, ',', '.'),
                'is_locked' => true,
                'lock_label' => __('academic.student_curriculum.badges.locked'),
                'is_passed' => $isPassed,
            ];
        }

        if ($candidates === []) {
            return [
                'has_history' => false,
                'origin_label' => '-',
                'period_code' => '-',
                'grade_letter' => '-',
                'grade_point_formatted' => '-',
                'is_locked' => false,
                'lock_label' => '-',
                'is_passed' => false,
            ];
        }

        usort($candidates, static function (array $a, array $b): int {
            foreach (['sort_transcript', 'sort_passed', 'sort_point'] as $key) {
                $cmp = $b[$key] <=> $a[$key];
                if ($cmp !== 0) {
                    return $cmp;
                }
            }

            return strcmp($b['sort_period'], $a['sort_period']);
        });

        $best = $candidates[0];

        return [
            'has_history' => true,
            'origin_label' => $best['origin_label'],
            'period_code' => $best['period_code'],
            'grade_letter' => $best['grade_letter'],
            'grade_point_formatted' => $best['grade_point_formatted'],
            'is_locked' => $best['is_locked'],
            'lock_label' => $best['lock_label'],
            'is_passed' => $best['is_passed'],
        ];
    }

    /**
     * Filter options for Status MK on Kurikulum Mahasiswa.
     *
     * @return array<string, string>
     */
    public function getCurriculumStatusFilterOptions(): array
    {
        return [
            'all' => __('academic.student_curriculum.filters.status_options.all'),
            'passed' => __('academic.student_curriculum.filters.status_options.passed'),
            'not_passed' => __('academic.student_curriculum.filters.status_options.not_passed'),
            'taken' => __('academic.student_curriculum.filters.status_options.taken'),
            'not_taken' => __('academic.student_curriculum.filters.status_options.not_taken'),
        ];
    }

    /**
     * Filter options for Wajib/Pilihan on Kurikulum Mahasiswa.
     *
     * @return array<string, string>
     */
    public function getCurriculumMandatoryFilterOptions(): array
    {
        return [
            'all' => __('academic.student_curriculum.filters.mandatory_options.all'),
            'mandatory' => __('academic.student_curriculum.filters.mandatory_options.mandatory'),
            'elective' => __('academic.student_curriculum.filters.mandatory_options.elective'),
        ];
    }
}
