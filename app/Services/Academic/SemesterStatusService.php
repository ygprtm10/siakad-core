<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Academic\CurriculumLevelCreditLimit;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Business service powering SIM Akademik Perkuliahan > Administrasi > Status Semester
 * (AKM / Aktivitas Kuliah Mahasiswa): KPI trends, hierarchical 16-metric matrix aggregation,
 * clickable student drilldown, transactional AKM generation, and GPA/credit limit/SKS recalculations.
 */
class SemesterStatusService
{
    public const METRIC_KEYS = [
        'belum_ada',
        'aktif',
        'non_aktif',
        'cuti',
        'double_degree',
        'kampus_berdampak',
        'belum_diajukan',
        'belum_disetujui',
        'sedang_skripsi',
        'drop_out',
        'keluar',
        'lulus',
        'akm_tidak_sesuai_aktif',
        'akm_tidak_sesuai_lainnya',
        'melebihi_ada_akm',
        'melebihi_tidak_ada_akm',
    ];

    public const EXIT_STATUSES = [
        StudentSemesterStatus::STATUS_GRADUATED,
        StudentSemesterStatus::STATUS_DROPOUT,
        StudentSemesterStatus::STATUS_WITHDRAWN,
    ];

    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly LectureClassService $lectureClassService,
        public readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Canonical AKM semester status options.
     *
     * @return array<string, string>
     */
    public static function semesterStatusOptions(): array
    {
        return [
            StudentSemesterStatus::STATUS_ACTIVE => __('academic.administrasi.semester_status.statuses.active'),
            StudentSemesterStatus::STATUS_INACTIVE => __('academic.administrasi.semester_status.statuses.inactive'),
            StudentSemesterStatus::STATUS_LEAVE => __('academic.administrasi.semester_status.statuses.leave'),
            StudentSemesterStatus::STATUS_DOUBLE_DEGREE => __('academic.administrasi.semester_status.statuses.double_degree'),
            StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => __('academic.administrasi.semester_status.statuses.impactful_campus'),
            StudentSemesterStatus::STATUS_DROPOUT => __('academic.administrasi.semester_status.statuses.dropout'),
            StudentSemesterStatus::STATUS_WITHDRAWN => __('academic.administrasi.semester_status.statuses.withdrawn'),
            StudentSemesterStatus::STATUS_GRADUATED => __('academic.administrasi.semester_status.statuses.graduated'),
        ];
    }

    /**
     * Canonical KRS workflow status options.
     *
     * @return array<string, string>
     */
    public static function krsStatusOptions(): array
    {
        return [
            StudentSemesterStatus::KRS_NOT_SUBMITTED => __('academic.administrasi.semester_status.krs_statuses.not_submitted'),
            StudentSemesterStatus::KRS_PENDING => __('academic.administrasi.semester_status.krs_statuses.pending'),
            StudentSemesterStatus::KRS_APPROVED => __('academic.administrasi.semester_status.krs_statuses.approved'),
        ];
    }

    /**
     * Academic period dropdown options ordered latest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->lectureClassService->getAcademicPeriodOptions();
    }

    /**
     * Resolve default active academic period ID (prefers 20261 / 2026 Ganjil, else active/latest).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        $preferred = AcademicPeriod::query()
            ->where('code', '20261')
            ->orWhere('name', '2026 Ganjil')
            ->value('id');

        if ($preferred !== null) {
            return (int) $preferred;
        }

        return $this->lectureClassService->resolveDefaultAcademicPeriodId();
    }

    /**
     * Distinct entry year options derived from academic_students (descending).
     *
     * @return array<string, string>
     */
    public function getEntryYearOptions(): array
    {
        $years = Student::query()
            ->withoutUnitScope()
            ->select(['cohort_year', 'entry_period_code'])
            ->get()
            ->map(static function (Student $student): ?string {
                if ($student->cohort_year !== null && (int) $student->cohort_year > 0) {
                    return (string) $student->cohort_year;
                }

                if (filled($student->entry_period_code) && preg_match('/^(\d{4})/', (string) $student->entry_period_code, $m) === 1) {
                    return $m[1];
                }

                return null;
            })
            ->filter(static fn (?string $year): bool => filled($year))
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($years as $year) {
            $options[(string) $year] = (string) $year;
        }

        return $options;
    }

    /**
     * Hierarchical Unit / Program Studi filter options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->lectureClassService->getProdiFilterOptions();
    }

    /**
     * Resolve default root University unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->lectureClassService->resolveDefaultProdiFilterKey();
    }

    /**
     * Resolve target leaf study program IDs from a hierarchical unit key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIds(string $unitKey): array
    {
        [$type, $id] = $this->studyProgramSettingService->parseUnitKey($unitKey);

        if ($type === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $id !== null) {
            return [$id];
        }

        if ($type === AcademicUnitSetting::UNIT_TYPE_FACULTY && $id !== null) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $id)
                ->orderBy('code')
                ->pluck('id')
                ->map(static fn (mixed $v): int => (int) $v)
                ->all();
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('code')
            ->pluck('id')
            ->map(static fn (mixed $v): int => (int) $v)
            ->all();
    }

    /**
     * Resolve the human-readable label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        if (blank($unitKey)) {
            return '-';
        }

        $meta = $this->studyProgramSettingService->buildUnitMetadataMap();

        if (isset($meta[(string) $unitKey]['label'])) {
            return (string) $meta[(string) $unitKey]['label'];
        }

        $options = $this->getUnitFilterOptions();

        return trim((string) ($options[(string) $unitKey] ?? '-'));
    }

    /**
     * Resolve the chronologically previous AcademicPeriod before the given period.
     */
    public function resolvePreviousAcademicPeriod(AcademicPeriod $period): ?AcademicPeriod
    {
        return AcademicPeriod::query()
            ->where('code', '<', (string) $period->code)
            ->orderByDesc('code')
            ->first();
    }

