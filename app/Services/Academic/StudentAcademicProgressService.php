<?php

namespace App\Services\Academic;

use App\Enums\StudentStatusCode;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\CurriculumLevelEvaluationRule;
use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassWeeklySchedule;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Settings\AcademicSettings;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reusable business & view-model service powering SIM Akademik Portal > Mahasiswa
 * detail clusters:
 * - Shared 2-column Student Summary Header strip (Status Semester, Kemajuan Belajar, KRS)
 * - Kemajuan Belajar 5-chart analytics & printable A4 progress report (with pure SVG coordinates)
 * - Kartu Rencana Studi (Riwayat KRS) period resolution, schedule formatting, and status banners
 *
 * All helper methods are public for cross-service & widget reuse with zero @php in Blade.
 */
class StudentAcademicProgressService
{
    public const DEFAULT_GRADUATION_CREDITS = 145;

    public const DEFAULT_MIN_GPA = 2.00;

    public const WARNING_SEMESTER_START = 8;

    public const DO_SEMESTER_START = 14;

    public const MAX_CHART_SEMESTER = 15;

    public function __construct(
        public readonly SemesterStatusService $semesterStatusService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Prepare the shared logic-free 2-column Student Summary Strip payload used identically
     * across Status Semester (detail/edit/add), Kemajuan Belajar, and Kartu Rencana Studi.
     *
     * @return array{
     *     nim: string,
     *     full_name: string,
     *     study_program: string,
     *     student_status: string,
     *     entry_period: string,
     *     curriculum_year: string,
     *     semester: string,
     *     academic_advisor: string,
     *     passed_sks_ipk: string,
     *     total_sks_ipk: string
     * }
     */
    public function buildStudentSummaryHeader(Student $student): array
    {
        $student->loadMissing([
            'studyProgram',
            'entryPeriod',
            'advisorLecturer',
            'academicAdvisor',
            'semesterStatuses.academicPeriod',
            'semesterStatuses.advisorEmployee',
        ]);

        $latestAkm = $student->resolveLatestSemesterStatus();

        $programLabel = '-';
        if ($student->studyProgram !== null) {
            $degree = trim((string) ($student->studyProgram->degree_level ?? ''));
            $name = trim((string) ($student->studyProgram->name ?? ''));
            $programLabel = $degree !== '' ? sprintf('%s - %s', $degree, $name) : ($name !== '' ? $name : '-');
        }

        $statusLabel = '-';
        if ($student->status_code instanceof StudentStatusCode) {
            $statusLabel = $student->status_code->getLabel();
        } elseif (is_string($student->status_code) && filled($student->status_code)) {
            $enum = StudentStatusCode::tryFrom($student->status_code);
            $statusLabel = $enum instanceof StudentStatusCode ? $enum->getLabel() : $student->status_code;
        }

        $entryPeriodLabel = '-';
        if ($student->entryPeriod !== null) {
            $entryPeriodLabel = trim((string) ($student->entryPeriod->name ?: $student->entryPeriod->code));
        } elseif (filled($student->entry_period_code)) {
            $entryPeriodLabel = (string) $student->entry_period_code;
        }

        $semesterValue = $latestAkm instanceof StudentSemesterStatus
            ? (int) $latestAkm->semester_number
            : (int) ($student->current_semester ?: 1);

        $advisorName = '-';
        if ($latestAkm?->advisorEmployee instanceof Employee) {
            $advisorName = (string) ($latestAkm->advisorEmployee->full_name_with_titles ?: $latestAkm->advisorEmployee->full_name);
        } elseif ($student->academicAdvisor instanceof Employee) {
            $advisorName = (string) ($student->academicAdvisor->full_name_with_titles ?: $student->academicAdvisor->full_name);
        } elseif ($student->advisorLecturer !== null) {
            $advisorName = (string) ($student->advisorLecturer->display_name ?: $student->advisorLecturer->full_name);
        }

        $passedSks = $latestAkm instanceof StudentSemesterStatus
            ? (int) $latestAkm->passed_credits
            : (int) ($student->total_credits ?? 0);
        $passedIpk = $latestAkm instanceof StudentSemesterStatus
            ? (float) $latestAkm->passed_ipk
            : (float) ($student->gpa ?? 0.00);

        $totalSks = $latestAkm instanceof StudentSemesterStatus
            ? (int) $latestAkm->total_credits
            : (int) ($student->total_credits ?? 0);
        $totalIpk = $latestAkm instanceof StudentSemesterStatus
            ? (float) ($latestAkm->ipk ?: $latestAkm->total_ipk)
            : (float) ($student->gpa ?? 0.00);

        return [
            'nim' => (string) ($student->nim ?: '-'),
            'full_name' => (string) ($student->full_name ?: '-'),
            'study_program' => $programLabel,
            'student_status' => $statusLabel,
            'entry_period' => $entryPeriodLabel,
            'curriculum_year' => filled($student->curriculum_year) ? (string) $student->curriculum_year : '-',
            'semester' => (string) $semesterValue,
            'academic_advisor' => $advisorName,
            'passed_sks_ipk' => sprintf('%d / %s', $passedSks, number_format($passedIpk, 2, '.', '')),
            'total_sks_ipk' => sprintf('%d / %s', $totalSks, number_format($totalIpk, 2, '.', '')),
        ];
    }

    /**
     * Build complete structured analytics datasets powering all 5 Kemajuan Belajar
     * native Filament 5 ChartWidgets AND the printable A4 progress report.
     *
     * @return array<string, mixed>
     */
    public function buildProgressAnalytics(Student $student): array
    {
        $student->loadMissing(['studyProgram']);

        [$graduationThreshold, $minGpa] = $this->resolveAcademicThresholds($student);

        /** @var Collection<int, StudentSemesterStatus> $statuses */
        $statuses = $student->semesterStatuses()
            ->with('academicPeriod')
            ->orderBy('semester_number')
            ->orderBy('id')
            ->get()
            ->values();

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $this->queryStudentEnrollments($student)
            ->with(['lectureClass.course', 'lectureClass.academicPeriod'])
            ->get();

        $statusLabelsMap = SemesterStatusService::semesterStatusOptions();

        // Map semester_number -> latest status record for that semester
        $bySemester = [];
        foreach ($statuses as $akm) {
            $smt = max(1, min(self::MAX_CHART_SEMESTER, (int) $akm->semester_number));
            $bySemester[$smt] = $akm;
        }
        ksort($bySemester);

        // 1. Perkuliahan Mahasiswa (X: 0..15, Y: 0..30)
        $lectureLabels = [];
        $lectureSksTaken = [];
        $warningZone = [];
        $doZone = [];

        $maxRecordedSemester = $bySemester !== [] ? (int) max(array_keys($bySemester)) : 0;

        for ($s = 0; $s <= self::MAX_CHART_SEMESTER; $s++) {
            $lectureLabels[] = (string) $s;
            if ($s === 0) {
                $lectureSksTaken[] = 0;
            } elseif (isset($bySemester[$s])) {
                $lectureSksTaken[] = (int) $bySemester[$s]->semester_credits;
            } elseif ($s <= $maxRecordedSemester) {
                $lectureSksTaken[] = 0;
            } else {
                $lectureSksTaken[] = null;
            }

            $warningZone[] = ($s >= self::WARNING_SEMESTER_START && $s <= self::DO_SEMESTER_START) ? 30 : null;
            $doZone[] = ($s >= self::DO_SEMESTER_START) ? 30 : null;
        }

        // 2. SKS Lulus (labels 1..maxSemester, cumulative passed SKS + threshold line)
        // 4. Indeks Prestasi (labels 1..maxSemester, IPS, IPK, IPK Lulus + min GPA line)
        $progressMaxSem = max(1, $maxRecordedSemester);
        $passedLabels = [];
        $passedCumulative = [];
        $passedThresholdSeries = [];

        $gpaLabels = [];
        $ipsSeries = [];
        $ipkSeries = [];
        $ipkLulusSeries = [];
        $minGpaSeries = [];

        $runningPassed = 0;
        $latestPassedSks = 0;

        for ($s = 1; $s <= $progressMaxSem; $s++) {
            $passedLabels[] = (string) $s;
            $gpaLabels[] = (string) $s;
            $passedThresholdSeries[] = $graduationThreshold;
            $minGpaSeries[] = round($minGpa, 2);

            if (isset($bySemester[$s])) {
                /** @var StudentSemesterStatus $row */
                $row = $bySemester[$s];
                $rowPassed = (int) $row->passed_credits;
                $runningPassed = $rowPassed > 0 ? $rowPassed : ($runningPassed + (int) $row->semester_credits);
                $latestPassedSks = $runningPassed;

                $passedCumulative[] = $runningPassed;
                $ipsSeries[] = round((float) $row->ips, 2);
                $ipkVal = (float) ($row->ipk ?: $row->total_ipk);
                $ipkSeries[] = round($ipkVal, 2);
                $ipkLulusVal = (float) ($row->passed_ipk ?: $ipkVal);
                $ipkLulusSeries[] = round($ipkLulusVal, 2);
            } else {
                $passedCumulative[] = $runningPassed;
                $ipsSeries[] = 0.00;
                $ipkSeries[] = $ipkSeries !== [] ? end($ipkSeries) : 0.00;
                $ipkLulusSeries[] = $ipkLulusSeries !== [] ? end($ipkLulusSeries) : 0.00;
            }
        }

        if ($statuses->isEmpty()) {
            $latestPassedSks = (int) ($student->total_credits ?? 0);
            $passedCumulative = [$latestPassedSks];
            $ipsSeries = [round((float) ($student->gpa ?? 0.00), 2)];
            $ipkSeries = [round((float) ($student->gpa ?? 0.00), 2)];
            $ipkLulusSeries = [round((float) ($student->gpa ?? 0.00), 2)];
        }

        // 3. SKS Tempuh (passed_sks vs remaining_sks)
        $remainingSks = max(0, $graduationThreshold - $latestPassedSks);

        // 5. Perbandingan Nilai (SKS grouped by grade letter A, B, C, D, E)
        $gradeBuckets = [
            'A' => 0,
            'B' => 0,
            'C' => 0,
            'D' => 0,
            'E' => 0,
        ];

        foreach ($enrollments as $enrollment) {
            $rawLetter = strtoupper(trim((string) ($enrollment->grade_letter ?? '')));
            if ($rawLetter === '') {
                continue;
            }

            $baseLetter = substr($rawLetter, 0, 1);
            if (! array_key_exists($baseLetter, $gradeBuckets)) {
                continue;
            }

            $credits = $this->resolveEnrollmentCredits($enrollment);
            $gradeBuckets[$baseLetter] += $credits;
        }

        $nonZeroGrades = array_filter($gradeBuckets, static fn (int $sks): bool => $sks > 0);
        $hasGrades = $nonZeroGrades !== [];
        $gradeComparisonMap = $hasGrades ? $nonZeroGrades : ['-' => 0];
        $totalGradedSks = (int) array_sum($nonZeroGrades);

        // 6. Tabular semester summary rows for printable report
        $semesterRows = [];
        foreach ($statuses as $akm) {
            $statusSlug = (string) ($akm->status ?: StudentSemesterStatus::statusCodeToSlug($akm->status_code));
            $semesterRows[] = [
                'period_code' => (string) ($akm->academicPeriod?->code ?? '-'),
                'period_name' => (string) ($akm->academicPeriod?->name ?? '-'),
                'semester_number' => (int) $akm->semester_number,
                'status_label' => $statusLabelsMap[$statusSlug] ?? $statusSlug,
                'semester_credits' => (int) $akm->semester_credits,
                'passed_credits' => (int) $akm->passed_credits,
                'ips_display' => number_format((float) $akm->ips, 2, ',', '.'),
                'ipk_display' => number_format((float) ($akm->ipk ?: $akm->total_ipk), 2, ',', '.'),
                'max_credit_limit' => (int) ($akm->max_credit_limit ?: 24),
            ];
        }

        return [
            'graduation_threshold' => $graduationThreshold,
            'min_gpa' => round($minGpa, 2),
            'lecture_progress' => [
                'labels' => $lectureLabels,
                'sks_taken' => $lectureSksTaken,
                'warning_start' => self::WARNING_SEMESTER_START,
                'do_start' => self::DO_SEMESTER_START,
                'warning_zone' => $warningZone,
                'do_zone' => $doZone,
            ],
            'passed_credits' => [
                'labels' => $passedLabels,
                'cumulative_passed_sks' => $passedCumulative,
                'threshold_series' => $passedThresholdSeries,
                'graduation_threshold' => $graduationThreshold,
            ],
            'completed_credits' => [
                'passed_sks' => $latestPassedSks,
                'remaining_sks' => $remainingSks,
                'threshold' => $graduationThreshold,
            ],
            'gpa_progress' => [
                'labels' => $gpaLabels,
                'ips' => $ipsSeries,
                'ipk' => $ipkSeries,
                'ipk_lulus' => $ipkLulusSeries,
                'min_gpa' => round($minGpa, 2),
                'min_gpa_series' => $minGpaSeries,
            ],
            'grade_comparison' => [
                'has_grades' => $hasGrades,
                'by_letter' => $gradeComparisonMap,
                'all_letters' => $gradeBuckets,
                'labels' => array_keys($gradeComparisonMap),
                'values' => array_values($gradeComparisonMap),
                'total_graded_sks' => $totalGradedSks,
            ],
            'semester_rows' => $semesterRows,
        ];
    }

    /**
     * Build complete logic-free payload for the authenticated A4 printable report
     * Cetak Grafik (/academic/rep-kemajuan-belajar/{student}), including pure
     * service-calculated SVG chart geometry (zero external JS, zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    public function buildPrintableProgressReportData(Student $student): array
    {
        $summary = $this->buildStudentSummaryHeader($student);
        $analytics = $this->buildProgressAnalytics($student);

        return [
            'title' => __('academic.study_progress.print.title'),
            'heading' => __('academic.study_progress.print.heading'),
            'orientation' => 'portrait',
            'use_kop' => true,
            'filename_slug' => 'kemajuan-belajar-'.preg_replace('/[^A-Za-z0-9_-]/', '', (string) $student->nim),
            'back_url' => StudentResource::getUrl('progress', ['record' => $student], panel: 'academic'),
            'kop' => $this->classReportService->buildKopHeader(),
            'summary' => $summary,
            'analytics' => $analytics,
            'svg_charts' => [
                'lecture_progress' => $this->buildLectureProgressSvgGeometry($analytics['lecture_progress']),
                'gpa_progress' => $this->buildGpaProgressSvgGeometry($analytics['gpa_progress']),
                'passed_credits' => $this->buildPassedCreditsSvgGeometry($analytics['passed_credits']),
                'grade_bars' => $this->buildGradeDistributionBars($analytics['grade_comparison']),
            ],
        ];
    }

    /**
     * Build complete logic-free view data for Kartu Rencana Studi (ViewStudentKrs).
     *
     * @return array<string, mixed>
     */
    public function buildStudentKrsViewData(Student $student, ?int $academicPeriodId): array
    {
        $student->loadMissing(['studyProgram']);

        $period = $this->resolveTargetPeriodForStudent($student, $academicPeriodId);
        $periodId = $period?->getKey();

        /** @var StudentSemesterStatus|null $akm */
        $akm = $periodId !== null
            ? $student->semesterStatuses()
                ->where('ref_academic_period_id', $periodId)
                ->first()
            : null;

        /** @var Collection<int, LectureClassEnrollment> $enrollments */
        $enrollments = $periodId !== null
            ? $this->queryStudentEnrollments($student)
                ->whereHas('lectureClass', static fn ($q) => $q->withoutUnitScope()->where('ref_academic_period_id', $periodId))
                ->with([
                    'lectureClass.course',
                    'lectureClass.weeklySchedules.room',
                ])
                ->get()
                ->sortBy(static fn (LectureClassEnrollment $e): string => sprintf(
                    '%s-%s',
                    (string) ($e->lectureClass?->course?->code ?? ''),
                    (string) ($e->lectureClass?->name ?? ''),
                ))
                ->values()
            : collect();

        $rows = [];
        $totalSks = 0;
        $rowNo = 1;

        foreach ($enrollments as $enrollment) {
            /** @var LectureClass|null $class */
            $class = $enrollment->lectureClass;
            /** @var Course|null $course */
            $course = $class?->course;

            $credits = $this->resolveEnrollmentCredits($enrollment);
            $totalSks += $credits;

            $scheduleLines = $this->formatWeeklyScheduleLines($class?->weeklySchedules ?? collect());

            $rows[] = [
                'no' => $rowNo++,
                'course_code' => (string) ($course?->code ?? '-'),
                'course_name' => (string) ($course?->name ?? '-'),
                'class_name' => (string) ($class?->name ?? '-'),
                'credits' => $credits,
                'schedule_lines' => $scheduleLines,
                'schedule_label' => $scheduleLines !== [] ? implode("\n", $scheduleLines) : '-',
                'notes' => filled($enrollment->notes) ? (string) $enrollment->notes : '',
            ];
        }

        $creditLimit = (int) ($akm?->max_credit_limit ?: 24);
        $semesterNumber = (int) ($akm?->semester_number ?: $student->current_semester ?: 1);
        $isKrsApproved = $akm instanceof StudentSemesterStatus
            && ((bool) $akm->is_krs_approved || (string) $akm->krs_status === StudentSemesterStatus::KRS_APPROVED);

        $programName = (string) ($student->studyProgram?->name ?? '-');
        $periodBannerLine = $this->resolveKrsPeriodBannerLine($student, $period, $programName);
        $validationBannerLine = $isKrsApproved
            ? __('academic.student_krs.banners.validated')
            : __('academic.student_krs.banners.not_validated');

        return [
            'period_id' => $periodId !== null ? (int) $periodId : null,
            'period_code' => (string) ($period?->code ?? '-'),
            'period_name' => (string) ($period?->name ?? '-'),
            'rows' => $rows,
            'total_sks' => $totalSks,
            'credit_limit' => $creditLimit,
            'semester_number' => $semesterNumber,
            'is_krs_approved' => $isKrsApproved,
            'show_permendikbud_warning' => $semesterNumber <= 2 && $totalSks > 20,
            'period_banner_line' => $periodBannerLine,
            'validation_banner_line' => $validationBannerLine,
        ];
    }

    /**
     * Resolve selectable academic period options for KRS filter (latest first).
     *
     * @return array<int, string>
     */
    public function getStudentPeriodOptions(Student $student): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->get()
            ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                (int) $period->getKey() => sprintf('%s - %s', $period->code, $period->name),
            ])
            ->all();
    }

    /**
     * Resolve standard selectable semester statuses (excluding exit/graduation statuses,
     * while optionally preserving an existing record's current status).
     *
     * @return array<string, string>
     */
    public function getSelectableSemesterStatusOptions(?string $includeStatus = null): array
    {
        $all = SemesterStatusService::semesterStatusOptions();
        $excluded = SemesterStatusService::EXIT_STATUSES;

        $filtered = [];
        foreach ($all as $slug => $label) {
            if (in_array($slug, $excluded, true) && $slug !== $includeStatus) {
                continue;
            }

            $filtered[$slug] = $label;
        }

        return $filtered;
    }

    /**
     * Resolve academic period options not yet assigned to this student (for CreateStudentSemesterStatus).
     *
     * @return array<int, string>
     */
    public function getAvailableAcademicPeriodOptionsForStudent(Student $student, ?int $excludeStatusId = null): array
    {
        $assignedIds = $student->semesterStatuses()
            ->when($excludeStatusId !== null, static fn ($q) => $q->where('id', '!=', $excludeStatusId))
            ->pluck('ref_academic_period_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return AcademicPeriod::query()
            ->when($assignedIds !== [], static fn ($q) => $q->whereNotIn('id', $assignedIds))
            ->orderByDesc('code')
            ->get()
            ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                (int) $period->getKey() => sprintf('%s - %s', $period->code, $period->name),
            ])
            ->all();
    }

    /**
     * Resolve default academic period ID for creating a new StudentSemesterStatus
     * (prefers active 2026 Ganjil when unassigned, otherwise first available option).
     */
    public function resolveDefaultCreatePeriodId(Student $student): ?int
    {
        $available = $this->getAvailableAcademicPeriodOptionsForStudent($student);

        if ($available === []) {
            return null;
        }

        $defaultId = $this->semesterStatusService->resolveDefaultAcademicPeriodId();

        if ($defaultId !== null && array_key_exists($defaultId, $available)) {
            return $defaultId;
        }

        $firstKey = array_key_first($available);

        return $firstKey !== null ? (int) $firstKey : null;
    }

    /**
     * Resolve semester package options (1..14).
     *
     * @return array<int, string>
     */
    public function getSemesterPackageOptions(): array
    {
        $options = [];
        for ($i = 1; $i <= 14; $i++) {
            $options[$i] = (string) $i;
        }

        return $options;
    }

    /**
     * Build view-ready detail payload for ViewStudentSemesterStatus.
     *
     * @return array{
     *     period: string,
     *     status_label: string,
     *     status_color: string,
     *     semester_package: string,
     *     sk_number: string,
     *     sk_date: string
     * }
     */
    public function buildSemesterStatusDetailData(StudentSemesterStatus $semesterStatus): array
    {
        $semesterStatus->loadMissing('academicPeriod');

        $statusSlug = (string) ($semesterStatus->status ?: StudentSemesterStatus::statusCodeToSlug($semesterStatus->status_code));
        $statusLabels = SemesterStatusService::semesterStatusOptions();

        $statusColor = match ($statusSlug) {
            StudentSemesterStatus::STATUS_ACTIVE => 'success',
            StudentSemesterStatus::STATUS_LEAVE,
            StudentSemesterStatus::STATUS_DOUBLE_DEGREE,
            StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => 'info',
            StudentSemesterStatus::STATUS_GRADUATED => 'primary',
            StudentSemesterStatus::STATUS_DROPOUT,
            StudentSemesterStatus::STATUS_WITHDRAWN => 'danger',
            default => 'warning',
        };

        $skNumber = filled($semesterStatus->advisor_sk_number)
            ? (string) $semesterStatus->advisor_sk_number
            : (filled($semesterStatus->sk_number) ? (string) $semesterStatus->sk_number : '-');

        $skDateObj = $semesterStatus->advisor_sk_date ?? $semesterStatus->sk_date;
        $skDate = $skDateObj !== null ? $skDateObj->format('d-m-Y') : '-';

        $periodLabel = $semesterStatus->academicPeriod !== null
            ? (string) ($semesterStatus->academicPeriod->name ?: $semesterStatus->academicPeriod->code)
            : '-';

        $packageVal = $semesterStatus->semester_package ?? $semesterStatus->semester_number ?? 1;

        return [
            'period' => $periodLabel,
            'status_label' => $statusLabels[$statusSlug] ?? $statusSlug,
            'status_color' => $statusColor,
            'semester_package' => (string) $packageVal,
            'sk_number' => $skNumber,
            'sk_date' => $skDate,
        ];
    }

    /**
     * Resolve graduation target SKS (default 145) and minimum GPA (default 2.00) from
     * curriculum academic provisions or AcademicSettings when configured.
     *
     * @return array{0: int, 1: float}
     */
    public function resolveAcademicThresholds(Student $student): array
    {
        $graduationThreshold = self::DEFAULT_GRADUATION_CREDITS;
        $minGpa = self::DEFAULT_MIN_GPA;

        $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
        $curriculumYear = trim((string) ($student->curriculum_year ?: '2026'));

        // Optional curriculum_level_academic_provisions table check if present
        if (Schema::hasTable('curriculum_level_academic_provisions') && Schema::hasTable('ref_university_education_levels')) {
            $levelId = RefUniversityEducationLevel::query()
                ->whereRaw('UPPER(TRIM(degree_code)) = ?', [$degreeCode])
                ->value('id');

            if ($levelId !== null) {
                $provision = DB::table('curriculum_level_academic_provisions')
                    ->where('curriculum_year', $curriculumYear)
                    ->where('education_level_id', (int) $levelId)
                    ->first();

                if ($provision !== null) {
                    if (isset($provision->min_graduation_credits) && (int) $provision->min_graduation_credits > 0) {
                        $graduationThreshold = (int) $provision->min_graduation_credits;
                    }
                    if (isset($provision->min_gpa) && (float) $provision->min_gpa > 0) {
                        $minGpa = (float) $provision->min_gpa;
                    }

                    return [$graduationThreshold, $minGpa];
                }
            }
        }

        // Fallback to curriculum_level_evaluation_rules for min_gpa if configured
        if (Schema::hasTable('curriculum_level_evaluation_rules') && Schema::hasTable('ref_university_education_levels')) {
            $levelId = RefUniversityEducationLevel::query()
                ->whereRaw('UPPER(TRIM(degree_code)) = ?', [$degreeCode])
                ->value('id');

            if ($levelId !== null) {
                $latestRule = CurriculumLevelEvaluationRule::query()
                    ->where('curriculum_year', $curriculumYear)
                    ->where('education_level_id', (int) $levelId)
                    ->orderByDesc('semester')
                    ->first();

                if ($latestRule instanceof CurriculumLevelEvaluationRule && (float) $latestRule->min_gpa > 0) {
                    $minGpa = (float) $latestRule->min_gpa;
                }
            }
        }

        // Check AcademicSettings for institution-wide minimum graduation credits / GPA
        try {
            /** @var AcademicSettings $settings */
            $settings = app(AcademicSettings::class);
            if ($settings->min_graduation_credits > 0 && $graduationThreshold === self::DEFAULT_GRADUATION_CREDITS) {
                $graduationThreshold = max(self::DEFAULT_GRADUATION_CREDITS, (int) $settings->min_graduation_credits);
            }
            if ($settings->min_graduation_gpa > 0 && $minGpa === self::DEFAULT_MIN_GPA) {
                $minGpa = (float) $settings->min_graduation_gpa;
            }
        } catch (Throwable) {
            // Keep safe defaults (145 SKS / 2.00 GPA) if settings table is not yet seeded
        }

        return [$graduationThreshold, $minGpa];
    }

    /**
     * Resolve the target AcademicPeriod for Kartu Rencana Studi:
     * explicit query/select ID -> latest student AKM period -> active 2026 Ganjil -> latest period.
     */
    public function resolveTargetPeriodForStudent(Student $student, ?int $academicPeriodId): ?AcademicPeriod
    {
        if ($academicPeriodId !== null && $academicPeriodId > 0) {
            $explicit = AcademicPeriod::query()->find($academicPeriodId);
            if ($explicit instanceof AcademicPeriod) {
                return $explicit;
            }
        }

        $latestAkm = $student->resolveLatestSemesterStatus();
        if ($latestAkm instanceof StudentSemesterStatus && $latestAkm->ref_academic_period_id !== null) {
            $fromAkm = AcademicPeriod::query()->find($latestAkm->ref_academic_period_id);
            if ($fromAkm instanceof AcademicPeriod) {
                return $fromAkm;
            }
        }

        $defaultId = $this->semesterStatusService->resolveDefaultAcademicPeriodId();
        if ($defaultId !== null) {
            $default = AcademicPeriod::query()->find($defaultId);
            if ($default instanceof AcademicPeriod) {
                return $default;
            }
        }

        return AcademicPeriod::query()->orderByDesc('code')->first();
    }

    /**
     * Format weekly schedules into stacked human-readable lines:
     * "{Hari}, {start} s.d {end} @ {room_code}" or "{Hari}, {start} s.d {end}" when no room.
     *
     * @param  Collection<int, LectureClassWeeklySchedule>  $schedules
     * @return list<string>
     */
    public function formatWeeklyScheduleLines(Collection $schedules): array
    {
        $dayNames = __('academic.student_krs.days');
        $lines = [];

        foreach ($schedules as $slot) {
            $dayNum = (int) $slot->day_of_week;
            $dayLabel = is_array($dayNames) && isset($dayNames[$dayNum])
                ? (string) $dayNames[$dayNum]
                : (string) $dayNum;

            $start = substr((string) $slot->start_time, 0, 5);
            $end = substr((string) $slot->end_time, 0, 5);
            $roomCode = trim((string) ($slot->room?->code ?: $slot->room?->name ?: ''));

            $timeRange = __('academic.student_krs.schedule_range', [
                'day' => $dayLabel,
                'start' => $start ?: '-',
                'end' => $end ?: '-',
            ]);

            $lines[] = $roomCode !== '' ? sprintf('%s @ %s', $timeRange, $roomCode) : $timeRange;
        }

        return $lines;
    }

    /**
     * Resolve effective integer credits for an enrollment record.
     */
    public function resolveEnrollmentCredits(LectureClassEnrollment $enrollment): int
    {
        $course = $enrollment->lectureClass?->course;

        if (! $course instanceof Course) {
            return 0;
        }

        $credits = (float) ($course->credits ?? 0);

        return (int) round($credits > 0 ? $credits : (float) ($course->total_credits ?? 0));
    }

    /**
     * Query enrollments belonging to the given student (matching student_id or exact student_nim).
     *
     * @return \Illuminate\Database\Eloquent\Builder<LectureClassEnrollment>
     */
    public function queryStudentEnrollments(Student $student): \Illuminate\Database\Eloquent\Builder
    {
        $studentId = (int) $student->getKey();
        $nim = trim((string) $student->nim);

        return LectureClassEnrollment::query()
            ->where(static function ($query) use ($studentId, $nim): void {
                $query->where('student_id', $studentId);
                if ($nim !== '') {
                    $query->orWhere('student_nim', $nim);
                }
            });
    }

    /**
     * Resolve the KRS period open/closed status banner line using AcademicUnitSetting
     * and AcademicPeriod KRS date boundaries.
     */
    public function resolveKrsPeriodBannerLine(Student $student, ?AcademicPeriod $period, string $programName): string
    {
        if (! $period instanceof AcademicPeriod) {
            return __('academic.student_krs.banners.period_not_open', ['program' => $programName]);
        }

        $today = Carbon::today();

        // Check study program level AcademicUnitSetting first
        if (Schema::hasTable('academic_unit_settings') && $student->study_program_id !== null) {
            /** @var AcademicUnitSetting|null $unitSetting */
            $unitSetting = AcademicUnitSetting::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                ->where('unit_id', (int) $student->study_program_id)
                ->first();

            if ($unitSetting instanceof AcademicUnitSetting) {
                if ((bool) $unitSetting->is_krs_open) {
                    if ($unitSetting->krs_start_date !== null && $today->lt($unitSetting->krs_start_date)) {
                        return __('academic.student_krs.banners.period_not_open', ['program' => $programName]);
                    }
                    if ($unitSetting->krs_end_date !== null && $today->gt($unitSetting->krs_end_date)) {
                        return __('academic.student_krs.banners.period_closed', ['program' => $programName]);
                    }

                    return __('academic.student_krs.banners.period_open', ['program' => $programName]);
                }

                return __('academic.student_krs.banners.period_not_open', ['program' => $programName]);
            }
        }

        // Fallback to AcademicPeriod study_plan_start_at / study_plan_end_at timestamps
        if ($period->study_plan_start_at !== null && $period->study_plan_end_at !== null) {
            if (now()->lt($period->study_plan_start_at)) {
                return __('academic.student_krs.banners.period_not_open', ['program' => $programName]);
            }
            if (now()->gt($period->study_plan_end_at)) {
                return __('academic.student_krs.banners.period_closed', ['program' => $programName]);
            }

            return __('academic.student_krs.banners.period_open', ['program' => $programName]);
        }

        return __('academic.student_krs.banners.period_not_open', ['program' => $programName]);
    }

    /**
     * Precompute inline SVG polyline/area coordinates for Perkuliahan Mahasiswa printable chart.
     *
     * @param  array<string, mixed>  $lectureProgress
     * @return array<string, mixed>
     */
    public function buildLectureProgressSvgGeometry(array $lectureProgress): array
    {
        $width = 640;
        $height = 175;
        $padL = 38;
        $padR = 16;
        $padT = 14;
        $padB = 26;
        $plotW = $width - $padL - $padR;
        $plotH = $height - $padT - $padB;
        $maxX = self::MAX_CHART_SEMESTER;
        $maxY = 30.0;

        $xFor = static fn (int $s): float => round($padL + ($s / $maxX) * $plotW, 1);
        $yFor = static fn (float $v): float => round($padT + $plotH - (min($maxY, max(0.0, $v)) / $maxY) * $plotH, 1);

        $points = [];
        $dots = [];
        $values = $lectureProgress['sks_taken'] ?? [];

        foreach ($values as $idx => $val) {
            if ($val === null) {
                continue;
            }
            $x = $xFor((int) $idx);
            $y = $yFor((float) $val);
            $points[] = "{$x},{$y}";
            $dots[] = ['x' => $x, 'y' => $y, 'val' => (int) $val, 'sem' => (int) $idx];
        }

        $areaPath = '';
        if ($dots !== []) {
            $firstX = $dots[0]['x'];
            $lastX = $dots[count($dots) - 1]['x'];
            $baseY = round($padT + $plotH, 1);
            $areaPath = sprintf('M %s,%s L %s L %s,%s Z', $firstX, $baseY, implode(' L ', $points), $lastX, $baseY);
        }

        $xTicks = [];
        for ($s = 0; $s <= $maxX; $s++) {
            $xTicks[] = ['x' => $xFor($s), 'label' => (string) $s];
        }

        $yTicks = [];
        foreach ([0, 10, 20, 30] as $tick) {
            $yTicks[] = ['y' => $yFor((float) $tick), 'label' => (string) $tick];
        }

        return [
            'width' => $width,
            'height' => $height,
            'pad_l' => $padL,
            'pad_t' => $padT,
            'plot_w' => $plotW,
            'plot_h' => $plotH,
            'base_y' => round($padT + $plotH, 1),
            'warning_x' => $xFor(self::WARNING_SEMESTER_START),
            'warning_w' => round($xFor(self::DO_SEMESTER_START) - $xFor(self::WARNING_SEMESTER_START), 1),
            'do_x' => $xFor(self::DO_SEMESTER_START),
            'do_w' => round($xFor(self::MAX_CHART_SEMESTER) - $xFor(self::DO_SEMESTER_START), 1),
            'polyline' => implode(' ', $points),
            'area_path' => $areaPath,
            'dots' => $dots,
            'x_ticks' => $xTicks,
            'y_ticks' => $yTicks,
        ];
    }

    /**
     * Precompute inline SVG polyline coordinates for Indeks Prestasi printable chart.
     *
     * @param  array<string, mixed>  $gpaProgress
     * @return array<string, mixed>
     */
    public function buildGpaProgressSvgGeometry(array $gpaProgress): array
    {
        $width = 310;
        $height = 155;
        $padL = 32;
        $padR = 14;
        $padT = 14;
        $padB = 24;
        $plotW = $width - $padL - $padR;
        $plotH = $height - $padT - $padB;

        $labels = $gpaProgress['labels'] ?? ['1'];
        $count = max(1, count($labels));
        $xFor = static fn (int $idx): float => $count === 1
            ? round($padL + ($plotW / 2), 1)
            : round($padL + ($idx / ($count - 1)) * $plotW, 1);
        $yFor = static fn (float $v): float => round($padT + $plotH - (min(4.0, max(0.0, $v)) / 4.0) * $plotH, 1);

        $buildSeries = static function (array $vals) use ($xFor, $yFor): array {
            $pts = [];
            $dots = [];
            foreach (array_values($vals) as $idx => $v) {
                $x = $xFor($idx);
                $y = $yFor((float) $v);
                $pts[] = "{$x},{$y}";
                $dots[] = ['x' => $x, 'y' => $y, 'val' => number_format((float) $v, 2)];
            }

            return ['polyline' => implode(' ', $pts), 'dots' => $dots];
        };

        $xTicks = [];
        foreach (array_values($labels) as $idx => $label) {
            $xTicks[] = ['x' => $xFor($idx), 'label' => (string) $label];
        }

        $yTicks = [];
        foreach ([0, 1, 2, 3, 4] as $tick) {
            $yTicks[] = ['y' => $yFor((float) $tick), 'label' => number_format((float) $tick, 1)];
        }

        return [
            'width' => $width,
            'height' => $height,
            'pad_l' => $padL,
            'pad_t' => $padT,
            'plot_w' => $plotW,
            'plot_h' => $plotH,
            'base_y' => round($padT + $plotH, 1),
            'min_gpa_y' => $yFor((float) ($gpaProgress['min_gpa'] ?? 2.00)),
            'min_gpa_label' => number_format((float) ($gpaProgress['min_gpa'] ?? 2.00), 2, ',', '.'),
            'ips' => $buildSeries($gpaProgress['ips'] ?? []),
            'ipk' => $buildSeries($gpaProgress['ipk'] ?? []),
            'x_ticks' => $xTicks,
            'y_ticks' => $yTicks,
        ];
    }

    /**
     * Precompute inline SVG polyline coordinates for SKS Lulus printable chart.
     *
     * @param  array<string, mixed>  $passedCredits
     * @return array<string, mixed>
     */
    public function buildPassedCreditsSvgGeometry(array $passedCredits): array
    {
        $width = 310;
        $height = 155;
        $padL = 36;
        $padR = 14;
        $padT = 14;
        $padB = 24;
        $plotW = $width - $padL - $padR;
        $plotH = $height - $padT - $padB;

        $threshold = max(1, (int) ($passedCredits['graduation_threshold'] ?? self::DEFAULT_GRADUATION_CREDITS));
        $vals = array_values($passedCredits['cumulative_passed_sks'] ?? [0]);
        $maxVal = max($threshold + 15, (int) max($vals ?: [0]));
        $labels = array_values($passedCredits['labels'] ?? ['1']);
        $count = max(1, count($labels));

        $xFor = static fn (int $idx): float => $count === 1
            ? round($padL + ($plotW / 2), 1)
            : round($padL + ($idx / ($count - 1)) * $plotW, 1);
        $yFor = static fn (float $v): float => round($padT + $plotH - (min((float) $maxVal, max(0.0, $v)) / (float) $maxVal) * $plotH, 1);

        $pts = [];
        $dots = [];
        foreach ($vals as $idx => $val) {
            $x = $xFor($idx);
            $y = $yFor((float) $val);
            $pts[] = "{$x},{$y}";
            $dots[] = ['x' => $x, 'y' => $y, 'val' => (int) $val];
        }

        $xTicks = [];
        foreach ($labels as $idx => $label) {
            $xTicks[] = ['x' => $xFor($idx), 'label' => (string) $label];
        }

        $yTicks = [];
        $step = (int) ceil($maxVal / 4);
        for ($i = 0; $i <= 4; $i++) {
            $v = min($maxVal, $i * $step);
            $yTicks[] = ['y' => $yFor((float) $v), 'label' => (string) $v];
        }

        return [
            'width' => $width,
            'height' => $height,
            'pad_l' => $padL,
            'pad_t' => $padT,
            'plot_w' => $plotW,
            'plot_h' => $plotH,
            'base_y' => round($padT + $plotH, 1),
            'threshold_y' => $yFor((float) $threshold),
            'threshold' => $threshold,
            'polyline' => implode(' ', $pts),
            'dots' => $dots,
            'x_ticks' => $xTicks,
            'y_ticks' => $yTicks,
        ];
    }

    /**
     * Prepare percentage bar rows for printable grade distribution section.
     *
     * @param  array<string, mixed>  $gradeComparison
     * @return list<array{letter: string, sks: int, pct: float}>
     */
    public function buildGradeDistributionBars(array $gradeComparison): array
    {
        $allLetters = $gradeComparison['all_letters'] ?? ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0];
        $total = max(1, (int) ($gradeComparison['total_graded_sks'] ?? 0));
        $hasGrades = (bool) ($gradeComparison['has_grades'] ?? false);

        $rows = [];
        foreach ($allLetters as $letter => $sks) {
            $rows[] = [
                'letter' => (string) $letter,
                'sks' => (int) $sks,
                'pct' => $hasGrades ? round(((int) $sks / $total) * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }
}
