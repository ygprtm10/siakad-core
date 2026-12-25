<?php

namespace App\Services\Academic;

use App\Enums\StudentEvaluationStatus;
use App\Enums\StudentStatusCode;
use App\Filament\Academic\Pages\StudentEvaluationPage;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\CurriculumLevelEvaluationRule;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentEvaluationSnapshot;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Business & analytics service powering SIM Akademik Perkuliahan > Administrasi >
 * Evaluasi Mahasiswa (list-evaluasimhs) and its printable executive report (list-evaluasimhscetak).
 *
 * Implements SEVIMA's exact weighted progress score formula:
 * progress_score = 0.40 * sks_progress_pct + 0.35 * (ips / 4.0 * 100) + 0.25 * attendance_pct
 * and classifies into the fixed 6 StudentEvaluationStatus cases.
 */
class StudentEvaluationService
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
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Academic period dropdown options.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->semesterStatusService->getAcademicPeriodOptions();
    }

    /**
     * Default academic period ID.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->semesterStatusService->resolveDefaultAcademicPeriodId();
    }

    /**
     * Hierarchical work unit dropdown options.
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->semesterStatusService->getUnitFilterOptions();
    }

    /**
     * Default root work unit key.
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->semesterStatusService->resolveDefaultUnitKey();
    }

    /**
     * Resolve evaluation provisions (max_semesters, ideal_semesters, min_grad_credits, eval_min_ipk, eval_min_credits)
     * honoring curriculum_level_evaluation_rules and ref_university_education_levels when configured.
     *
     * @return array{
     *     max_semesters: int,
     *     ideal_semesters: int,
     *     min_grad_credits: int,
     *     eval_min_ipk: float,
     *     eval_min_credits: int
     * }
     */
    public function resolveProvisionsForStudent(
        Student $student,
        int $semesterNumber,
        array $levelMetaByDegree,
        array $evalRulesMap,
    ): array {
        $degreeCode = strtoupper(trim((string) ($student->studyProgram?->degree_level ?? 'S1')));
        $curriculumYear = trim((string) ($student->curriculum_year ?: '2026'));

        $defaultMax = match ($degreeCode) {
            'D3' => 10,
            'S2' => 8,
            'PROFESI', 'PR' => 6,
            default => 14,
        };

        $defaultIdeal = match ($degreeCode) {
            'D3' => 6,
            'S2' => 4,
            'PROFESI', 'PR' => 2,
            default => 8,
        };

        $defaultMinGrad = match ($degreeCode) {
            'D3' => 108,
            'S2' => 36,
            'PROFESI', 'PR' => 24,
            default => 145,
        };

        $levelMeta = $levelMetaByDegree[$degreeCode] ?? null;
        $maxSemesters = (int) ($levelMeta['max_semesters'] ?? $defaultMax);
        $idealSemesters = $defaultIdeal;

        $programMinGrad = (int) ($student->studyProgram?->min_graduation_credits ?? 0);
        $minGradCredits = $programMinGrad > 0 ? $programMinGrad : $defaultMinGrad;

        $evalMinIpk = 2.00;
        $evalMinCredits = 0;

        $levelId = $levelMeta['id'] ?? null;
        if ($levelId !== null) {
            // Exact rule for (year, level, semester), else latest rule <= semester
            $ruleKey = sprintf('%s:%d:%d', $curriculumYear, $levelId, $semesterNumber);
            if (isset($evalRulesMap[$ruleKey])) {
                $evalMinIpk = (float) $evalRulesMap[$ruleKey]['min_gpa'];
                $evalMinCredits = (int) $evalRulesMap[$ruleKey]['min_total_credits'];
            } else {
                // Check latest configured checkpoint <= semesterNumber for this level
                $bestSem = 0;
                foreach ($evalRulesMap as $rule) {
                    if (
                        (int) $rule['education_level_id'] === (int) $levelId
                        && (int) $rule['semester'] <= $semesterNumber
                        && (int) $rule['semester'] > $bestSem
                    ) {
                        $bestSem = (int) $rule['semester'];
                        $evalMinIpk = (float) $rule['min_gpa'];
                        $evalMinCredits = (int) $rule['min_total_credits'];
                    }
                }
            }
        }

        // Standard institutional checkpoint fallback when no explicit rule exists
        if ($evalMinCredits === 0) {
            if ($semesterNumber >= 8) {
                $evalMinCredits = (int) round($minGradCredits * 0.65);
            } elseif ($semesterNumber >= 4) {
                $evalMinCredits = (int) round($minGradCredits * 0.33);
            }
        }

        return [
            'max_semesters' => max(1, $maxSemesters),
            'ideal_semesters' => max(1, $idealSemesters),
            'min_grad_credits' => max(1, $minGradCredits),
            'eval_min_ipk' => $evalMinIpk,
            'eval_min_credits' => $evalMinCredits,
        ];
    }

    /**
     * Compute and persist StudentEvaluationSnapshot rows for all non-graduated/non-dropout students
     * in the selected period and work unit scope inside a single DB transaction.
     *
     * @return array<string, mixed>
     */
    public function recomputeEvaluations(int $periodId, string $unitKey, ?int $userId): array
    {
        $period = AcademicPeriod::query()->find($periodId);

        if (! $period instanceof AcademicPeriod) {
            return [
                'total' => 0,
                'dropout_risk' => 0,
                'not_on_time' => 0,
                'needs_attention' => 0,
                'on_track' => 0,
                'by_status' => [],
            ];
        }

        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);
        $levelMetaByDegree = $this->loadEducationLevelMetaByDegree();
        $evalRulesMap = $this->loadEvaluationRulesMap();

        return DB::transaction(function () use (
            $period,
            $periodId,
            $targetProgramIds,
            $userId,
            $levelMetaByDegree,
            $evalRulesMap,
        ): array {
            $students = Student::query()
                ->withoutUnitScope()
                ->with(['studyProgram.faculty', 'entryPeriod'])
                ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                ->when($targetProgramIds === [], static fn (Builder $q): Builder => $q->whereRaw('1 = 0'))
                ->where(static function (Builder $q): void {
                    $q->whereNull('status_code')
                        ->orWhereNotIn('status_code', self::EXIT_STATUS_CODES);
                })
                ->orderBy('nim')
                ->get();

            $studentIds = $students->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

            // Clean up stale snapshots for students no longer in active scope for this unit+period
            StudentEvaluationSnapshot::query()
                ->where('ref_academic_period_id', $periodId)
                ->when($targetProgramIds !== [], static fn (Builder $q): Builder => $q->whereIn('study_program_id', $targetProgramIds))
                ->when($studentIds !== [], static fn (Builder $q): Builder => $q->whereNotIn('student_id', $studentIds))
                ->delete();

            if ($students->isEmpty()) {
                return [
                    'total' => 0,
                    'dropout_risk' => 0,
                    'not_on_time' => 0,
                    'needs_attention' => 0,
                    'on_track' => 0,
                    'by_status' => [],
                ];
            }

            $allAkmByStudent = StudentSemesterStatus::query()
                ->with('academicPeriod:id,code,name')
                ->whereIn('student_id', $studentIds)
                ->get()
                ->groupBy('student_id');

            $periodEnrollmentsByStudent = LectureClassEnrollment::query()
                ->whereHas('lectureClass', static function (Builder $q) use ($periodId): void {
                    $q->withoutUnitScope()->where('ref_academic_period_id', $periodId);
                })
                ->whereIn('student_id', $studentIds)
                ->get(['id', 'student_id', 'attendance_pct', 'attended_sessions_count', 'krs_status'])
                ->groupBy('student_id');

            $anyEnrollmentStudentIds = LectureClassEnrollment::query()
                ->whereIn('student_id', $studentIds)
                ->distinct()
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip();

            $now = now();
            $buckets = [
                'dropout_risk' => 0,
                'not_on_time' => 0,
                'needs_attention' => 0,
                'on_track' => 0,
            ];
            $byStatus = [];
            foreach (StudentEvaluationStatus::cases() as $case) {
                $byStatus[$case->value] = 0;
            }

            foreach ($students as $student) {
                $sid = (int) $student->getKey();
                /** @var Collection<int, StudentSemesterStatus> $studentAkms */
                $studentAkms = $allAkmByStudent->get($sid, collect())
                    ->filter(static fn (StudentSemesterStatus $row): bool => strcmp((string) ($row->academicPeriod?->code ?? ''), (string) $period->code) <= 0)
                    ->sortBy(static fn (StudentSemesterStatus $row): string => sprintf(
                        '%s-%05d',
                        (string) ($row->academicPeriod?->code ?? '00000'),
                        (int) $row->getKey(),
                    ))
                    ->values();

                /** @var StudentSemesterStatus|null $currentAkm */
                $currentAkm = $studentAkms->firstWhere('ref_academic_period_id', $periodId);
                /** @var StudentSemesterStatus|null $latestAkm */
                $latestAkm = $studentAkms->last();

                $semesterNumber = $this->resolveStudentSemesterNumber($student, $currentAkm, $latestAkm, $period);
                $studyDuration = max($semesterNumber, $studentAkms->count(), 1);

                $provisions = $this->resolveProvisionsForStudent(
                    $student,
                    $semesterNumber,
                    $levelMetaByDegree,
                    $evalRulesMap,
                );

                $passedCredits = max(
                    (int) ($currentAkm?->passed_credits ?? 0),
                    (int) ($latestAkm?->passed_credits ?? 0),
                    (int) ($latestAkm?->total_credits ?? 0),
                    (int) ($student->total_credits ?? 0),
                    (int) ($student->recognized_transfer_credits ?? 0),
                );

                $ipk = (float) ($currentAkm?->ipk ?? $latestAkm?->ipk ?? $student->gpa ?? 0.00);
                $ips = (float) ($currentAkm?->ips ?? $latestAkm?->ips ?? $ipk);

                /** @var Collection<int, LectureClassEnrollment> $periodEnrollments */
                $periodEnrollments = $periodEnrollmentsByStudent->get($sid, collect());
                $attendancePct = $periodEnrollments->isNotEmpty()
                    ? round((float) $periodEnrollments->avg(static fn (LectureClassEnrollment $e): float => (float) ($e->attendance_pct ?? 0.0)), 2)
                    : ($currentAkm instanceof StudentSemesterStatus && (string) $currentAkm->status === StudentSemesterStatus::STATUS_ACTIVE ? 75.00 : 0.00);

                // Count trailing consecutive inactive semesters up to $period
                $consecutiveInactive = 0;
                foreach ($studentAkms->reverse() as $akmRow) {
                    if ((string) $akmRow->status === StudentSemesterStatus::STATUS_INACTIVE) {
                        $consecutiveInactive++;
                    } else {
                        break;
                    }
                }

                $hasAnyEnrollment = $anyEnrollmentStudentIds->has($sid);
                $hasAnyActiveAkm = $studentAkms->contains(
                    static fn (StudentSemesterStatus $r): bool => (string) $r->status === StudentSemesterStatus::STATUS_ACTIVE,
                );
                $neverEnrolled = ! $hasAnyEnrollment
                    && ! $hasAnyActiveAkm
                    && ($semesterNumber >= 2 || ($currentAkm instanceof StudentSemesterStatus && (string) $currentAkm->status === StudentSemesterStatus::STATUS_INACTIVE));

                // SEVIMA exact weighted progress score formula: SKS 40% + IPS 35% + Kehadiran 25%
                $targetCreditsSoFar = min(
                    (float) $provisions['min_grad_credits'],
                    $semesterNumber * ($provisions['min_grad_credits'] / max(1, $provisions['ideal_semesters'])),
                );
                $sksProgressPct = $targetCreditsSoFar > 0
                    ? min(100.0, ($passedCredits / $targetCreditsSoFar) * 100.0)
                    : 0.0;
                $ipsScorePct = min(100.0, max(0.0, ($ips / 4.0) * 100.0));
                $attendanceScorePct = min(100.0, max(0.0, $attendancePct));

                $progressScore = round(
                    min(100.0, max(0.0, (0.40 * $sksProgressPct) + (0.35 * $ipsScorePct) + (0.25 * $attendanceScorePct))),
                    2,
                );

                // Strict 6-level priority classification matching Lampiran B
                $remainingCredits = max(0, $provisions['min_grad_credits'] - $passedCredits);
                $remainingIdealSemesters = max(0, $provisions['ideal_semesters'] - $semesterNumber + 1);
                $maxRemainingCapacity = $remainingIdealSemesters * 24;

                [$status, $riskNote] = $this->classifyStudent(
                    semesterNumber: $semesterNumber,
                    passedCredits: $passedCredits,
                    ipk: $ipk,
                    progressScore: $progressScore,
                    consecutiveInactive: $consecutiveInactive,
                    neverEnrolled: $neverEnrolled,
                    remainingCredits: $remainingCredits,
                    maxRemainingCapacity: $maxRemainingCapacity,
                    provisions: $provisions,
                );

                $entryPeriodLabel = $student->entryPeriod?->name
                    ?: ($student->entry_period_code ?: (string) $student->getCohortYear());

                StudentEvaluationSnapshot::query()->updateOrCreate(
                    [
                        'ref_academic_period_id' => $periodId,
                        'student_id' => $sid,
                    ],
                    [
                        'study_program_id' => (int) $student->study_program_id,
                        'entry_period_label' => substr((string) $entryPeriodLabel, 0, 40),
                        'study_duration_semesters' => min(255, $studyDuration),
                        'semester_number' => min(255, $semesterNumber),
                        'passed_credits' => max(0, $passedCredits),
                        'ipk' => round(min(4.00, max(0.00, $ipk)), 2),
                        'ips' => round(min(4.00, max(0.00, $ips)), 2),
                        'attendance_pct' => round($attendanceScorePct, 2),
                        'progress_score' => $progressScore,
                        'evaluation_status' => $status->value,
                        'risk_notes' => $riskNote,
                        'computed_by' => $userId,
                        'computed_at' => $now,
                    ],
                );

                $buckets[$status->bucket()]++;
                $byStatus[$status->value]++;
            }

            return [
                'total' => $students->count(),
                'dropout_risk' => $buckets['dropout_risk'],
                'not_on_time' => $buckets['not_on_time'],
                'needs_attention' => $buckets['needs_attention'],
                'on_track' => $buckets['on_track'],
                'by_status' => $byStatus,
            ];
        });
    }

    /**
     * Classify a student into one of the 6 StudentEvaluationStatus values with an explanatory note.
     *
     * @param  array{max_semesters: int, ideal_semesters: int, min_grad_credits: int, eval_min_ipk: float, eval_min_credits: int}  $provisions
     * @return array{0: StudentEvaluationStatus, 1: string}
     */
    public function classifyStudent(
        int $semesterNumber,
        int $passedCredits,
        float $ipk,
        float $progressScore,
        int $consecutiveInactive,
        bool $neverEnrolled,
        int $remainingCredits,
        int $maxRemainingCapacity,
        array $provisions,
    ): array {
        if ($semesterNumber > $provisions['max_semesters']) {
            return [
                StudentEvaluationStatus::EXCEEDED_STUDY_LIMIT,
                __('academic.administrasi.student_evaluation.risk_notes.exceeded_study_limit', [
                    'semester' => $semesterNumber,
                    'max' => $provisions['max_semesters'],
                ]),
            ];
        }

        if ($consecutiveInactive >= 2 || $neverEnrolled) {
            return [
                StudentEvaluationStatus::DROPOUT_RISK,
                __('academic.administrasi.student_evaluation.risk_notes.dropout_risk', [
                    'inactive' => $consecutiveInactive,
                ]),
            ];
        }

        if ($semesterNumber > $provisions['ideal_semesters'] || ($semesterNumber >= 2 && $remainingCredits > $maxRemainingCapacity)) {
            return [
                StudentEvaluationStatus::CANNOT_GRADUATE_ON_TIME,
                __('academic.administrasi.student_evaluation.risk_notes.cannot_graduate_on_time', [
                    'remaining' => $remainingCredits,
                    'capacity' => $maxRemainingCapacity,
                ]),
            ];
        }

        if (
            ($semesterNumber >= 2 && $ipk < $provisions['eval_min_ipk'])
            || ($provisions['eval_min_credits'] > 0 && $passedCredits < $provisions['eval_min_credits'])
        ) {
            return [
                StudentEvaluationStatus::BELOW_EVALUATION_THRESHOLD,
                __('academic.administrasi.student_evaluation.risk_notes.below_evaluation_threshold', [
                    'ipk' => number_format($ipk, 2, ',', '.'),
                    'min_ipk' => number_format($provisions['eval_min_ipk'], 2, ',', '.'),
                    'credits' => $passedCredits,
                    'min_credits' => $provisions['eval_min_credits'],
                ]),
            ];
        }

        if ($semesterNumber >= 5 && $progressScore < 40.0) {
            return [
                StudentEvaluationStatus::DELAY_RISK,
                __('academic.administrasi.student_evaluation.risk_notes.delay_risk', [
                    'score' => number_format($progressScore, 2, ',', '.'),
                ]),
            ];
        }

        return [
            StudentEvaluationStatus::ON_TRACK,
            __('academic.administrasi.student_evaluation.risk_notes.on_track', [
                'score' => number_format($progressScore, 2, ',', '.'),
            ]),
        ];
    }

    /**
     * Build complete view-ready payload for StudentEvaluationPage (zero @php in Blade).
     *
     * @return array<string, mixed>
     */
    public function buildPageData(
        int $periodId,
        string $unitKey,
        ?string $statusFilter = null,
        ?string $search = null,
    ): array {
        $period = AcademicPeriod::query()->find($periodId);
        $periodName = (string) ($period?->name ?? '-');
        $unitLabel = $this->semesterStatusService->resolveUnitLabel($unitKey);
        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);

        if (! Schema::hasTable('student_evaluation_snapshots') || $targetProgramIds === []) {
            return $this->emptyPagePayload($periodName, $unitLabel);
        }

        /** @var Collection<int, StudentEvaluationSnapshot> $allSnapshots */
        $allSnapshots = StudentEvaluationSnapshot::query()
            ->with(['student', 'studyProgram.faculty'])
            ->where('ref_academic_period_id', $periodId)
            ->whereIn('study_program_id', $targetProgramIds)
            ->get();

        if ($allSnapshots->isEmpty()) {
            return $this->emptyPagePayload($periodName, $unitLabel);
        }

        $kpi = [
            'dropout_risk' => 0,
            'not_on_time' => 0,
            'needs_attention' => 0,
            'on_track' => 0,
        ];

        $latestComputedAt = null;

        foreach ($allSnapshots as $snap) {
            $enum = $this->resolveStatusEnum($snap->evaluation_status);
            $kpi[$enum->bucket()]++;

            if ($snap->computed_at !== null && ($latestComputedAt === null || $snap->computed_at->gt($latestComputedAt))) {
                $latestComputedAt = $snap->computed_at;
            }
        }

        $totalStudents = $allSnapshots->count();
        $computedAtLabel = $latestComputedAt !== null
            ? $latestComputedAt->locale(app()->getLocale())->translatedFormat('d F Y, H:i')
            : '-';

        $summary = $this->buildExecutiveSummary($periodName, $unitLabel, $totalStudents, $kpi);

        $trimmedSearch = mb_strtolower(trim((string) ($search ?? '')));
        $filtered = $allSnapshots
            ->filter(function (StudentEvaluationSnapshot $snap) use ($statusFilter, $trimmedSearch): bool {
                $enum = $this->resolveStatusEnum($snap->evaluation_status);

                if (filled($statusFilter) && $enum->value !== $statusFilter) {
                    return false;
                }

                if ($trimmedSearch !== '') {
                    $nim = mb_strtolower((string) ($snap->student?->nim ?? ''));
                    $name = mb_strtolower((string) ($snap->student?->full_name ?? ''));

                    if (! str_contains($nim, $trimmedSearch) && ! str_contains($name, $trimmedSearch)) {
                        return false;
                    }
                }

                return true;
            })
            ->sort(function (StudentEvaluationSnapshot $a, StudentEvaluationSnapshot $b): int {
                $sevCmp = $this->resolveStatusEnum($a->evaluation_status)->severity()
                    <=> $this->resolveStatusEnum($b->evaluation_status)->severity();
                if ($sevCmp !== 0) {
                    return $sevCmp;
                }

                return strcmp((string) ($a->student?->nim ?? ''), (string) ($b->student?->nim ?? ''));
            })
            ->values();

        $rows = [];
        foreach ($filtered as $snap) {
            $enum = $this->resolveStatusEnum($snap->evaluation_status);
            $rows[] = [
                'snapshot_id' => (int) $snap->getKey(),
                'student_id' => (int) $snap->student_id,
                'nim' => (string) ($snap->student?->nim ?? '-'),
                'name' => (string) ($snap->student?->full_name ?? '-'),
                'study_program_label' => (string) ($snap->studyProgram?->formatted_name ?? '-'),
                'entry_period_label' => (string) ($snap->entry_period_label ?: '-'),
                'study_duration' => (int) $snap->study_duration_semesters,
                'semester' => (int) $snap->semester_number,
                'passed_credits' => (int) $snap->passed_credits,
                'ipk_formatted' => number_format((float) $snap->ipk, 2, ',', '.'),
                'ips_formatted' => number_format((float) $snap->ips, 2, ',', '.'),
                'attendance_formatted' => number_format((float) $snap->attendance_pct, 1, ',', '.').'%',
                'progress_score_formatted' => number_format((float) $snap->progress_score, 1, ',', '.'),
                'status_value' => $enum->value,
                'status_label' => $enum->getLabel(),
                'status_color' => (string) $enum->getColor(),
                'status_hex' => $enum->hexColor(),
                'status_bg_hex' => $enum->badgeBgHex(),
                'risk_notes' => (string) ($snap->risk_notes ?? ''),
                'detail_url' => StudentResource::getUrl('progress', ['record' => (int) $snap->student_id], panel: 'academic'),
            ];
        }

        return [
            'has_data' => true,
            'period_name' => $periodName,
            'unit_label' => $unitLabel,
            'computed_at_label' => $computedAtLabel,
            'total_students' => $totalStudents,
            'kpi' => $kpi,
            'summary' => $summary,
            'rows' => $rows,
        ];
    }

    /**
     * Build complete executive printable report payload (Sections 1..4 + Lampiran A + Lampiran B)
     * with zero @php logic required in Blade.
     *
     * @return array<string, mixed>
     */
    public function buildPrintableReportData(
        int $periodId,
        string $unitKey,
        ?string $statusFilter = null,
        bool $includeAppendix = true,
        ?string $preparedBy = null,
    ): array {
        $period = AcademicPeriod::query()->find($periodId);
        $periodName = (string) ($period?->name ?? '-');
        $unitLabel = $this->semesterStatusService->resolveUnitLabel($unitKey);
        $targetProgramIds = $this->semesterStatusService->resolveLeafStudyProgramIds($unitKey);

        $allSnapshots = (Schema::hasTable('student_evaluation_snapshots') && $targetProgramIds !== [])
            ? StudentEvaluationSnapshot::query()
                ->with(['student', 'studyProgram.faculty'])
                ->where('ref_academic_period_id', $periodId)
                ->whereIn('study_program_id', $targetProgramIds)
                ->get()
            : collect();

        $total = $allSnapshots->count();
        $kpi = [
            'dropout_risk' => 0,
            'not_on_time' => 0,
            'needs_attention' => 0,
            'on_track' => 0,
        ];

        $byStatus = [];
        foreach (StudentEvaluationStatus::cases() as $case) {
            $byStatus[$case->value] = 0;
        }

        $latestComputedAt = null;
        $programBuckets = [];

        foreach ($allSnapshots as $snap) {
            $enum = $this->resolveStatusEnum($snap->evaluation_status);
            $kpi[$enum->bucket()]++;
            $byStatus[$enum->value]++;

            if ($snap->computed_at !== null && ($latestComputedAt === null || $snap->computed_at->gt($latestComputedAt))) {
                $latestComputedAt = $snap->computed_at;
            }

            $pid = (int) $snap->study_program_id;
            if (! isset($programBuckets[$pid])) {
                $programBuckets[$pid] = [
                    'faculty_name' => (string) ($snap->studyProgram?->faculty?->name ?? '-'),
                    'program_name' => (string) ($snap->studyProgram?->formatted_name ?? '-'),
                    'total' => 0,
                    'dropout_risk' => 0,
                    'not_on_time' => 0,
                    'needs_attention' => 0,
                    'on_track' => 0,
                ];
            }

            $programBuckets[$pid]['total']++;
            $programBuckets[$pid][$enum->bucket()]++;
        }

        $onTrackPct = $total > 0 ? round(($kpi['on_track'] / $total) * 100, 1) : 0.0;
        $attentionTotal = $total - $kpi['on_track'];
        $attentionPct = $total > 0 ? round(($attentionTotal / $total) * 100, 1) : 0.0;

        $executiveKpis = [
            [
                'label' => __('academic.administrasi.student_evaluation.report.kpis.total_students'),
                'value' => (string) $total,
                'sub' => __('academic.administrasi.student_evaluation.report.kpis.evaluated_scope'),
                'accent' => '#0E4D82',
            ],
            [
                'label' => __('academic.administrasi.student_evaluation.kpi.dropout_risk'),
                'value' => (string) $kpi['dropout_risk'],
                'sub' => ($total > 0 ? number_format(($kpi['dropout_risk'] / $total) * 100, 1, ',', '.') : '0,0').'%',
                'accent' => '#DC2626',
            ],
            [
                'label' => __('academic.administrasi.student_evaluation.kpi.not_on_time'),
                'value' => (string) $kpi['not_on_time'],
                'sub' => ($total > 0 ? number_format(($kpi['not_on_time'] / $total) * 100, 1, ',', '.') : '0,0').'%',
                'accent' => '#EA580C',
            ],
            [
                'label' => __('academic.administrasi.student_evaluation.kpi.needs_attention'),
                'value' => (string) $kpi['needs_attention'],
                'sub' => ($total > 0 ? number_format(($kpi['needs_attention'] / $total) * 100, 1, ',', '.') : '0,0').'%',
                'accent' => '#D97706',
            ],
            [
                'label' => __('academic.administrasi.student_evaluation.kpi.on_track'),
                'value' => (string) $kpi['on_track'],
                'sub' => number_format($onTrackPct, 1, ',', '.').'%',
                'accent' => '#15803D',
            ],
            [
                'label' => __('academic.administrasi.student_evaluation.report.kpis.need_followup'),
                'value' => (string) $attentionTotal,
                'sub' => number_format($attentionPct, 1, ',', '.').'%',
                'accent' => '#1E3A8A',
            ],
        ];

        $statusDistribution = [];
        foreach (StudentEvaluationStatus::cases() as $case) {
            $count = $byStatus[$case->value] ?? 0;
            $pct = $total > 0 ? ($count / $total) * 100 : 0.0;
            $statusDistribution[] = [
                'value' => $case->value,
                'label' => $case->getLabel(),
                'count' => $count,
                'percentage_formatted' => number_format($pct, 1, ',', '.').'%',
                'hex_color' => $case->hexColor(),
                'badge_bg_hex' => $case->badgeBgHex(),
            ];
        }

        $programRecaps = [];
        $no = 1;
        foreach ($programBuckets as $bucket) {
            $progTotal = (int) $bucket['total'];
            $progOnTrackPct = $progTotal > 0 ? ($bucket['on_track'] / $progTotal) * 100 : 0.0;
            $programRecaps[] = [
                'no' => $no++,
                'faculty_name' => $bucket['faculty_name'],
                'program_name' => $bucket['program_name'],
                'total' => $progTotal,
                'dropout_risk' => $bucket['dropout_risk'],
                'not_on_time' => $bucket['not_on_time'],
                'needs_attention' => $bucket['needs_attention'],
                'on_track' => $bucket['on_track'],
                'on_track_pct' => number_format($progOnTrackPct, 1, ',', '.').'%',
            ];
        }

        // Lampiran A: Grouped by Faculty -> Study Program, ordered by severest status, excluding ON_TRACK unless explicitly filtered
        $appendixSnapshots = $allSnapshots
            ->filter(function (StudentEvaluationSnapshot $snap) use ($statusFilter): bool {
                $enum = $this->resolveStatusEnum($snap->evaluation_status);

                if (filled($statusFilter)) {
                    return $enum->value === $statusFilter;
                }

                return $enum !== StudentEvaluationStatus::ON_TRACK;
            })
            ->sort(function (StudentEvaluationSnapshot $a, StudentEvaluationSnapshot $b): int {
                $facCmp = strcmp((string) ($a->studyProgram?->faculty?->name ?? ''), (string) ($b->studyProgram?->faculty?->name ?? ''));
                if ($facCmp !== 0) {
                    return $facCmp;
                }
                $progCmp = strcmp((string) ($a->studyProgram?->formatted_name ?? ''), (string) ($b->studyProgram?->formatted_name ?? ''));
                if ($progCmp !== 0) {
                    return $progCmp;
                }
                $sevCmp = $this->resolveStatusEnum($a->evaluation_status)->severity()
                    <=> $this->resolveStatusEnum($b->evaluation_status)->severity();
                if ($sevCmp !== 0) {
                    return $sevCmp;
                }

                return strcmp((string) ($a->student?->nim ?? ''), (string) ($b->student?->nim ?? ''));
            })
            ->values();

        $lampiranAGroups = [];
        foreach ($appendixSnapshots as $snap) {
            $facultyName = (string) ($snap->studyProgram?->faculty?->name ?? '-');
            $programName = (string) ($snap->studyProgram?->formatted_name ?? '-');
            $groupKey = $facultyName.'||'.$programName;
            $enum = $this->resolveStatusEnum($snap->evaluation_status);

            if (! isset($lampiranAGroups[$groupKey])) {
                $lampiranAGroups[$groupKey] = [
                    'faculty_name' => $facultyName,
                    'program_name' => $programName,
                    'students' => [],
                ];
            }

            $lampiranAGroups[$groupKey]['students'][] = [
                'no' => count($lampiranAGroups[$groupKey]['students']) + 1,
                'nim' => (string) ($snap->student?->nim ?? '-'),
                'name' => (string) ($snap->student?->full_name ?? '-'),
                'entry_period' => (string) ($snap->entry_period_label ?: '-'),
                'study_duration' => (int) $snap->study_duration_semesters,
                'semester' => (int) $snap->semester_number,
                'passed_credits' => (int) $snap->passed_credits,
                'ipk' => number_format((float) $snap->ipk, 2, ',', '.'),
                'attendance' => number_format((float) $snap->attendance_pct, 1, ',', '.').'%',
                'progress_score' => number_format((float) $snap->progress_score, 1, ',', '.'),
                'status_label' => $enum->getLabel(),
                'status_hex' => $enum->hexColor(),
                'status_bg_hex' => $enum->badgeBgHex(),
                'risk_notes' => (string) ($snap->risk_notes ?? ''),
            ];
        }

        $lampiranBLegend = [];
        foreach (StudentEvaluationStatus::cases() as $case) {
            $lampiranBLegend[] = [
                'label' => $case->getLabel(),
                'hex_color' => $case->hexColor(),
                'badge_bg_hex' => $case->badgeBgHex(),
                'description' => __('academic.administrasi.student_evaluation.report.lampiran_b.definitions.'.$case->value),
            ];
        }

        $summary = $this->buildExecutiveSummary($periodName, $unitLabel, $total, $kpi);

        return [
            'title' => __('academic.administrasi.student_evaluation.report.title'),
            'period_name' => $periodName,
            'unit_label' => $unitLabel,
            'status_filter_label' => filled($statusFilter)
                ? (StudentEvaluationStatus::tryFrom((string) $statusFilter)?->getLabel() ?? (string) $statusFilter)
                : __('academic.administrasi.student_evaluation.filters.all_statuses'),
            'computed_at_label' => $latestComputedAt !== null
                ? $latestComputedAt->locale(app()->getLocale())->translatedFormat('d F Y, H:i')
                : '-',
            'printed_at_label' => now()->locale(app()->getLocale())->translatedFormat('d F Y, H:i'),
            'prepared_by' => $preparedBy ?: '-',
            'include_appendix' => $includeAppendix,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => StudentEvaluationPage::getUrl([], panel: 'academic'),
            'has_data' => $total > 0,
            'total_students' => $total,
            'kpi' => $kpi,
            'executive_kpis' => $executiveKpis,
            'summary' => $summary,
            'status_distribution' => $statusDistribution,
            'program_recaps' => $programRecaps,
            'lampiran_a_count' => $appendixSnapshots->count(),
            'lampiran_a_groups' => array_values($lampiranAGroups),
            'lampiran_b_legend' => $lampiranBLegend,
        ];
    }

    /**
     * Build narrative summary (Kondisi umum, Saran utama bullets, plain-text clipboard copy).
     *
     * @param  array{dropout_risk: int, not_on_time: int, needs_attention: int, on_track: int}  $kpi
     * @return array{kondisi_umum: string, saran_utama: list<string>, copy_text: string}
     */
    public function buildExecutiveSummary(string $periodName, string $unitLabel, int $total, array $kpi): array
    {
        if ($total === 0) {
            $empty = __('academic.administrasi.student_evaluation.empty_table');

            return [
                'kondisi_umum' => $empty,
                'saran_utama' => [],
                'copy_text' => $empty,
            ];
        }

        $onTrackPct = number_format(($kpi['on_track'] / $total) * 100, 1, ',', '.');
        $attentionTotal = $total - $kpi['on_track'];
        $attentionPct = number_format(($attentionTotal / $total) * 100, 1, ',', '.');

        $kondisiUmum = __('academic.administrasi.student_evaluation.summary.kondisi_umum_template', [
            'period' => $periodName,
            'unit' => $unitLabel,
            'total' => $total,
            'on_track' => $kpi['on_track'],
            'on_track_pct' => $onTrackPct,
            'attention_total' => $attentionTotal,
            'attention_pct' => $attentionPct,
            'dropout_risk' => $kpi['dropout_risk'],
            'not_on_time' => $kpi['not_on_time'],
            'needs_attention' => $kpi['needs_attention'],
        ]);

        $saran = [];
        if ($kpi['dropout_risk'] > 0) {
            $saran[] = __('academic.administrasi.student_evaluation.summary.saran_dropout', [
                'count' => $kpi['dropout_risk'],
            ]);
        }
        if ($kpi['not_on_time'] > 0) {
            $saran[] = __('academic.administrasi.student_evaluation.summary.saran_not_on_time', [
                'count' => $kpi['not_on_time'],
            ]);
        }
        if ($kpi['needs_attention'] > 0) {
            $saran[] = __('academic.administrasi.student_evaluation.summary.saran_needs_attention', [
                'count' => $kpi['needs_attention'],
            ]);
        }
        if ($saran === []) {
            $saran[] = __('academic.administrasi.student_evaluation.summary.saran_all_good');
        }

        $bulletLines = array_map(static fn (string $line): string => '- '.$line, $saran);
        $copyText = implode("\n", [
            __('academic.administrasi.student_evaluation.summary.modal_heading')." ({$periodName} — {$unitLabel})",
            '',
            __('academic.administrasi.student_evaluation.summary.kondisi_umum_label').':',
            $kondisiUmum,
            '',
            __('academic.administrasi.student_evaluation.summary.saran_utama_label').':',
            implode("\n", $bulletLines),
        ]);

        return [
            'kondisi_umum' => $kondisiUmum,
            'saran_utama' => $saran,
            'copy_text' => $copyText,
        ];
    }

    /**
     * Safely unwrap StudentEvaluationStatus from enum instance or string.
     */
    public function resolveStatusEnum(mixed $value): StudentEvaluationStatus
    {
        if ($value instanceof StudentEvaluationStatus) {
            return $value;
        }

        return StudentEvaluationStatus::tryFrom((string) $value) ?? StudentEvaluationStatus::ON_TRACK;
    }

    /**
     * Load university education level metadata keyed by uppercase degree_code.
     *
     * @return array<string, array{id: int, max_semesters: int}>
     */
    public function loadEducationLevelMetaByDegree(): array
    {
        if (! Schema::hasTable('ref_university_education_levels')) {
            return [];
        }

        $map = [];
        foreach (RefUniversityEducationLevel::query()->get() as $level) {
            $code = strtoupper(trim((string) $level->degree_code));
            if ($code === '') {
                continue;
            }
            $map[$code] = [
                'id' => (int) $level->getKey(),
                'max_semesters' => (int) ($level->max_study_semesters ?: 14),
            ];
        }

        return $map;
    }

    /**
     * Load curriculum_level_evaluation_rules keyed by "{curriculum_year}:{education_level_id}:{semester}".
     *
     * @return array<string, array{education_level_id: int, semester: int, min_total_credits: int, min_gpa: float}>
     */
    public function loadEvaluationRulesMap(): array
    {
        if (! Schema::hasTable('curriculum_level_evaluation_rules')) {
            return [];
        }

        $map = [];
        foreach (CurriculumLevelEvaluationRule::query()->get() as $rule) {
            $key = sprintf('%s:%d:%d', trim((string) $rule->curriculum_year), (int) $rule->education_level_id, (int) $rule->semester);
            $map[$key] = [
                'education_level_id' => (int) $rule->education_level_id,
                'semester' => (int) $rule->semester,
                'min_total_credits' => (int) $rule->min_total_credits,
                'min_gpa' => (float) $rule->min_gpa,
            ];
        }

        return $map;
    }

    /**
     * Resolve student's current semester number for evaluation period.
     */
    public function resolveStudentSemesterNumber(
        Student $student,
        ?StudentSemesterStatus $currentAkm,
        ?StudentSemesterStatus $latestAkm,
        AcademicPeriod $period,
    ): int {
        if ($currentAkm instanceof StudentSemesterStatus && (int) $currentAkm->semester_number > 0) {
            return (int) $currentAkm->semester_number;
        }

        $entryCode = trim((string) ($student->entry_period_code ?: $student->entryPeriod?->code ?: ''));
        $targetCode = trim((string) $period->code);

        if (
            preg_match('/^(\d{4})([12])/', $entryCode, $entryMatches) === 1
            && preg_match('/^(\d{4})([12])/', $targetCode, $targetMatches) === 1
        ) {
            $diff = (((int) $targetMatches[1] - (int) $entryMatches[1]) * 2)
                + ((int) $targetMatches[2] - (int) $entryMatches[2])
                + 1;

            if ($diff >= 1) {
                return $diff;
            }
        }

        if ($latestAkm instanceof StudentSemesterStatus && (int) $latestAkm->semester_number > 0) {
            return (int) $latestAkm->semester_number;
        }

        return max(1, (int) ($student->current_semester ?: 1));
    }

    /**
     * Build empty page payload before Perbarui Data has been executed.
     *
     * @return array<string, mixed>
     */
    public function emptyPagePayload(string $periodName, string $unitLabel): array
    {
        return [
            'has_data' => false,
            'period_name' => $periodName,
            'unit_label' => $unitLabel,
            'computed_at_label' => null,
            'total_students' => 0,
            'kpi' => [
                'dropout_risk' => 0,
                'not_on_time' => 0,
                'needs_attention' => 0,
                'on_track' => 0,
            ],
            'summary' => [
                'kondisi_umum' => __('academic.administrasi.student_evaluation.empty_table'),
                'saran_utama' => [],
                'copy_text' => __('academic.administrasi.student_evaluation.empty_table'),
            ],
            'rows' => [],
        ];
    }
}