    /**
     * Build complete logic-free dashboard payload: 4 KPI trend cards + expandable
     * hierarchical University -> Faculty -> Study Program matrix (16 numeric metric columns).
     *
     * @return array<string, mixed>
     */
    public function buildDashboardData(int $academicPeriodId, ?string $entryYear, string $unitKey): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return [
                'period_name' => '-',
                'previous_period_name' => null,
                'kpi_cards' => [],
                'matrix_rows' => [],
            ];
        }

        $previousPeriod = $this->resolvePreviousAcademicPeriod($period);
        $targetProgramIds = $this->resolveLeafStudyProgramIds($unitKey);
        $maxStudyByDegree = $this->resolveMaxStudySemestersByDegree();

        $students = $this->queryEligibleStudents($period, $entryYear, $targetProgramIds);
        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $currentStatuses = $studentIds !== []
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $previousStatuses = ($previousPeriod instanceof AcademicPeriod && $studentIds !== [])
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $previousPeriod->getKey())
                ->whereIn('student_id', $studentIds)
                ->get()
            : collect();

        // Compute per-study-program metric buckets
        $metricsByProgram = [];
        foreach ($targetProgramIds as $pid) {
            $metricsByProgram[$pid] = $this->emptyMetricRow();
        }

        $kpiCurrent = [
            'active' => 0,
            'inactive' => 0,
            'thesis' => 0,
            'graduated' => 0,
        ];

        foreach ($students as $student) {
            /** @var StudentSemesterStatus|null $akm */
            $akm = $currentStatuses->get($student->getKey());
            $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
            $maxSemesters = $maxStudyByDegree[$degreeCode] ?? 14;
            $flags = $this->classifyStudentForPeriod($student, $akm, $period, $maxSemesters);

            $programId = (int) $student->study_program_id;
            if (! isset($metricsByProgram[$programId])) {
                $metricsByProgram[$programId] = $this->emptyMetricRow();
            }

            foreach ($flags as $metricKey => $matched) {
                if ($matched && array_key_exists($metricKey, $metricsByProgram[$programId])) {
                    $metricsByProgram[$programId][$metricKey]++;
                }
            }

            if ($akm instanceof StudentSemesterStatus) {
                if ($akm->status === StudentSemesterStatus::STATUS_ACTIVE) {
                    $kpiCurrent['active']++;
                } elseif ($akm->status === StudentSemesterStatus::STATUS_INACTIVE) {
                    $kpiCurrent['inactive']++;
                } elseif ($akm->status === StudentSemesterStatus::STATUS_GRADUATED) {
                    $kpiCurrent['graduated']++;
                }

                if ($akm->is_taking_thesis) {
                    $kpiCurrent['thesis']++;
                }
            }
        }

        $kpiPrevious = [
            'active' => 0,
            'inactive' => 0,
            'thesis' => 0,
            'graduated' => 0,
        ];

        foreach ($previousStatuses as $prevAkm) {
            if (! $prevAkm instanceof StudentSemesterStatus) {
                continue;
            }
            if ($prevAkm->status === StudentSemesterStatus::STATUS_ACTIVE) {
                $kpiPrevious['active']++;
            } elseif ($prevAkm->status === StudentSemesterStatus::STATUS_INACTIVE) {
                $kpiPrevious['inactive']++;
            } elseif ($prevAkm->status === StudentSemesterStatus::STATUS_GRADUATED) {
                $kpiPrevious['graduated']++;
            }
            if ($prevAkm->is_taking_thesis) {
                $kpiPrevious['thesis']++;
            }
        }

        $kpiCards = [
            $this->buildKpiCard('active', $kpiCurrent['active'], $kpiPrevious['active'], true, 'success', $previousPeriod?->name),
            $this->buildKpiCard('inactive', $kpiCurrent['inactive'], $kpiPrevious['inactive'], false, 'danger', $previousPeriod?->name),
            $this->buildKpiCard('thesis', $kpiCurrent['thesis'], $kpiPrevious['thesis'], true, 'warning', $previousPeriod?->name),
            $this->buildKpiCard('graduated', $kpiCurrent['graduated'], $kpiPrevious['graduated'], true, 'info', $previousPeriod?->name),
        ];

        $matrixRows = $this->buildHierarchicalMatrixRows($unitKey, $targetProgramIds, $metricsByProgram);

        return [
            'period_id' => (int) $period->getKey(),
            'period_name' => (string) $period->name,
            'previous_period_name' => $previousPeriod?->name,
            'kpi_cards' => $kpiCards,
            'matrix_rows' => $matrixRows,
        ];
    }

    /**
     * Build view-ready student drilldown rows for a clicked numeric cell in the matrix.
     *
     * @return list<array<string, mixed>>
     */
    public function getDrilldownStudents(int $academicPeriodId, ?string $entryYear, string $unitKey, string $metricKey): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return [];
        }

        $targetProgramIds = $this->resolveLeafStudyProgramIds($unitKey);
        $maxStudyByDegree = $this->resolveMaxStudySemestersByDegree();
        $students = $this->queryEligibleStudents($period, $entryYear, $targetProgramIds);
        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        $currentStatuses = $studentIds !== []
            ? StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id')
            : collect();

        $statusLabels = self::semesterStatusOptions();
        $krsLabels = self::krsStatusOptions();
        $rows = [];
        $index = 1;

        foreach ($students as $student) {
            /** @var StudentSemesterStatus|null $akm */
            $akm = $currentStatuses->get($student->getKey());
            $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
            $maxSemesters = $maxStudyByDegree[$degreeCode] ?? 14;
            $flags = $this->classifyStudentForPeriod($student, $akm, $period, $maxSemesters);

            if (! ($flags[$metricKey] ?? false)) {
                continue;
            }

            $rows[] = [
                'no' => $index++,
                'nim' => (string) $student->nim,
                'name' => (string) $student->full_name,
                'study_program_label' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'entry_year' => (string) ($student->cohort_year ?: substr((string) $student->entry_period_code, 0, 4) ?: '-'),
                'status_label' => $akm instanceof StudentSemesterStatus
                    ? ($statusLabels[(string) $akm->status] ?? (string) $akm->status)
                    : __('academic.administrasi.semester_status.matrix.columns.belum_ada'),
                'krs_status_label' => $akm instanceof StudentSemesterStatus
                    ? ($krsLabels[(string) $akm->krs_status] ?? (string) $akm->krs_status)
                    : '-',
                'semester_credits' => $akm instanceof StudentSemesterStatus ? (int) $akm->semester_credits : 0,
                'ips_formatted' => $akm instanceof StudentSemesterStatus
                    ? number_format((float) $akm->ips, 2, ',', '.')
                    : '0,00',
                'ipk_formatted' => $akm instanceof StudentSemesterStatus
                    ? number_format((float) $akm->ipk, 2, ',', '.')
                    : '0,00',
                'max_credit_limit' => $akm instanceof StudentSemesterStatus ? (int) $akm->max_credit_limit : 24,
            ];
        }

        return $rows;
    }

    /**
     * Transactionally generate missing StudentSemesterStatus (AKM) rows for eligible students
     * in the selected academic period, entry year, and unit scope.
     *
     * @return array{created: int, skipped_existing: int}
     */
    public function generateSemesterStatuses(int $academicPeriodId, ?string $entryYear, string $unitKey): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return ['created' => 0, 'skipped_existing' => 0];
        }

        $targetProgramIds = $this->resolveLeafStudyProgramIds($unitKey);

        return DB::transaction(function () use ($period, $entryYear, $targetProgramIds): array {
            $students = $this->queryEligibleStudents($period, $entryYear, $targetProgramIds);

            if ($students->isEmpty()) {
                return ['created' => 0, 'skipped_existing' => 0];
            }

            $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            $existingStudentIds = StudentSemesterStatus::query()
                ->where('ref_academic_period_id', $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->lockForUpdate()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip();

            $enrollmentsByStudent = $this->loadPeriodEnrollmentsMap($period->getKey(), $students);
            $maxStudyByDegree = $this->resolveMaxStudySemestersByDegree();
            $educationLevelIdsByDegree = $this->resolveEducationLevelIdsByDegree();
            $previousPeriod = $this->resolvePreviousAcademicPeriod($period);

            $previousAkmByStudent = $previousPeriod instanceof AcademicPeriod
                ? StudentSemesterStatus::query()
                    ->where('ref_academic_period_id', $previousPeriod->getKey())
                    ->whereIn('student_id', $studentIds)
                    ->get()
                    ->keyBy('student_id')
                : collect();

            $created = 0;
            $skippedExisting = 0;

            foreach ($students as $student) {
                $sid = (int) $student->getKey();

                if ($existingStudentIds->has($sid)) {
                    $skippedExisting++;

                    continue;
                }

                // Respect inactive study program boundary: inactive programs only generate for students
                // who already have prior AKM activity or active enrollments.
                $programIsActive = (bool) ($student->studyProgram?->is_active ?? true);
                /** @var Collection<int, LectureClassEnrollment> $periodEnrollments */
                $periodEnrollments = $enrollmentsByStudent->get($sid, collect());
                /** @var StudentSemesterStatus|null $prevAkm */
                $prevAkm = $previousAkmByStudent->get($sid);

                if (! $programIsActive && $periodEnrollments->isEmpty() && ! $prevAkm instanceof StudentSemesterStatus) {
                    continue;
                }

                $semesterNumber = $this->computeSemesterNumber($student, $period);
                $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
                $maxSemesters = $maxStudyByDegree[$degreeCode] ?? 14;
                $educationLevelId = $educationLevelIdsByDegree[$degreeCode] ?? null;

                $approvedEnrollments = $periodEnrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED,
                );
                $pendingEnrollments = $periodEnrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_PENDING,
                );

                $krsStatus = $approvedEnrollments->isNotEmpty()
                    ? StudentSemesterStatus::KRS_APPROVED
                    : ($pendingEnrollments->isNotEmpty() ? StudentSemesterStatus::KRS_PENDING : StudentSemesterStatus::KRS_NOT_SUBMITTED);

                $status = $approvedEnrollments->isNotEmpty()
                    ? StudentSemesterStatus::STATUS_ACTIVE
                    : StudentSemesterStatus::STATUS_INACTIVE;

                $semesterCredits = $this->sumEnrollmentCredits($approvedEnrollments);
                $isTakingThesis = $this->enrollmentsContainThesis($periodEnrollments);

                $prevIps = $prevAkm instanceof StudentSemesterStatus ? (float) $prevAkm->ips : null;
                $maxCreditLimit = $this->resolveCreditLimitValue(
                    (string) ($student->curriculum_year ?: '2026'),
                    $educationLevelId,
                    $prevIps,
                    $semesterNumber,
                );

                $priorTotalCredits = $prevAkm instanceof StudentSemesterStatus
                    ? (int) $prevAkm->total_credits
                    : (int) ($student->total_credits ?? 0);
                $priorIpk = $prevAkm instanceof StudentSemesterStatus
                    ? (float) $prevAkm->ipk
                    : (float) ($student->gpa ?? 0.00);

                StudentSemesterStatus::query()->create([
                    'student_id' => $sid,
                    'ref_academic_period_id' => $period->getKey(),
                    'semester_number' => $semesterNumber,
                    'status' => $status,
                    'status_code' => StudentSemesterStatus::statusSlugToCode($status),
                    'krs_status' => $krsStatus,
                    'is_taking_thesis' => $isTakingThesis,
                    'semester_credits' => $semesterCredits,
                    'total_credits' => $priorTotalCredits + $semesterCredits,
                    'attempted_credits' => $semesterCredits,
                    'ips' => 0.00,
                    'ipk' => round($priorIpk, 2),
                    'total_ipk' => round($priorIpk, 2),
                    'passed_ipk' => round($priorIpk, 2),
                    'max_credit_limit' => $maxCreditLimit,
                    'is_akm_mismatched' => false,
                    'is_exceeding_study_limit' => $semesterNumber > $maxSemesters,
                ]);

                $created++;
            }

            return [
                'created' => $created,
                'skipped_existing' => $skippedExisting,
            ];
        });
    }

    /**
     * Transactionally recalculate period IPS, cumulative IPK, thesis flag, active status,
     * and AKM mismatch flags for all AKM rows in scope.
     *
     * @return array{updated: int}
     */
    public function recalculateGradesAndGpa(int $academicPeriodId, ?string $entryYear, string $unitKey): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return ['updated' => 0];
        }

        $targetProgramIds = $this->resolveLeafStudyProgramIds($unitKey);

        return DB::transaction(function () use ($period, $entryYear, $targetProgramIds): array {
            $statuses = $this->queryScopedStatuses($period, $entryYear, $targetProgramIds);

            if ($statuses->isEmpty()) {
                return ['updated' => 0];
            }

            $students = $statuses->pluck('student')->filter()->values();
            $periodEnrollmentsMap = $this->loadPeriodEnrollmentsMap($period->getKey(), $students);
            $cumulativeEnrollmentsMap = $this->loadCumulativeEnrollmentsMap((string) $period->code, $students);
            $maxStudyByDegree = $this->resolveMaxStudySemestersByDegree();

            $updated = 0;

            foreach ($statuses as $akm) {
                $student = $akm->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $sid = (int) $student->getKey();
                /** @var Collection<int, LectureClassEnrollment> $periodEnrollments */
                $periodEnrollments = $periodEnrollmentsMap->get($sid, collect());
                /** @var Collection<int, LectureClassEnrollment> $cumulativeEnrollments */
                $cumulativeEnrollments = $cumulativeEnrollmentsMap->get($sid, collect());

                $approvedPeriod = $periodEnrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED,
                );
                $pendingPeriod = $periodEnrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_PENDING,
                );

                $computedIps = $this->computeWeightedGpa($periodEnrollments);
                $computedIpk = $this->computeWeightedGpa($cumulativeEnrollments);

                $newIps = $computedIps !== null ? $computedIps : (float) $akm->ips;
                $newIpk = $computedIpk !== null ? $computedIpk : ($computedIps !== null ? $computedIps : (float) $akm->ipk);

                $krsStatus = $approvedPeriod->isNotEmpty()
                    ? StudentSemesterStatus::KRS_APPROVED
                    : ($pendingPeriod->isNotEmpty() ? StudentSemesterStatus::KRS_PENDING : (string) $akm->krs_status);

                $status = (string) $akm->status;
                $protectedStatuses = [
                    StudentSemesterStatus::STATUS_LEAVE,
                    StudentSemesterStatus::STATUS_DOUBLE_DEGREE,
                    StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS,
                    StudentSemesterStatus::STATUS_DROPOUT,
                    StudentSemesterStatus::STATUS_WITHDRAWN,
                    StudentSemesterStatus::STATUS_GRADUATED,
                ];

                if ($approvedPeriod->isNotEmpty() && ! in_array($status, $protectedStatuses, true)) {
                    $status = StudentSemesterStatus::STATUS_ACTIVE;
                }

                $isTakingThesis = $periodEnrollments->isNotEmpty()
                    ? $this->enrollmentsContainThesis($periodEnrollments)
                    : (bool) $akm->is_taking_thesis;

                $isMismatched = ($status === StudentSemesterStatus::STATUS_ACTIVE
                    && $krsStatus === StudentSemesterStatus::KRS_NOT_SUBMITTED
                    && (int) $akm->semester_credits === 0)
                    || ($status === StudentSemesterStatus::STATUS_INACTIVE
                        && $krsStatus === StudentSemesterStatus::KRS_APPROVED
                        && (int) $akm->semester_credits > 0);

                $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
                $maxSemesters = $maxStudyByDegree[$degreeCode] ?? 14;

                $akm->update([
                    'status' => $status,
                    'status_code' => StudentSemesterStatus::statusSlugToCode($status),
                    'krs_status' => $krsStatus,
                    'is_taking_thesis' => $isTakingThesis,
                    'ips' => round($newIps, 2),
                    'ipk' => round($newIpk, 2),
                    'total_ipk' => round($newIpk, 2),
                    'passed_ipk' => round($newIpk, 2),
                    'is_akm_mismatched' => $isMismatched,
                    'is_exceeding_study_limit' => (int) $akm->semester_number > $maxSemesters,
                ]);

                $student->update(['gpa' => round($newIpk, 2)]);
                $updated++;
            }

            return ['updated' => $updated];
        });
    }

    /**
     * Transactionally recalculate max_credit_limit (Batas SKS) from curriculum_level_credit_limits
     * based on each student's previous-period IPS, curriculum_year, and education level.
     *
     * @return array{updated: int}
     */
    public function recalculateCreditLimits(int $academicPeriodId, ?string $entryYear, string $unitKey): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return ['updated' => 0];
        }

        $targetProgramIds = $this->resolveLeafStudyProgramIds($unitKey);

        return DB::transaction(function () use ($period, $entryYear, $targetProgramIds): array {
            $statuses = $this->queryScopedStatuses($period, $entryYear, $targetProgramIds);

            if ($statuses->isEmpty()) {
                return ['updated' => 0];
            }

            $studentIds = $statuses->pluck('student_id')->map(static fn (mixed $id): int => (int) $id)->all();
            $previousPeriod = $this->resolvePreviousAcademicPeriod($period);

            $previousAkmByStudent = $previousPeriod instanceof AcademicPeriod
                ? StudentSemesterStatus::query()
                    ->where('ref_academic_period_id', $previousPeriod->getKey())
                    ->whereIn('student_id', $studentIds)
                    ->get()
                    ->keyBy('student_id')
                : collect();

            $educationLevelIdsByDegree = $this->resolveEducationLevelIdsByDegree();
            $updated = 0;

            foreach ($statuses as $akm) {
                $student = $akm->student;
                if (! $student instanceof Student) {
                    continue;
                }

                /** @var StudentSemesterStatus|null $prevAkm */
                $prevAkm = $previousAkmByStudent->get($student->getKey());
                $prevIps = $prevAkm instanceof StudentSemesterStatus ? (float) $prevAkm->ips : null;

                $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
                $educationLevelId = $educationLevelIdsByDegree[$degreeCode] ?? null;

                $maxCredits = $this->resolveCreditLimitValue(
                    (string) ($student->curriculum_year ?: '2026'),
                    $educationLevelId,
                    $prevIps,
                    (int) $akm->semester_number,
                );

                $akm->update(['max_credit_limit' => $maxCredits]);
                $updated++;
            }

            return ['updated' => $updated];
        });
    }

    /**
     * Transactionally recalculate semester_credits and cumulative total_credits from approved
     * lecture_class_enrollments and synchronize academic_students.semester_credits & total_credits.
     *
     * @return array{updated: int}
     */
    public function recalculateSemesterCredits(int $academicPeriodId, ?string $entryYear, string $unitKey): array
    {
        $period = AcademicPeriod::query()->find($academicPeriodId);

        if (! $period instanceof AcademicPeriod) {
            return ['updated' => 0];
        }

        $targetProgramIds = $this->resolveLeafStudyProgramIds($unitKey);

        return DB::transaction(function () use ($period, $entryYear, $targetProgramIds): array {
            $statuses = $this->queryScopedStatuses($period, $entryYear, $targetProgramIds);

            if ($statuses->isEmpty()) {
                return ['updated' => 0];
            }

            $students = $statuses->pluck('student')->filter()->values();
            $periodEnrollmentsMap = $this->loadPeriodEnrollmentsMap($period->getKey(), $students);
            $cumulativeEnrollmentsMap = $this->loadCumulativeEnrollmentsMap((string) $period->code, $students);

            $updated = 0;

            foreach ($statuses as $akm) {
                $student = $akm->student;
                if (! $student instanceof Student) {
                    continue;
                }

                $sid = (int) $student->getKey();
                /** @var Collection<int, LectureClassEnrollment> $periodEnrollments */
                $periodEnrollments = $periodEnrollmentsMap->get($sid, collect());
                /** @var Collection<int, LectureClassEnrollment> $cumulativeEnrollments */
                $cumulativeEnrollments = $cumulativeEnrollmentsMap->get($sid, collect());

                $approvedPeriod = $periodEnrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED,
                );
                $approvedCumulative = $cumulativeEnrollments->filter(
                    static fn (LectureClassEnrollment $e): bool => (string) $e->krs_status === LectureClassEnrollment::KRS_STATUS_APPROVED,
                );

                $semesterCredits = $this->sumEnrollmentCredits($approvedPeriod);
                $cumulativeFromEnrollments = $this->sumEnrollmentCredits($approvedCumulative);

                $priorCredits = (int) StudentSemesterStatus::query()
                    ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'student_semester_statuses.ref_academic_period_id')
                    ->where('student_semester_statuses.student_id', $sid)
                    ->where('ref_academic_periods.code', '<', (string) $period->code)
                    ->sum('student_semester_statuses.semester_credits');

                $totalCredits = max($cumulativeFromEnrollments, $priorCredits + $semesterCredits);

                $akm->update([
                    'semester_credits' => $semesterCredits,
                    'attempted_credits' => $semesterCredits,
                    'total_credits' => $totalCredits,
                    'passed_credits' => $totalCredits,
                ]);

                $student->update([
                    'semester_credits' => $semesterCredits,
                    'total_credits' => $totalCredits,
                ]);

                $updated++;
            }

            return ['updated' => $updated];
        });
    }

    /**
     * Classify a student and optional AKM record into the 16 matrix metric buckets.
     *
     * @return array<string, bool>
     */
    public function classifyStudentForPeriod(
        Student $student,
        ?StudentSemesterStatus $akm,
        AcademicPeriod $period,
        int $maxStudySemesters = 14,
    ): array {
        $flags = array_fill_keys(self::METRIC_KEYS, false);

        if (! $akm instanceof StudentSemesterStatus) {
            $flags['belum_ada'] = true;
            $expectedSemester = $this->computeSemesterNumber($student, $period);
            if ($expectedSemester > $maxStudySemesters) {
                $flags['melebihi_tidak_ada_akm'] = true;
            }

            return $flags;
        }

        $status = (string) $akm->status;
        $krsStatus = (string) $akm->krs_status;

        match ($status) {
            StudentSemesterStatus::STATUS_ACTIVE => $flags['aktif'] = true,
            StudentSemesterStatus::STATUS_INACTIVE => $flags['non_aktif'] = true,
            StudentSemesterStatus::STATUS_LEAVE => $flags['cuti'] = true,
            StudentSemesterStatus::STATUS_DOUBLE_DEGREE => $flags['double_degree'] = true,
            StudentSemesterStatus::STATUS_IMPACTFUL_CAMPUS => $flags['kampus_berdampak'] = true,
            StudentSemesterStatus::STATUS_DROPOUT => $flags['drop_out'] = true,
            StudentSemesterStatus::STATUS_WITHDRAWN => $flags['keluar'] = true,
            StudentSemesterStatus::STATUS_GRADUATED => $flags['lulus'] = true,
            default => $flags['non_aktif'] = true,
        };

        if (! in_array($status, self::EXIT_STATUSES, true)) {
            if ($krsStatus === StudentSemesterStatus::KRS_NOT_SUBMITTED) {
                $flags['belum_diajukan'] = true;
            } elseif ($krsStatus === StudentSemesterStatus::KRS_PENDING) {
                $flags['belum_disetujui'] = true;
            }
        }

        if ($akm->is_taking_thesis) {
            $flags['sedang_skripsi'] = true;
        }

        if ($akm->is_akm_mismatched) {
            if ($status === StudentSemesterStatus::STATUS_ACTIVE) {
                $flags['akm_tidak_sesuai_aktif'] = true;
            } else {
                $flags['akm_tidak_sesuai_lainnya'] = true;
            }
        }

        if ($akm->is_exceeding_study_limit || (int) $akm->semester_number > $maxStudySemesters) {
            $flags['melebihi_ada_akm'] = true;
        }

        return $flags;
    }

    /**
     * Compute a student's semester number in the target academic period.
     */
    public function computeSemesterNumber(Student $student, AcademicPeriod $period): int
    {
        $entryCode = (string) ($student->entry_period_code ?: '');
        $entryYear = $student->cohort_year !== null && (int) $student->cohort_year > 0
            ? (int) $student->cohort_year
            : (preg_match('/^(\d{4})/', $entryCode, $m) === 1 ? (int) $m[1] : (int) substr((string) $period->code, 0, 4));
        $entrySem = preg_match('/^\d{4}([12])/', $entryCode, $sm) === 1 ? (int) $sm[1] : 1;

        $targetYear = (int) substr((string) $period->code, 0, 4);
        $targetSemRaw = (int) substr((string) $period->code, 4, 1);
        $targetSem = in_array($targetSemRaw, [1, 2], true) ? $targetSemRaw : 2;

        $semester = (($targetYear - $entryYear) * 2) + ($targetSem - $entrySem) + 1;

        return max(1, min(30, $semester));
    }

    /**
     * Query eligible students for a target academic period, optional entry year, and target study programs.
     *
     * @param  list<int>  $studyProgramIds
     * @return Collection<int, Student>
     */
    public function queryEligibleStudents(AcademicPeriod $period, ?string $entryYear, array $studyProgramIds): Collection
    {
        if ($studyProgramIds === []) {
            return collect();
        }

        $targetYear = (int) substr((string) $period->code, 0, 4);

        // Exclude students who already exited (graduated/dropout/withdrawn) in a strictly prior period.
        $priorExitedIds = StudentSemesterStatus::query()
            ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'student_semester_statuses.ref_academic_period_id')
            ->where('ref_academic_periods.code', '<', (string) $period->code)
            ->whereIn('student_semester_statuses.status', self::EXIT_STATUSES)
            ->pluck('student_semester_statuses.student_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->all();

        $query = Student::query()
            ->withoutUnitScope()
            ->with(['studyProgram.faculty', 'lectureSystem'])
            ->whereIn('study_program_id', $studyProgramIds)
            ->when($priorExitedIds !== [], static fn (Builder $q): Builder => $q->whereNotIn('id', $priorExitedIds))
            ->when(filled($entryYear), static function (Builder $q) use ($entryYear): void {
                $yearInt = (int) $entryYear;
                $q->where(static function (Builder $sub) use ($entryYear, $yearInt): void {
                    $sub->where('cohort_year', $yearInt)
                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                });
            })
            ->where(static function (Builder $q) use ($targetYear): void {
                $q->whereNull('cohort_year')
                    ->orWhere('cohort_year', '<=', $targetYear);
            })
            ->orderBy('nim');

        return $query->get();
    }

    /**
     * Resolve max credits from curriculum_level_credit_limits for a student's curriculum,
     * education level, and previous IPS.
     */
    public function resolveCreditLimitValue(
        string $curriculumYear,
        ?int $educationLevelId,
        ?float $previousIps,
        int $semesterNumber = 1,
    ): int {
        if ($previousIps === null) {
            return $semesterNumber <= 2 ? 20 : 24;
        }

        if (! Schema::hasTable('curriculum_level_credit_limits')) {
            return $previousIps >= 3.00 ? 24 : ($previousIps >= 2.50 ? 21 : 18);
        }

        $query = CurriculumLevelCreditLimit::query()
            ->where('min_ips', '<=', $previousIps)
            ->where('max_ips', '>=', $previousIps);

        if ($educationLevelId !== null) {
            $scoped = (clone $query)
                ->where('curriculum_year', $curriculumYear)
                ->where('education_level_id', $educationLevelId)
                ->orderByDesc('max_credits')
                ->value('max_credits');

            if ($scoped !== null) {
                return (int) $scoped;
            }

            $levelFallback = (clone $query)
                ->where('education_level_id', $educationLevelId)
                ->orderByDesc('curriculum_year')
                ->orderByDesc('max_credits')
                ->value('max_credits');

            if ($levelFallback !== null) {
                return (int) $levelFallback;
            }
        }

        $anyRule = $query->orderByDesc('curriculum_year')->orderByDesc('max_credits')->value('max_credits');

        if ($anyRule !== null) {
            return (int) $anyRule;
        }

        return $previousIps >= 3.00 ? 24 : ($previousIps >= 2.50 ? 21 : 18);
    }

    /**
     * Build the hierarchical matrix rows (University -> Faculty -> Study Program) filtered by unitKey.
     *
     * @param  list<int>  $targetProgramIds
     * @param  array<int, array<string, int>>  $metricsByProgram
     * @return list<array<string, mixed>>
     */
    public function buildHierarchicalMatrixRows(string $unitKey, array $targetProgramIds, array $metricsByProgram): array
    {
        [$filterType, $filterId] = $this->studyProgramSettingService->parseUnitKey($unitKey);
        $targetSet = array_flip($targetProgramIds);

        $university = UniversityProfile::query()->first()
            ?? $this->universityProfileSyncService->resolveOrCreateProfile();

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($q) => $q->withoutUnitScope()->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        $rows = [];
        $universityKey = StudyProgramSettingService::buildUnitKey(
            AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            (int) $university->getKey(),
        );
        $universityTotals = $this->emptyMetricRow();

        $facultyBlocks = [];

        foreach ($faculties as $faculty) {
            $facultyId = (int) $faculty->getKey();
            $facultyKey = StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, $facultyId);

            if ($filterType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $filterId !== $facultyId) {
                continue;
            }

            $facultyTotals = $this->emptyMetricRow();
            $childProgramRows = [];

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $programId = (int) $program->getKey();
                if (! isset($targetSet[$programId])) {
                    continue;
                }

                $programMetrics = $metricsByProgram[$programId] ?? $this->emptyMetricRow();
                $facultyTotals = $this->addMetrics($facultyTotals, $programMetrics);

                $childProgramRows[] = [
                    'unit_key' => StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $programId),
                    'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    'parent_key' => $facultyKey,
                    'ancestor_keys' => [$universityKey, $facultyKey],
                    'indent_level' => 2,
                    'has_children' => false,
                    'is_bold' => false,
                    'label' => $program->formatted_name,
                    'metrics' => $programMetrics,
                ];
            }

            if ($childProgramRows === []) {
                continue;
            }

            $universityTotals = $this->addMetrics($universityTotals, $facultyTotals);

            $facultyBlocks[] = [
                'faculty_row' => [
                    'unit_key' => $facultyKey,
                    'unit_type' => AcademicUnitSetting::UNIT_TYPE_FACULTY,
                    'parent_key' => $universityKey,
                    'ancestor_keys' => [$universityKey],
                    'indent_level' => 1,
                    'has_children' => true,
                    'is_bold' => true,
                    'label' => (string) $faculty->name,
                    'metrics' => $facultyTotals,
                ],
                'program_rows' => $childProgramRows,
            ];
        }

        if ($filterType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            foreach ($facultyBlocks as $block) {
                foreach ($block['program_rows'] as $programRow) {
                    $programRow['indent_level'] = 0;
                    $programRow['ancestor_keys'] = [];
                    $rows[] = $programRow;
                }
            }

            return $rows;
        }

        if ($filterType === AcademicUnitSetting::UNIT_TYPE_FACULTY) {
            foreach ($facultyBlocks as $block) {
                $facultyRow = $block['faculty_row'];
                $facultyRow['indent_level'] = 0;
                $facultyRow['ancestor_keys'] = [];
                $rows[] = $facultyRow;

                foreach ($block['program_rows'] as $programRow) {
                    $programRow['indent_level'] = 1;
                    $programRow['ancestor_keys'] = [$facultyRow['unit_key']];
                    $rows[] = $programRow;
                }
            }

            return $rows;
        }

        $rows[] = [
            'unit_key' => $universityKey,
            'unit_type' => AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            'parent_key' => null,
            'ancestor_keys' => [],
            'indent_level' => 0,
            'has_children' => count($facultyBlocks) > 0,
            'is_bold' => true,
            'label' => (string) $university->name,
            'metrics' => $universityTotals,
        ];

        foreach ($facultyBlocks as $block) {
            $rows[] = $block['faculty_row'];
            foreach ($block['program_rows'] as $programRow) {
                $rows[] = $programRow;
            }
        }

        return $rows;
    }

    /**
     * Build a single formatted KPI trend card array.
     *
     * @return array<string, mixed>
     */
    public function buildKpiCard(
        string $key,
        int $current,
        int $previous,
        bool $higherIsPositive,
        string $accentColor,
        ?string $previousPeriodName,
    ): array {
        $delta = $current - $previous;

        if ($delta > 0) {
            $direction = 'up';
        } elseif ($delta < 0) {
            $direction = 'down';
        } else {
            $direction = 'flat';
        }

        if ($previous > 0) {
            $pct = abs(($delta / $previous) * 100);
        } elseif ($current > 0) {
            $pct = 100.0;
        } else {
            $pct = 0.0;
        }

        $pctFormatted = number_format($pct, 2, ',', '.').'%';

        $trendIsPositive = match ($direction) {
            'flat' => true,
            'up' => $higherIsPositive,
            'down' => ! $higherIsPositive,
        };

        $summaryKey = match ($direction) {
            'up' => 'academic.administrasi.semester_status.kpi.trend_up',
            'down' => 'academic.administrasi.semester_status.kpi.trend_down',
            default => 'academic.administrasi.semester_status.kpi.trend_flat',
        };

        return [
            'key' => $key,
            'label' => __('academic.administrasi.semester_status.kpi.'.$key),
            'count' => $current,
            'formatted_count' => number_format($current, 0, ',', '.'),
            'previous_count' => $previous,
            'trend_direction' => $direction,
            'trend_pct_formatted' => $pctFormatted,
            'trend_is_positive' => $trendIsPositive,
            'accent_color' => $accentColor,
            'summary_text' => __($summaryKey, [
                'pct' => $pctFormatted,
                'period' => $previousPeriodName ?: __('academic.administrasi.semester_status.kpi.previous_period'),
            ]),
        ];
    }

    /**
     * Return an initialized 16-metric zero array.
     *
     * @return array<string, int>
     */
    public function emptyMetricRow(): array
    {
        return array_fill_keys(self::METRIC_KEYS, 0);
    }

    /**
     * Add two metric arrays element-wise.
     *
     * @param  array<string, int>  $left
     * @param  array<string, int>  $right
     * @return array<string, int>
     */
    public function addMetrics(array $left, array $right): array
    {
        foreach (self::METRIC_KEYS as $key) {
            $left[$key] = (int) ($left[$key] ?? 0) + (int) ($right[$key] ?? 0);
        }

        return $left;
    }

    /**
     * Query StudentSemesterStatus rows in the selected period, entry year, and unit scope with lockForUpdate.
     *
     * @param  list<int>  $studyProgramIds
     * @return Collection<int, StudentSemesterStatus>
     */
    private function queryScopedStatuses(AcademicPeriod $period, ?string $entryYear, array $studyProgramIds): Collection
    {
        if ($studyProgramIds === []) {
            return collect();
        }

        return StudentSemesterStatus::query()
            ->with(['student.studyProgram'])
            ->where('ref_academic_period_id', $period->getKey())
            ->whereHas('student', static function (Builder $q) use ($studyProgramIds, $entryYear): void {
                $q->withoutUnitScope()
                    ->whereIn('study_program_id', $studyProgramIds)
                    ->when(filled($entryYear), static function (Builder $sub) use ($entryYear): void {
                        $yearInt = (int) $entryYear;
                        $sub->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                            $inner->where('cohort_year', $yearInt)
                                ->orWhere('entry_period_code', 'like', $entryYear.'%');
                        });
                    });
            })
            ->lockForUpdate()
            ->get();
    }

    /**
     * Load period enrollments keyed by student ID (matching student_id or student_nim).
     *
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Collection<int, LectureClassEnrollment>>
     */
    private function loadPeriodEnrollmentsMap(int $academicPeriodId, Collection $students): Collection
    {
        if ($students->isEmpty() || ! Schema::hasTable('lecture_class_enrollments')) {
            return collect();
        }

        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $nimToStudentId = $students->mapWithKeys(
            static fn (Student $s): array => [(string) $s->nim => (int) $s->getKey()],
        )->all();
        $nims = array_keys($nimToStudentId);

        $enrollments = LectureClassEnrollment::query()
            ->with(['lectureClass.course'])
            ->whereHas('lectureClass', static fn (Builder $q): Builder => $q->withoutUnitScope()->where('ref_academic_period_id', $academicPeriodId))
            ->where(static function (Builder $q) use ($studentIds, $nims): void {
                $q->whereIn('student_id', $studentIds)
                    ->orWhereIn('student_nim', $nims);
            })
            ->get();

        $grouped = [];
        foreach ($enrollments as $enrollment) {
            $sid = $enrollment->student_id !== null
                ? (int) $enrollment->student_id
                : ($nimToStudentId[(string) $enrollment->student_nim] ?? null);

            if ($sid === null) {
                continue;
            }

            $grouped[$sid][] = $enrollment;
        }

        return collect($grouped)->map(static fn (array $items): Collection => collect($items));
    }

    /**
     * Load cumulative enrollments up to and including the target period code, keyed by student ID.
     *
     * @param  Collection<int, Student>  $students
     * @return Collection<int, Collection<int, LectureClassEnrollment>>
     */
    private function loadCumulativeEnrollmentsMap(string $periodCode, Collection $students): Collection
    {
        if ($students->isEmpty() || ! Schema::hasTable('lecture_class_enrollments')) {
            return collect();
        }

        $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $nimToStudentId = $students->mapWithKeys(
            static fn (Student $s): array => [(string) $s->nim => (int) $s->getKey()],
        )->all();
        $nims = array_keys($nimToStudentId);

        $periodIds = AcademicPeriod::query()
            ->where('code', '<=', $periodCode)
            ->pluck('id')
            ->all();

        if ($periodIds === []) {
            return collect();
        }

        $enrollments = LectureClassEnrollment::query()
            ->with(['lectureClass.course'])
            ->whereHas('lectureClass', static fn (Builder $q): Builder => $q->withoutUnitScope()->whereIn('ref_academic_period_id', $periodIds))
            ->where(static function (Builder $q) use ($studentIds, $nims): void {
                $q->whereIn('student_id', $studentIds)
                    ->orWhereIn('student_nim', $nims);
            })
            ->get();

        $grouped = [];
        foreach ($enrollments as $enrollment) {
            $sid = $enrollment->student_id !== null
                ? (int) $enrollment->student_id
                : ($nimToStudentId[(string) $enrollment->student_nim] ?? null);

            if ($sid === null) {
                continue;
            }

            $grouped[$sid][] = $enrollment;
        }

        return collect($grouped)->map(static fn (array $items): Collection => collect($items));
    }

    /**
     * Calculate weighted GPA (sum(grade_point * credits) / sum(credits)) across enrollments with grades.
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     */
    private function computeWeightedGpa(Collection $enrollments): ?float
    {
        $totalWeighted = 0.0;
        $totalCredits = 0.0;

        foreach ($enrollments as $enrollment) {
            if ($enrollment->grade_point === null) {
                continue;
            }

            $credits = $this->resolveEnrollmentCredits($enrollment);
            if ($credits <= 0.0) {
                continue;
            }

            $totalWeighted += ((float) $enrollment->grade_point) * $credits;
            $totalCredits += $credits;
        }

        if ($totalCredits <= 0.0) {
            return null;
        }

        return round($totalWeighted / $totalCredits, 2);
    }

    /**
     * Sum integer SKS credits across a collection of enrollments.
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     */
    private function sumEnrollmentCredits(Collection $enrollments): int
    {
        $total = 0.0;
        foreach ($enrollments as $enrollment) {
            $total += $this->resolveEnrollmentCredits($enrollment);
        }

        return (int) round($total);
    }

    /**
     * Resolve effective credits of an enrollment's lecture class course.
     */
    private function resolveEnrollmentCredits(LectureClassEnrollment $enrollment): float
    {
        $course = $enrollment->lectureClass?->course;

        if (! $course instanceof Course) {
            return 0.0;
        }

        $credits = (float) ($course->credits ?? 0);

        return $credits > 0.0 ? $credits : (float) ($course->total_credits ?? 0);
    }

    /**
     * Determine whether any enrollment belongs to a thesis/skripsi course.
     *
     * @param  Collection<int, LectureClassEnrollment>  $enrollments
     */
    private function enrollmentsContainThesis(Collection $enrollments): bool
    {
        foreach ($enrollments as $enrollment) {
            $course = $enrollment->lectureClass?->course;
            if (! $course instanceof Course) {
                continue;
            }

            $haystack = Str::lower((string) ($course->name.' '.$course->code.' '.$course->course_type));
            if (Str::contains($haystack, ['skripsi', 'tugas akhir', 'tesis', 'disertasi', 'final_project'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Map uppercase degree_code (S1, D3, S2, ...) to configured max_study_semesters.
     *
     * @return array<string, int>
     */
    private function resolveMaxStudySemestersByDegree(): array
    {
        if (! Schema::hasTable('ref_university_education_levels')) {
            return ['S1' => 14, 'D3' => 10, 'S2' => 8, 'S3' => 14];
        }

        return RefUniversityEducationLevel::query()
            ->get()
            ->mapWithKeys(static fn (RefUniversityEducationLevel $level): array => [
                strtoupper(trim((string) $level->degree_code)) => max(1, (int) ($level->max_study_semesters ?: 14)),
            ])
            ->all();
    }

    /**
     * Map uppercase degree_code (S1, D3, S2, ...) to RefUniversityEducationLevel IDs.
     *
     * @return array<string, int>
     */
    private function resolveEducationLevelIdsByDegree(): array
    {
        if (! Schema::hasTable('ref_university_education_levels')) {
            return [];
        }

        return RefUniversityEducationLevel::query()
            ->get()
            ->mapWithKeys(static fn (RefUniversityEducationLevel $level): array => [
                strtoupper(trim((string) $level->degree_code)) => (int) $level->getKey(),
            ])
            ->all();
    }
}
