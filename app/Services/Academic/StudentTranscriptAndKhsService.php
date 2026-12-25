<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\CurriculumLevelCreditLimit;
use App\Models\Academic\Employee;
use App\Models\Academic\FinalProject;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Reusable business & view-model service powering SIM Akademik Portal > Mahasiswa
 * KHS, Transkrip, Finalisasi MK, Nilai Kuliah, and their 3 printable A4 reports.
 *
 * All helper methods are public for cross-service & page reuse with zero @php in Blade.
 */
class StudentTranscriptAndKhsService
{
    public function __construct(
        public readonly StudentAcademicProgressService $progressService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Recalculate a student's official transcript inclusion flags, passed credits,
     * total quality points, and cumulative GPA inside a single DB transaction.
     *
     * Rules:
     * - Groups all student enrollments by course_id (handling repeated courses cleanly).
     * - Eligible rows: is_used_in_transcript = true AND lectureClass.is_grade_locked = true
     *   AND non-null grade_letter and grade_point.
     * - Keeps the highest grade_point (or latest academic period code on tie) as
     *   is_in_transcript = true, and marks all other enrollments for that course false.
     * - Syncs students.total_credits / gpa and latest student_semester_statuses snapshot.
     *
     * @return array{
     *     transcript_courses: int,
     *     total_sks_taken: int,
     *     passed_sks: int,
     *     total_bobot: float,
     *     ipk: float
     * }
     */
    public function recalculateStudentTranscript(Student $student): array
    {
        return DB::transaction(function () use ($student): array {
            /** @var Collection<int, LectureClassEnrollment> $enrollments */
            $enrollments = $this->progressService->queryStudentEnrollments($student)
                ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
                ->lockForUpdate()
                ->get();

            $grouped = $enrollments->groupBy(static function (LectureClassEnrollment $enrollment): string {
                $courseId = $enrollment->lectureClass?->course_id;

                return $courseId !== null ? 'course-'.$courseId : 'enrollment-'.$enrollment->getKey();
            });

            $winningIds = [];

            foreach ($grouped as $courseEnrollments) {
                $eligible = $courseEnrollments->filter(static function (LectureClassEnrollment $enrollment): bool {
                    $isUsed = $enrollment->is_used_in_transcript ?? true;
                    $isLocked = (bool) ($enrollment->lectureClass?->is_grade_locked ?? false);

                    return (bool) $isUsed
                        && $isLocked
                        && filled($enrollment->grade_letter)
                        && $enrollment->grade_point !== null;
                });

                if ($eligible->isEmpty()) {
                    continue;
                }

                /** @var LectureClassEnrollment $winner */
                $winner = $eligible->sort(static function (LectureClassEnrollment $a, LectureClassEnrollment $b): int {
                    $pointCmp = ((float) $b->grade_point) <=> ((float) $a->grade_point);
                    if ($pointCmp !== 0) {
                        return $pointCmp;
                    }

                    $periodCmp = strcmp(
                        (string) ($b->lectureClass?->academicPeriod?->code ?? ''),
                        (string) ($a->lectureClass?->academicPeriod?->code ?? ''),
                    );
                    if ($periodCmp !== 0) {
                        return $periodCmp;
                    }

                    return $b->getKey() <=> $a->getKey();
                })->first();

                $winningIds[$winner->getKey()] = true;
            }

            $transcriptCourses = 0;
            $totalSksTaken = 0;
            $passedSks = 0;
            $passedQualityPoints = 0.0;
            $totalQualityPoints = 0.0;

            foreach ($enrollments as $enrollment) {
                $shouldBeInTranscript = isset($winningIds[$enrollment->getKey()]);

                if ((bool) $enrollment->is_in_transcript !== $shouldBeInTranscript) {
                    $enrollment->forceFill(['is_in_transcript' => $shouldBeInTranscript])->save();
                }

                if (! $shouldBeInTranscript) {
                    continue;
                }

                $transcriptCourses++;
                $credits = $this->progressService->resolveEnrollmentCredits($enrollment);
                $gradePoint = (float) ($enrollment->grade_point ?? 0.0);
                $qualityPoints = $credits * $gradePoint;

                $totalSksTaken += $credits;
                $totalQualityPoints += $qualityPoints;

                if ($this->isEnrollmentPassed($enrollment)) {
                    $passedSks += $credits;
                    $passedQualityPoints += $qualityPoints;
                }
            }

            $ipk = $passedSks > 0
                ? round(min(4.00, $passedQualityPoints / $passedSks), 2)
                : 0.00;
            $totalIpk = $totalSksTaken > 0
                ? round(min(4.00, $totalQualityPoints / $totalSksTaken), 2)
                : 0.00;

            $student->forceFill([
                'total_credits' => $passedSks,
                'gpa' => $ipk,
            ])->save();

            /** @var StudentSemesterStatus|null $latestStatus */
            $latestStatus = $student->semesterStatuses()
                ->with('academicPeriod')
                ->get()
                ->sortByDesc(static fn (StudentSemesterStatus $s): string => sprintf(
                    '%s-%05d',
                    (string) ($s->academicPeriod?->code ?? '00000'),
                    (int) $s->getKey(),
                ))
                ->first();

            if ($latestStatus instanceof StudentSemesterStatus) {
                $latestStatus->forceFill([
                    'total_credits' => $totalSksTaken,
                    'passed_credits' => $passedSks,
                    'ipk' => $ipk,
                    'total_ipk' => $totalIpk,
                    'passed_ipk' => $ipk,
                ])->save();
            }

            return [
                'transcript_courses' => $transcriptCourses,
                'total_sks_taken' => $totalSksTaken,
                'passed_sks' => $passedSks,
                'total_bobot' => round($passedQualityPoints, 2),
                'ipk' => $ipk,
            ];
        });
    }

    /**
     * Persist edited Dipakai (is_used_in_transcript) flags for a student's enrollments
     * and immediately recalculate transcript inclusion & IPK inside a transaction.
     *
     * @param  array<int|string, bool|int|string>  $usedMap
     * @return array{
     *     transcript_courses: int,
     *     total_sks_taken: int,
     *     passed_sks: int,
     *     total_bobot: float,
     *     ipk: float
     * }
     */
    public function saveFinalizationFlags(Student $student, array $usedMap): array
    {
        return DB::transaction(function () use ($student, $usedMap): array {
            /** @var Collection<int, LectureClassEnrollment> $enrollments */
            $enrollments = $this->progressService->queryStudentEnrollments($student)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($usedMap as $enrollmentId => $flag) {
                $id = (int) $enrollmentId;
                /** @var LectureClassEnrollment|null $enrollment */
                $enrollment = $enrollments->get($id);

                if (! $enrollment instanceof LectureClassEnrollment) {
                    continue;
                }

                $normalized = filter_var($flag, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $boolVal = $normalized ?? (bool) $flag;

                if ((bool) $enrollment->is_used_in_transcript !== $boolVal) {
                    $enrollment->forceFill(['is_used_in_transcript' => $boolVal])->save();
                }
            }

            return $this->recalculateStudentTranscript($student);
        });
    }

    /**
     * Build complete logic-free view data for Kartu Hasil Studi (ViewStudentKhs).
     *
     * @return array<string, mixed>
     */
    public function buildKhsViewData(Student $student, ?int $academicPeriodId): array
    {
        $student->loadMissing(['studyProgram.faculty']);

        $period = $this->progressService->resolveTargetPeriodForStudent($student, $academicPeriodId);
        $periodId = $period?->getKey();

        /** @var StudentSemesterStatus|null $akm */
        $akm = $periodId !== null
            ? $student->semesterStatuses()
                ->where('ref_academic_period_id', $periodId)
                ->first()
            : null;

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $periodId !== null
            ? $this->progressService->queryStudentEnrollments($student)
                ->whereHas('lectureClass', static fn ($q) => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
                ->get()
                ->sortBy(static fn (LectureClassEnrollment $e): string => sprintf(
                    '%s-%s',
                    (string) ($e->lectureClass?->course?->code ?? ''),
                    (string) ($e->lectureClass?->name ?? ''),
                ))
                ->values()
            : collect();

        $isAnnouncementOpen = $this->resolveIsGradeAnnouncementOpen($student, $period, $enrollments);

        $rows = [];
        $totalSks = 0;
        $gradedSks = 0;
        $totalBobot = 0.0;
        $rowNo = 1;

        foreach ($enrollments as $enrollment) {
            /** @var LectureClass|null $class */
            $class = $enrollment->lectureClass;
            /** @var Course|null $course */
            $course = $class?->course;

            $credits = $this->progressService->resolveEnrollmentCredits($enrollment);
            $totalSks += $credits;

            $hasGrade = filled($enrollment->grade_letter) && $enrollment->grade_point !== null;
            $gradePoint = $hasGrade ? (float) $enrollment->grade_point : null;
            $bobot = $hasGrade ? round($credits * (float) $gradePoint, 2) : null;

            if ($hasGrade && $bobot !== null) {
                $gradedSks += $credits;
                $totalBobot += $bobot;
            }

            $isPassed = $hasGrade ? $this->isEnrollmentPassed($enrollment) : null;
            $notes = '';
            if ($hasGrade) {
                $notes = $isPassed
                    ? __('academic.student_khs.status.passed')
                    : __('academic.student_khs.status.failed');
            }

            $rows[] = [
                'no' => $rowNo++,
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'credits' => $credits,
                'grade_point' => $gradePoint,
                'grade_point_formatted' => $gradePoint !== null ? number_format($gradePoint, 2, '.', '') : '-',
                'grade_point_id' => $gradePoint !== null ? number_format($gradePoint, 2, ',', '.') : '',
                'bobot' => $bobot,
                'bobot_formatted' => $bobot !== null ? number_format($bobot, 2, '.', '') : '-',
                'bobot_id' => $bobot !== null ? number_format($bobot, 2, ',', '.') : '',
                'grade_letter' => $hasGrade ? (string) $enrollment->grade_letter : '-',
                'grade_letter_raw' => $hasGrade ? (string) $enrollment->grade_letter : '',
                'notes' => $notes,
                'is_passed' => $isPassed,
                'is_in_transcript' => (bool) ($enrollment->is_in_transcript ?? false),
            ];
        }

        $ips = $gradedSks > 0
            ? round(min(4.00, $totalBobot / $gradedSks), 2)
            : round((float) ($akm?->ips ?? 0.00), 2);

        $latestAkm = $student->resolveLatestSemesterStatus();
        $ipk = $akm instanceof StudentSemesterStatus && (float) ($akm->ipk ?: $akm->total_ipk) > 0
            ? round((float) ($akm->ipk ?: $akm->total_ipk), 2)
            : round((float) ($latestAkm?->ipk ?: $latestAkm?->total_ipk ?: $student->gpa ?: 0.00), 2);

        $nextMaxSks = $this->resolveNextSemesterMaxSks($student, $ips, $akm);
        $semesterNumber = (int) ($akm?->semester_number ?: $student->current_semester ?: 1);

        return [
            'period_id' => $periodId !== null ? (int) $periodId : null,
            'period_code' => (string) ($period?->code ?? '-'),
            'period_name' => (string) ($period?->name ?? '-'),
            'semester_number' => $semesterNumber,
            'is_announcement_open' => $isAnnouncementOpen,
            'announcement_message' => $isAnnouncementOpen
                ? __('academic.student_khs.banners.announcement_open')
                : __('academic.student_khs.banners.announcement_closed'),
            'rows' => $rows,
            'total_sks' => $totalSks,
            'total_bobot' => round($totalBobot, 2),
            'total_bobot_formatted' => number_format($totalBobot, 2, '.', ''),
            'total_bobot_id' => number_format($totalBobot, 2, ',', '.'),
            'ips' => $ips,
            'ips_formatted' => number_format($ips, 2, '.', ''),
            'ips_id' => number_format($ips, 2, ',', '.'),
            'ipk' => $ipk,
            'ipk_formatted' => number_format($ipk, 2, '.', ''),
            'ipk_id' => number_format($ipk, 2, ',', '.'),
            'next_max_sks' => $nextMaxSks,
        ];
    }

    /**
     * Build complete logic-free payload for single-period printable A4 KHS report
     * (/academic/rep-khsmahasiswa/{student}).
     *
     * @return array<string, mixed>
     */
    public function buildKhsPrintData(Student $student, ?int $academicPeriodId): array
    {
        $student->loadMissing(['studyProgram.faculty']);
        $summary = $this->progressService->buildStudentSummaryHeader($student);
        $khs = $this->buildKhsViewData($student, $academicPeriodId);

        $backParams = ['record' => $student];
        if ($khs['period_id'] !== null) {
            $backParams['period_id'] = $khs['period_id'];
        }

        return [
            'title' => __('academic.student_khs.print.khs_title'),
            'heading' => __('academic.student_khs.print.khs_heading'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'filename_slug' => 'khs-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $student->nim).'-'.($khs['period_code'] ?: 'periode'),
            'back_url' => StudentResource::getUrl('khs', $backParams, panel: 'academic'),
            'kop' => $this->classReportService->buildKopHeader(),
            'summary' => $summary,
            'khs' => $khs,
            'kaprodi' => $this->resolveKaprodiSignatory($student->studyProgram),
        ];
    }

    /**
     * Build complete logic-free payload for printable A4 KHS Kolektif report
     * (/academic/rep-khsmhskolektif/{student}), stacking all student semesters chronologically.
     *
     * @return array<string, mixed>
     */
    public function buildCollectiveKhsData(Student $student): array
    {
        $student->loadMissing(['studyProgram.faculty']);
        $summary = $this->progressService->buildStudentSummaryHeader($student);

        /** @var Collection<int, StudentSemesterStatus> $akms */
        $akms = $student->semesterStatuses()
            ->with('academicPeriod')
            ->get()
            ->keyBy('ref_academic_period_id');

        /** @var Collection<int, LectureClassEnrollment> $allEnrollments */
        $allEnrollments = $this->progressService->queryStudentEnrollments($student)
            ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
            ->get();

        $periodIds = collect()
            ->merge($akms->keys())
            ->merge($allEnrollments->map(static fn (LectureClassEnrollment $e): ?int => $e->lectureClass?->ref_academic_period_id))
            ->filter(static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        /** @var Collection<int, AcademicPeriod> $periods */
        $periods = $periodIds->isNotEmpty()
            ? AcademicPeriod::query()->whereIn('id', $periodIds)->orderBy('code')->get()
            : collect();

        $semesters = [];
        $cumulativeSks = 0;
        $cumulativeBobot = 0.0;
        $sequence = 1;

        foreach ($periods as $period) {
            /** @var StudentSemesterStatus|null $akm */
            $akm = $akms->get($period->getKey());
            $periodEnrollments = $allEnrollments
                ->filter(static fn (LectureClassEnrollment $e): bool => (int) ($e->lectureClass?->ref_academic_period_id ?? 0) === (int) $period->getKey())
                ->sortBy(static fn (LectureClassEnrollment $e): string => sprintf(
                    '%s-%s',
                    (string) ($e->lectureClass?->course?->code ?? ''),
                    (string) ($e->lectureClass?->name ?? ''),
                ))
                ->values();

            $rows = [];
            $totalSks = 0;
            $gradedSks = 0;
            $totalBobot = 0.0;
            $rowNo = 1;

            foreach ($periodEnrollments as $enrollment) {
                $course = $enrollment->lectureClass?->course;
                $credits = $this->progressService->resolveEnrollmentCredits($enrollment);
                $totalSks += $credits;

                $hasGrade = filled($enrollment->grade_letter) && $enrollment->grade_point !== null;
                $gradePoint = $hasGrade ? (float) $enrollment->grade_point : null;
                $bobot = $hasGrade ? round($credits * (float) $gradePoint, 2) : null;

                if ($hasGrade && $bobot !== null) {
                    $gradedSks += $credits;
                    $totalBobot += $bobot;
                }

                $isPassed = $hasGrade ? $this->isEnrollmentPassed($enrollment) : null;

                $rows[] = [
                    'no' => $rowNo++,
                    'course_code' => (string) ($course?->code ?? '-'),
                    'course_name' => (string) ($course?->name ?? '-'),
                    'credits' => $credits,
                    'grade_letter' => $hasGrade ? (string) $enrollment->grade_letter : '',
                    'grade_point_id' => $gradePoint !== null ? number_format($gradePoint, 2, ',', '.') : '',
                    'bobot_id' => $bobot !== null ? number_format($bobot, 2, ',', '.') : '',
                    'notes' => $hasGrade
                        ? ($isPassed ? __('academic.student_khs.status.passed') : __('academic.student_khs.status.failed'))
                        : '',
                ];
            }

            $cumulativeSks += $gradedSks;
            $cumulativeBobot += $totalBobot;

            $ips = $gradedSks > 0
                ? round(min(4.00, $totalBobot / $gradedSks), 2)
                : round((float) ($akm?->ips ?? 0.00), 2);
            $ipk = $cumulativeSks > 0
                ? round(min(4.00, $cumulativeBobot / $cumulativeSks), 2)
                : round((float) ($akm?->ipk ?: $akm?->total_ipk ?: 0.00), 2);

            $semesterNumber = $akm instanceof StudentSemesterStatus && (int) $akm->semester_number > 0
                ? (int) $akm->semester_number
                : $sequence;

            $semesters[] = [
                'semester_number' => $semesterNumber,
                'period_code' => (string) $period->code,
                'period_name' => (string) $period->name,
                'heading' => __('academic.student_khs.print.semester_heading', [
                    'semester' => $semesterNumber,
                    'period' => (string) $period->name,
                ]),
                'rows' => $rows,
                'total_sks' => $totalSks,
                'total_bobot_id' => number_format($totalBobot, 2, ',', '.'),
                'ips_id' => number_format($ips, 2, ',', '.'),
                'ipk_id' => number_format($ipk, 2, ',', '.'),
            ];

            $sequence++;
        }

        return [
            'title' => __('academic.student_khs.print.collective_title'),
            'heading' => __('academic.student_khs.print.collective_heading'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'filename_slug' => 'khs-kolektif-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $student->nim),
            'back_url' => StudentResource::getUrl('khs', ['record' => $student], panel: 'academic'),
            'kop' => $this->classReportService->buildKopHeader(),
            'summary' => $summary,
            'semesters' => $semesters,
            'kaprodi' => $this->resolveKaprodiSignatory($student->studyProgram),
        ];
    }

    /**
     * Build complete logic-free view and printable payload for Transkrip (ViewStudentTranscript)
     * and Cetak Transkrip Sementara (/academic/rep-transkripsmt/{student}).
     *
     * @return array<string, mixed>
     */
    public function buildTranscriptViewData(Student $student): array
    {
        $student->loadMissing(['studyProgram.faculty', 'entryPeriod']);
        $summary = $this->progressService->buildStudentSummaryHeader($student);

        $curriculumMeta = $this->resolveCurriculumCourseMetadataMap($student);

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $this->progressService->queryStudentEnrollments($student)
            ->where('is_in_transcript', true)
            ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
            ->get();

        $prepared = [];
        $totalSks = 0;
        $totalPassedSks = 0;
        $totalBobot = 0.0;

        foreach ($enrollments as $enrollment) {
            /** @var Course|null $course */
            $course = $enrollment->lectureClass?->course;
            $courseId = $course?->getKey();
            $meta = $courseId !== null ? ($curriculumMeta[$courseId] ?? null) : null;

            $semester = (int) ($meta['semester'] ?? $course?->default_semester ?? 1);
            $credits = $this->progressService->resolveEnrollmentCredits($enrollment);
            $gradePoint = (float) ($enrollment->grade_point ?? 0.0);
            $bobot = round($credits * $gradePoint, 2);
            $isPassed = $this->isEnrollmentPassed($enrollment);

            $totalSks += $credits;
            if ($isPassed) {
                $totalPassedSks += $credits;
            }
            $totalBobot += $bobot;

            $prepared[] = [
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'semester' => $semester,
                'credits' => $credits,
                'grade_letter' => (string) ($enrollment->grade_letter ?: '-'),
                'grade_point' => $gradePoint,
                'grade_point_formatted' => number_format($gradePoint, 2, ',', '.'),
                'bobot' => $bobot,
                'bobot_formatted' => number_format($bobot, 2, ',', '.'),
                'is_passed' => $isPassed,
            ];
        }

        usort($prepared, static function (array $a, array $b): int {
            $smtCmp = $a['semester'] <=> $b['semester'];
            if ($smtCmp !== 0) {
                return $smtCmp;
            }

            return strcmp($a['course_code'], $b['course_code']);
        });

        $rows = [];
        $rowNo = 1;
        foreach ($prepared as $item) {
            $item['no'] = $rowNo++;
            $rows[] = $item;
        }

        $ipk = $totalSks > 0
            ? round(min(4.00, $totalBobot / $totalSks), 2)
            : 0.00;

        $thesisTitle = Schema::hasTable('academic_final_projects')
            ? (string) (FinalProject::query()
                ->where('student_id', $student->getKey())
                ->orderByDesc('id')
                ->value('title') ?? '')
            : '';

        $educationLevelLabel = $this->resolveEducationLevelLabel($student->studyProgram);
        $birthDateLabel = $student->birth_date !== null
            ? $student->birth_date->locale(app()->getLocale())->translatedFormat('j F Y')
            : '-';
        $entryYearLabel = filled($student->cohort_year)
            ? (string) $student->cohort_year
            : (filled($student->entry_period_code) ? substr((string) $student->entry_period_code, 0, 4) : '-');

        return [
            'title' => __('academic.student_transcript.print.title'),
            'heading' => __('academic.student_transcript.print.heading'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'filename_slug' => 'transkrip-sementara-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $student->nim),
            'back_url' => StudentResource::getUrl('transcript', ['record' => $student], panel: 'academic'),
            'kop' => $this->classReportService->buildKopHeader(),
            'summary' => $summary,
            'student_meta' => [
                'study_program' => (string) ($student->studyProgram?->name ?? '-'),
                'nim' => (string) ($student->nim ?: '-'),
                'birth_place' => filled($student->birth_place) ? (string) $student->birth_place : '-',
                'birth_date' => $birthDateLabel,
                'education_level' => $educationLevelLabel,
                'full_name' => (string) ($student->full_name ?: '-'),
                'entry_year' => $entryYearLabel,
            ],
            'rows' => $rows,
            'total_sks' => $totalSks,
            'total_passed_sks' => $totalPassedSks,
            'total_bobot' => round($totalBobot, 2),
            'total_bobot_formatted' => number_format($totalBobot, 2, ',', '.'),
            'ipk' => $ipk,
            'ipk_formatted' => number_format($ipk, 2, ',', '.'),
            'thesis_title' => $thesisTitle,
            'dean' => $this->resolveDeanSignatory($student->studyProgram?->faculty),
            'kaprodi' => $this->resolveKaprodiSignatory($student->studyProgram),
        ];
    }

    /**
     * Build complete logic-free view data for Finalisasi MK (ManageStudentCourseFinalization).
     *
     * @return array<string, mixed>
     */
    public function buildFinalizationViewData(Student $student, string $filter = 'all', ?string $search = null): array
    {
        $student->loadMissing(['studyProgram']);
        $curriculumMeta = $this->resolveCurriculumCourseMetadataMap($student);

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $this->progressService->queryStudentEnrollments($student)
            ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
            ->get()
            ->sort(static function (LectureClassEnrollment $a, LectureClassEnrollment $b): int {
                $periodCmp = strcmp(
                    (string) ($b->lectureClass?->academicPeriod?->code ?? ''),
                    (string) ($a->lectureClass?->academicPeriod?->code ?? ''),
                );
                if ($periodCmp !== 0) {
                    return $periodCmp;
                }

                return strcmp(
                    (string) ($a->lectureClass?->course?->code ?? ''),
                    (string) ($b->lectureClass?->course?->code ?? ''),
                );
            })
            ->values();

        $allUsedMap = [];
        $passedSks = 0;
        $totalBobot = 0.0;
        $allRows = [];

        foreach ($enrollments as $enrollment) {
            /** @var LectureClass|null $class */
            $class = $enrollment->lectureClass;
            /** @var Course|null $course */
            $course = $class?->course;

            $enrollmentId = (int) $enrollment->getKey();
            $isUsed = (bool) ($enrollment->is_used_in_transcript ?? true);
            $isInTranscript = (bool) ($enrollment->is_in_transcript ?? false);
            $allUsedMap[$enrollmentId] = $isUsed;

            $credits = $this->progressService->resolveEnrollmentCredits($enrollment);
            $gradePoint = $enrollment->grade_point !== null ? (float) $enrollment->grade_point : 0.0;

            if ($isInTranscript && $this->isEnrollmentPassed($enrollment)) {
                $passedSks += $credits;
                $totalBobot += ($credits * $gradePoint);
            }

            $courseId = $course?->getKey();
            $meta = $courseId !== null ? ($curriculumMeta[$courseId] ?? null) : null;
            $courseTypeValue = $this->stringifyEnumOrScalar($course?->course_type, 'mandatory');
            $isMandatory = $meta !== null
                ? (bool) $meta['is_mandatory']
                : ($courseTypeValue !== 'elective');

            $isLocked = (bool) ($class?->is_grade_locked ?? false);

            $allRows[] = [
                'id' => $enrollmentId,
                'period_code' => (string) ($class?->academicPeriod?->code ?? '-'),
                'period_name' => (string) ($class?->academicPeriod?->name ?? '-'),
                'curriculum_year' => (string) ($class?->curriculum_year ?: $course?->curriculum_year ?: $student->curriculum_year ?: '-'),
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'credits' => $credits,
                'mandatory_code' => $isMandatory ? 'W' : 'P',
                'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '-',
                'is_grade_locked' => $isLocked,
                'lock_status_label' => $isLocked
                    ? __('academic.student_finalization.status.locked')
                    : __('academic.student_finalization.status.unlocked'),
                'is_used_in_transcript' => $isUsed,
                'is_in_transcript' => $isInTranscript,
            ];
        }

        $needle = Str::lower(trim((string) $search));

        $filtered = array_values(array_filter($allRows, static function (array $row) use ($filter, $needle): bool {
            $matchesFilter = match ($filter) {
                'used' => $row['is_used_in_transcript'] === true,
                'unused' => $row['is_used_in_transcript'] === false,
                'in_transcript' => $row['is_in_transcript'] === true,
                'not_in_transcript' => $row['is_in_transcript'] === false,
                default => true,
            };

            if (! $matchesFilter) {
                return false;
            }

            if ($needle === '') {
                return true;
            }

            $haystack = Str::lower(implode(' ', [
                $row['course_code'],
                $row['course_name'],
                $row['period_code'],
                $row['period_name'],
                $row['curriculum_year'],
            ]));

            return str_contains($haystack, $needle);
        }));

        $rows = [];
        $rowNo = 1;
        foreach ($filtered as $item) {
            $item['no'] = $rowNo++;
            $rows[] = $item;
        }

        $passedIpk = $passedSks > 0
            ? round(min(4.00, $totalBobot / $passedSks), 2)
            : 0.00;

        return [
            'rows' => $rows,
            'all_used_map' => $allUsedMap,
            'summary' => [
                'total_bobot' => round($totalBobot, 2),
                'total_bobot_formatted' => number_format($totalBobot, 2, ',', '.'),
                'passed_sks' => $passedSks,
                'passed_ipk' => $passedIpk,
                'passed_ipk_formatted' => number_format($passedIpk, 2, ',', '.'),
            ],
        ];
    }

    /**
     * Filter dropdown options for Finalisasi MK.
     *
     * @return array<string, string>
     */
    public function getFinalizationFilterOptions(): array
    {
        return [
            'all' => __('academic.student_finalization.filters.options.all'),
            'used' => __('academic.student_finalization.filters.options.used'),
            'unused' => __('academic.student_finalization.filters.options.unused'),
            'in_transcript' => __('academic.student_finalization.filters.options.in_transcript'),
            'not_in_transcript' => __('academic.student_finalization.filters.options.not_in_transcript'),
        ];
    }

    /**
     * Build complete logic-free view data for Nilai Kuliah (ViewStudentLectureGrades).
     *
     * @return array<string, mixed>
     */
    public function buildLectureGradesViewData(Student $student, ?int $academicPeriodId): array
    {
        $student->loadMissing(['studyProgram']);

        $period = $this->progressService->resolveTargetPeriodForStudent($student, $academicPeriodId);
        $periodId = $period?->getKey();

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $periodId !== null
            ? $this->progressService->queryStudentEnrollments($student)
                ->whereHas('lectureClass', static fn ($q) => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                ->with([
                    'lectureClass.course',
                    'lectureClass.evaluationComponents.gradeElement',
                    'scores',
                ])
                ->get()
                ->sortBy(static fn (LectureClassEnrollment $e): string => sprintf(
                    '%s-%s',
                    (string) ($e->lectureClass?->course?->code ?? ''),
                    (string) ($e->lectureClass?->name ?? ''),
                ))
                ->values()
            : collect();

        $isAnnouncementOpen = $this->resolveIsGradeAnnouncementOpen($student, $period, $enrollments);

        $courses = [];

        foreach ($enrollments as $enrollment) {
            /** @var LectureClass|null $class */
            $class = $enrollment->lectureClass;
            /** @var Course|null $course */
            $course = $class?->course;

            /** @var Collection<int, LectureClassStudentScore> $scoresByComponent */
            $scoresByComponent = $enrollment->scores->keyBy('lecture_class_evaluation_component_id');
            /** @var Collection<int, LectureClassEvaluationComponent> $evalComponents */
            $evalComponents = $class?->evaluationComponents ?? collect();

            $componentRows = [];
            foreach ($evalComponents as $component) {
                /** @var LectureClassStudentScore|null $scoreRow */
                $scoreRow = $scoresByComponent->get($component->getKey());
                $componentName = (string) ($component->gradeElement?->name
                    ?: $component->evaluation_type_code
                    ?: '-');

                $weightFormatted = number_format((float) $component->weight, 2, '.', '').'%';
                $scoreFormatted = $scoreRow instanceof LectureClassStudentScore && $scoreRow->score !== null
                    ? number_format((float) $scoreRow->score, 2, '.', '')
                    : '-';

                $componentRows[] = [
                    'name' => $componentName,
                    'weight_pct' => $weightFormatted,
                    'score_formatted' => $scoreFormatted,
                ];
            }

            if ($componentRows === []) {
                $componentRows[] = [
                    'name' => '-',
                    'weight_pct' => '-',
                    'score_formatted' => '-',
                ];
            }

            $finalGradeLabel = '';
            if ($enrollment->final_score !== null && filled($enrollment->grade_letter)) {
                $finalGradeLabel = sprintf(
                    '%s (%s)',
                    number_format((float) $enrollment->final_score, 2, '.', ''),
                    (string) $enrollment->grade_letter,
                );
            } elseif (filled($enrollment->grade_letter)) {
                $finalGradeLabel = (string) $enrollment->grade_letter;
            }

            $courses[] = [
                'enrollment_id' => (int) $enrollment->getKey(),
                'curriculum_year' => (string) ($class?->curriculum_year ?: $course?->curriculum_year ?: $student->curriculum_year ?: '-'),
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'class_name' => (string) ($class?->name ?? '-'),
                'components' => $componentRows,
                'component_count' => count($componentRows),
                'final_grade_label' => $finalGradeLabel,
            ];
        }

        return [
            'period_id' => $periodId !== null ? (int) $periodId : null,
            'period_code' => (string) ($period?->code ?? '-'),
            'period_name' => (string) ($period?->name ?? '-'),
            'is_announcement_open' => $isAnnouncementOpen,
            'announcement_message' => $isAnnouncementOpen
                ? __('academic.student_lecture_grades.banners.announcement_open')
                : __('academic.student_lecture_grades.banners.announcement_closed'),
            'courses' => $courses,
        ];
    }

    /**
     * Determine whether an enrollment is considered passed.
     */
    public function isEnrollmentPassed(LectureClassEnrollment $enrollment): bool
    {
        if ($enrollment->is_passed !== null) {
            return (bool) $enrollment->is_passed;
        }

        $letter = strtoupper(trim((string) ($enrollment->grade_letter ?? '')));
        if ($letter === '' || $letter === 'E' || $letter === 'T') {
            return false;
        }

        return (float) ($enrollment->grade_point ?? 0.0) > 0.0;
    }

    /**
     * Determine whether grade announcement is open for the student's period
     * (true if any enrolled class in that period has is_grade_published = true,
     * OR AcademicUnitSetting has is_khs_open = true for that period/unit).
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     */
    public function resolveIsGradeAnnouncementOpen(
        Student $student,
        ?AcademicPeriod $period,
        Collection $enrollments,
    ): bool {
        if ($enrollments->contains(static fn (LectureClassEnrollment $e): bool => (bool) ($e->lectureClass?->is_grade_published ?? false))) {
            return true;
        }

        if (! $period instanceof AcademicPeriod || ! Schema::hasTable('academic_unit_settings')) {
            return false;
        }

        $setting = AcademicUnitSetting::query()
            ->where('ref_academic_period_id', $period->getKey())
            ->where(static function ($q) use ($student): void {
                if ($student->study_program_id !== null) {
                    $q->where(static fn ($sub) => $sub->where('unit_type', 'study_program')->where('unit_id', (int) $student->study_program_id));
                }
                if ($student->studyProgram?->faculty_id !== null) {
                    $q->orWhere(static fn ($sub) => $sub->where('unit_type', 'faculty')->where('unit_id', (int) $student->studyProgram->faculty_id));
                }
                $q->orWhere('unit_type', 'university');
            })
            ->orderByRaw("CASE unit_type WHEN 'study_program' THEN 1 WHEN 'faculty' THEN 2 ELSE 3 END")
            ->first();

        return $setting instanceof AcademicUnitSetting && (bool) $setting->is_khs_open;
    }

    /**
     * Resolve next semester maximum allowed SKS from curriculum_level_credit_limits
     * matching student curriculum year, degree level, and current IPS, falling back
     * to AKM max_credit_limit or 24.
     */
    public function resolveNextSemesterMaxSks(Student $student, float $ips, ?StudentSemesterStatus $akm): int
    {
        if (
            Schema::hasTable('curriculum_level_credit_limits')
            && Schema::hasTable('ref_university_education_levels')
        ) {
            $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
            $curriculumYear = trim((string) ($student->curriculum_year ?: '2026'));

            $levelId = RefUniversityEducationLevel::query()
                ->whereRaw('UPPER(TRIM(degree_code)) = ?', [$degreeCode])
                ->value('id');

            if ($levelId !== null) {
                $limit = CurriculumLevelCreditLimit::query()
                    ->where('curriculum_year', $curriculumYear)
                    ->where('education_level_id', (int) $levelId)
                    ->where('min_ips', '<=', $ips)
                    ->where('max_ips', '>=', $ips)
                    ->orderByDesc('max_credits')
                    ->first();

                if ($limit instanceof CurriculumLevelCreditLimit && (int) $limit->max_credits > 0) {
                    return (int) $limit->max_credits;
                }
            }
        }

        if ($akm instanceof StudentSemesterStatus && (int) $akm->max_credit_limit > 0) {
            return (int) $akm->max_credit_limit;
        }

        return 24;
    }

    /**
     * Build a map of course_id => ['semester' => int, 'is_mandatory' => bool]
     * from study_program_curriculum_courses for the student's study program & curriculum year.
     *
     * @return array<int, array{semester: int, is_mandatory: bool}>
     */
    public function resolveCurriculumCourseMetadataMap(Student $student): array
    {
        if (
            ! Schema::hasTable('study_program_curricula')
            || ! Schema::hasTable('study_program_curriculum_courses')
            || $student->study_program_id === null
        ) {
            return [];
        }

        $curriculumQuery = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', (int) $student->study_program_id);

        if (filled($student->curriculum_year)) {
            $curriculum = (clone $curriculumQuery)
                ->where('curriculum_year', (string) $student->curriculum_year)
                ->first()
                ?? $curriculumQuery->orderByDesc('curriculum_year')->first();
        } else {
            $curriculum = $curriculumQuery->orderByDesc('curriculum_year')->first();
        }

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return [];
        }

        return StudyProgramCurriculumCourse::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->get()
            ->mapWithKeys(static fn (StudyProgramCurriculumCourse $item): array => [
                (int) $item->course_id => [
                    'semester' => (int) ($item->semester ?: 1),
                    'is_mandatory' => (bool) $item->is_mandatory,
                ],
            ])
            ->all();
    }

    /**
     * Resolve formatted education level label (e.g. "S1 - Strata 1") for printable transcript.
     */
    public function resolveEducationLevelLabel(?StudyProgram $program): string
    {
        $code = trim((string) ($program?->degree_level ?? 'S1'));

        if (Schema::hasTable('ref_university_education_levels') && $code !== '') {
            $level = RefUniversityEducationLevel::query()
                ->whereRaw('UPPER(TRIM(degree_code)) = ?', [strtoupper($code)])
                ->first();

            if ($level instanceof RefUniversityEducationLevel && filled($level->degree_name)) {
                return sprintf('%s - %s', $level->degree_code, $level->degree_name);
            }
        }

        return $code !== '' ? $code : '-';
    }

    /**
     * Resolve Head of Study Program (Ketua Prodi) signatory block including NIP/NUPTK.
     *
     * @return array{date_label: string, title: string, name: string, id_label: string}
     */
    public function resolveKaprodiSignatory(?StudyProgram $program): array
    {
        $locale = app()->getLocale();
        $dateLabel = now()->locale($locale)->translatedFormat('j F Y');
        $fallbackName = $this->resolveCampusSignatoryName();
        $name = filled($program?->head_of_program_name)
            ? trim((string) $program->head_of_program_name)
            : $fallbackName;

        $idNumber = $this->lookupEmployeeIdByName($name) ?: $this->resolveCampusSignatoryId();

        return [
            'date_label' => $dateLabel,
            'title' => __('academic.student_khs.print.kaprodi_title', [
                'program' => (string) ($program?->name ?? ''),
            ]),
            'name' => $name,
            'id_label' => $idNumber !== ''
                ? __('academic.student_khs.print.nip_label', ['number' => $idNumber])
                : __('academic.student_khs.print.nip_blank'),
        ];
    }

    /**
     * Resolve Faculty Dean (Dekan) signatory block including NIP/NUPTK.
     *
     * @return array{date_label: string, title: string, name: string, id_label: string}
     */
    public function resolveDeanSignatory(?Faculty $faculty): array
    {
        $locale = app()->getLocale();
        $dateLabel = now()->locale($locale)->translatedFormat('j F Y');
        $fallbackName = $this->resolveCampusSignatoryName();
        $name = filled($faculty?->dean_name)
            ? trim((string) $faculty->dean_name)
            : $fallbackName;

        $idNumber = $this->lookupEmployeeIdByName($name) ?: $this->resolveCampusSignatoryId();

        return [
            'date_label' => $dateLabel,
            'title' => __('academic.student_transcript.print.dean_title', [
                'faculty' => (string) ($faculty?->name ?? ''),
            ]),
            'name' => $name,
            'id_label' => $idNumber !== ''
                ? __('academic.student_khs.print.nip_label', ['number' => $idNumber])
                : __('academic.student_khs.print.nip_blank'),
        ];
    }

    /**
     * Attempt to look up an employee's NIP / NUPTK / NIDN from academic_lecturers by display name.
     */
    public function lookupEmployeeIdByName(string $name): string
    {
        $clean = trim($name);
        if ($clean === '' || str_starts_with($clean, '.') || ! Schema::hasTable('academic_lecturers')) {
            return '';
        }

        $employee = Employee::query()
            ->withoutUnitScope()
            ->where('full_name', $clean)
            ->first();

        if (! $employee instanceof Employee) {
            $employee = Employee::query()
                ->withoutUnitScope()
                ->where('full_name', 'like', '%'.Str::limit($clean, 40, '').'%')
                ->first();
        }

        if (! $employee instanceof Employee) {
            return '';
        }

        foreach ([$employee->nip, $employee->nuptk, $employee->nidn] as $candidate) {
            if (filled($candidate)) {
                return (string) $candidate;
            }
        }

        return '';
    }

    /**
     * Safely resolve fallback campus signatory name from CampusSettings.
     */
    public function resolveCampusSignatoryName(): string
    {
        try {
            $name = trim((string) (app(CampusSettings::class)->signatory_name ?? ''));

            return $name !== '' ? $name : '........................................';
        } catch (Throwable) {
            return '........................................';
        }
    }

    /**
     * Safely extract a string representation from any BackedEnum, UnitEnum, or scalar value.
     */
    public function stringifyEnumOrScalar(mixed $value, string $default = ''): string
    {
        if ($value instanceof \BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof \UnitEnum) {
            return $value->name;
        }

        if ($value === null) {
            return $default;
        }

        $str = (string) $value;

        return $str !== '' ? $str : $default;
    }

    /**
     * Safely resolve fallback campus signatory ID number from CampusSettings.
     */
    public function resolveCampusSignatoryId(): string
    {
        try {
            return trim((string) (app(CampusSettings::class)->signatory_id_number ?? ''));
        } catch (Throwable) {
            return '';
        }
    }
}
