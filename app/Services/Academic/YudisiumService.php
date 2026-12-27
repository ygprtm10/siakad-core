<?php

namespace App\Services\Academic;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use App\Enums\StudentStatusCode;
use App\Filament\Academic\Resources\YudisiumEligibilities\YudisiumEligibilityResource;
use App\Models\Academic\FinalThesis;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentGradeConversion;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramCurriculumCourse;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationDocument;
use App\Models\Academic\YudisiumApplicationHistory;
use App\Models\Academic\YudisiumDecree;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Academic\YudisiumRequirement;
use App\Models\Reference\AcademicPeriod;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use UnitEnum;

/**
 * Business & view-model service for SIM Akademik Perkuliahan > Data Yudisium:
 * - Eligible / Pengajuan Yudisium (eligibility evaluation, recap, A4 print payload, registration)
 * - Validasi Pengajuan Yudisium (bulk approval/cancellation, document & identity verification)
 *
 * All helper methods are public for clean reuse across resources, pages, controllers, and future submenus.
 */
class YudisiumService
{
    /**
     * Per-request cache of mandatory course IDs keyed by "{study_program_id}:{curriculum_year}".
     *
     * @var array<string, list<int>>
     */
    private array $mandatoryCourseIdsCache = [];

    /**
     * Per-request cache of student eligibility evaluations keyed by "{student_id}:{period_id}".
     *
     * @var array<string, array<string, mixed>>
     */
    private array $evaluationCache = [];

    /**
     * Clear in-memory evaluation cache after mutations that affect registration status.
     */
    public function clearEvaluationCache(): void
    {
        $this->evaluationCache = [];
    }

    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly FinalThesisService $finalThesisService,
        public readonly AcademicClassReportService $classReportService,
        public readonly StudentTranscriptAndKhsService $transcriptService,
    ) {}

    /**
     * Canonical verification status options for applications, documents, KTP, and photo.
     *
     * @return array<string, string>
     */
    public static function verificationStatusOptions(): array
    {
        return [
            YudisiumApplication::STATUS_DRAFT => __('yudisium.verification_statuses.draft'),
            YudisiumApplication::STATUS_PENDING_VERIFICATION => __('yudisium.verification_statuses.pending_verification'),
            YudisiumApplication::STATUS_NEEDS_REVISION => __('yudisium.verification_statuses.needs_revision'),
            YudisiumApplication::STATUS_APPROVED => __('yudisium.verification_statuses.approved'),
        ];
    }

    /**
     * Resolve localized label for a verification status code.
     */
    public static function verificationStatusLabel(?string $status): string
    {
        $options = self::verificationStatusOptions();

        if ($status === null || $status === '') {
            return $options[YudisiumApplication::STATUS_DRAFT];
        }

        return $options[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Resolve semantic Filament color for a verification status code.
     */
    public static function verificationStatusColor(?string $status): string
    {
        return match ($status) {
            YudisiumApplication::STATUS_PENDING_VERIFICATION => 'info',
            YudisiumApplication::STATUS_NEEDS_REVISION => 'warning',
            YudisiumApplication::STATUS_APPROVED => 'success',
            default => 'gray',
        };
    }

    /**
     * Safely unwrap a BackedEnum, UnitEnum, or scalar without ever directly string-casting an enum.
     */
    public static function unwrapEnumValue(mixed $value, string $fallback = ''): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        if (is_scalar($value)) {
            $trimmed = trim((string) $value);

            return $trimmed !== '' ? $trimmed : $fallback;
        }

        return $fallback;
    }

    /**
     * Build hierarchical Unit Kerja filter options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default root University unit key for Unit Kerja filters.
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->finalThesisService->resolveDefaultUnitKey();
    }

    /**
     * Resolve leaf study program IDs matching a hierarchical unit key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIds(?string $unitKey): array
    {
        return $this->finalThesisService->resolveLeafStudyProgramIds($unitKey);
    }

    /**
     * Resolve human-readable unit label for a hierarchical unit key.
     */
    public function resolveUnitLabel(?string $unitKey): string
    {
        $options = $this->getUnitFilterOptions();
        $key = is_string($unitKey) ? trim($unitKey) : '';

        if ($key !== '' && isset($options[$key])) {
            return ltrim($options[$key], '— ');
        }

        $defaultKey = $this->resolveDefaultUnitKey();

        return isset($options[$defaultKey])
            ? ltrim($options[$defaultKey], '— ')
            : '-';
    }

    /**
     * Build selectable academic periods ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve default academic period ID (active first, then latest).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        return $this->studyProgramSettingService->resolveDefaultPeriodId();
    }

    /**
     * Build selectable student cohort (Angkatan) options.
     *
     * @return array<string, string>
     */
    public function getEntryPeriodOptions(): array
    {
        return $this->finalThesisService->getEntryPeriodOptions();
    }

    /**
     * Build selectable YudisiumPeriod options, optionally scoped to an academic period.
     *
     * @return array<int, string>
     */
    public function getYudisiumPeriodOptions(?int $academicPeriodId = null, bool $onlyActive = false): array
    {
        if (! Schema::hasTable('yudisium_periods')) {
            return [];
        }

        $query = YudisiumPeriod::query()
            ->with('academicPeriod')
            ->when($onlyActive, static fn (Builder $q): Builder => $q->where('is_active', true))
            ->orderByDesc('is_active')
            ->orderByDesc('registration_start_date')
            ->orderByDesc('id');

        if ($academicPeriodId !== null && $academicPeriodId > 0) {
            $scoped = (clone $query)->where('ref_academic_period_id', $academicPeriodId)->get();
            if ($scoped->isNotEmpty()) {
                return $scoped
                    ->mapWithKeys(static fn (YudisiumPeriod $period): array => [
                        (int) $period->getKey() => $period->display_label,
                    ])
                    ->all();
            }
        }

        return $query->get()
            ->mapWithKeys(static fn (YudisiumPeriod $period): array => [
                (int) $period->getKey() => $period->display_label,
            ])
            ->all();
    }

    /**
     * Resolve the reference YudisiumPeriod for a selected academic period (for threshold checks).
     */
    public function resolveReferenceYudisiumPeriod(?int $academicPeriodId = null): ?YudisiumPeriod
    {
        if (! Schema::hasTable('yudisium_periods')) {
            return null;
        }

        if ($academicPeriodId !== null && $academicPeriodId > 0) {
            $matched = YudisiumPeriod::query()
                ->with('academicPeriod')
                ->where('ref_academic_period_id', $academicPeriodId)
                ->orderByDesc('is_active')
                ->orderByDesc('id')
                ->first();

            if ($matched instanceof YudisiumPeriod) {
                return $matched;
            }
        }

        return YudisiumPeriod::query()
            ->with('academicPeriod')
            ->orderByDesc('is_active')
            ->orderByDesc('registration_start_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Evaluate a student's real yudisium eligibility metrics against the target (or default) yudisium period.
     *
     * @return array{
     *     is_eligible: bool,
     *     study_duration_label: string,
     *     passed_credits: int,
     *     ipk_passed: float,
     *     ipk_formatted: string,
     *     thesis_code: string,
     *     thesis_status: string,
     *     thesis_color: string,
     *     remaining_mandatory_courses: int,
     *     is_bill_free: bool,
     *     is_registered: bool,
     *     registered_period_code: ?string,
     *     reasons: list<string>,
     *     min_credits_required: int,
     *     min_ipk_required: float
     * }
     */
    public function evaluateStudentEligibility(Student $student, ?YudisiumPeriod $period = null): array
    {
        $cacheKey = sprintf('%d:%d', (int) $student->getKey(), (int) ($period?->getKey() ?? 0));

        if (isset($this->evaluationCache[$cacheKey])) {
            return $this->evaluationCache[$cacheKey];
        }

        $latestAkm = $student->resolveLatestSemesterStatus();
        $semesters = max(
            1,
            (int) ($latestAkm?->semester_number ?? 0),
            (int) ($student->current_semester ?? 1),
        );

        $studyDurationLabel = $this->formatStudyDuration($student, $semesters);

        // Passed credits from latest AKM (passed_credits -> total_credits -> student.total_credits)
        $passedCredits = 0;
        if ($latestAkm instanceof StudentSemesterStatus) {
            if ((int) $latestAkm->passed_credits > 0) {
                $passedCredits = (int) $latestAkm->passed_credits;
            } elseif ((int) $latestAkm->total_credits > 0) {
                $passedCredits = (int) $latestAkm->total_credits;
            }
        }
        if ($passedCredits === 0 && (int) ($student->total_credits ?? 0) > 0) {
            $passedCredits = (int) $student->total_credits;
        }

        // IPK Lulus from latest AKM (passed_ipk -> ipk -> total_ipk -> student.gpa)
        $ipkPassed = 0.0;
        if ($latestAkm instanceof StudentSemesterStatus) {
            if ((float) $latestAkm->passed_ipk > 0) {
                $ipkPassed = (float) $latestAkm->passed_ipk;
            } elseif ((float) $latestAkm->ipk > 0) {
                $ipkPassed = (float) $latestAkm->ipk;
            } elseif ((float) $latestAkm->total_ipk > 0) {
                $ipkPassed = (float) $latestAkm->total_ipk;
            }
        }
        if ($ipkPassed <= 0.0 && (float) ($student->gpa ?? 0) > 0) {
            $ipkPassed = (float) $student->gpa;
        }
        $ipkPassed = round($ipkPassed, 2);
        $ipkFormatted = number_format($ipkPassed, 2, ',', '.');

        // Final thesis completion state
        $theses = $student->relationLoaded('finalTheses')
            ? $student->finalTheses
            : (Schema::hasTable('final_theses')
                ? FinalThesis::query()->where('student_id', $student->getKey())->get()
                : collect());

        $hasCompletedThesis = $theses->contains(
            static fn (FinalThesis $thesis): bool => (string) $thesis->status === FinalThesis::STATUS_COMPLETED,
        );
        $hasActiveThesis = $theses->contains(
            static fn (FinalThesis $thesis): bool => (string) $thesis->status === FinalThesis::STATUS_ACTIVE,
        );

        if ($hasCompletedThesis) {
            $thesisCode = 'completed';
            $thesisStatus = __('yudisium.thesis_statuses.completed');
            $thesisColor = 'success';
        } elseif ($hasActiveThesis) {
            $thesisCode = 'in_progress';
            $thesisStatus = __('yudisium.thesis_statuses.in_progress');
            $thesisColor = 'warning';
        } else {
            $thesisCode = 'not_taken';
            $thesisStatus = __('yudisium.thesis_statuses.not_taken');
            $thesisColor = 'danger';
        }

        // Unpaid bills check (StudentBill)
        $isBillFree = true;
        if (Schema::hasTable('student_bills')) {
            if ($student->relationLoaded('studentBills')) {
                $isBillFree = ! $student->studentBills->contains(
                    static fn (StudentBill $bill): bool => ! (bool) $bill->is_paid,
                );
            } else {
                $isBillFree = ! StudentBill::query()
                    ->where('student_id', $student->getKey())
                    ->where('is_paid', false)
                    ->exists();
            }
        }

        $minCredits = (int) ($period?->min_passed_credits
            ?? $student->studyProgram?->min_graduation_credits
            ?? 144);
        $minIpk = (float) ($period?->min_ipk ?? 3.00);

        $remainingMandatory = $this->countRemainingMandatoryCourses($student, $passedCredits, $minCredits);

        // Yudisium application / participant registration status
        $applications = $student->relationLoaded('yudisiumApplications')
            ? $student->yudisiumApplications
            : (Schema::hasTable('yudisium_applications')
                ? YudisiumApplication::query()
                    ->with('yudisiumPeriod')
                    ->where('student_id', $student->getKey())
                    ->orderByDesc('id')
                    ->get()
                : collect());

        /** @var YudisiumApplication|null $matchedApplication */
        $matchedApplication = $period instanceof YudisiumPeriod
            ? $applications->firstWhere('yudisium_period_id', (int) $period->getKey())
            : $applications->first();

        $isRegistered = $matchedApplication instanceof YudisiumApplication;
        $registeredPeriodCode = $matchedApplication?->yudisiumPeriod?->code
            ?? $matchedApplication?->yudisiumPeriod?->name;

        $isEligible = $passedCredits >= $minCredits
            && $ipkPassed >= $minIpk
            && $thesisCode === 'completed'
            && $isBillFree
            && $remainingMandatory === 0;

        $reasons = [];

        if ($isRegistered && filled($registeredPeriodCode)) {
            $reasons[] = __('yudisium.eligibility_reasons.registered_participant', [
                'period' => (string) $registeredPeriodCode,
            ]);
        }

        if (! $isEligible) {
            if (! $isBillFree) {
                $reasons[] = __('yudisium.eligibility_reasons.unpaid_bills');
            }

            if ($thesisCode === 'not_taken') {
                $reasons[] = __('yudisium.eligibility_reasons.thesis_not_taken');
            } elseif ($thesisCode === 'in_progress') {
                $reasons[] = __('yudisium.eligibility_reasons.thesis_in_progress');
            }

            if ($ipkPassed < $minIpk) {
                $reasons[] = __('yudisium.eligibility_reasons.min_ipk', [
                    'ipk' => number_format($minIpk, 2, ',', '.'),
                ]);
            }

            if ($passedCredits < $minCredits) {
                $reasons[] = __('yudisium.eligibility_reasons.min_credits', [
                    'credits' => $minCredits,
                ]);
            }

            if ($remainingMandatory > 0) {
                $reasons[] = __('yudisium.eligibility_reasons.remaining_mandatory', [
                    'count' => $remainingMandatory,
                ]);
            }
        }

        if ($reasons === []) {
            $reasons[] = __('yudisium.eligibility_reasons.all_met');
        }

        return $this->evaluationCache[$cacheKey] = [
            'is_eligible' => $isEligible,
            'study_duration_label' => $studyDurationLabel,
            'passed_credits' => $passedCredits,
            'ipk_passed' => $ipkPassed,
            'ipk_formatted' => $ipkFormatted,
            'thesis_code' => $thesisCode,
            'thesis_status' => $thesisStatus,
            'thesis_color' => $thesisColor,
            'remaining_mandatory_courses' => $remainingMandatory,
            'is_bill_free' => $isBillFree,
            'is_registered' => $isRegistered,
            'registered_period_code' => filled($registeredPeriodCode) ? (string) $registeredPeriodCode : null,
            'reasons' => $reasons,
            'min_credits_required' => $minCredits,
            'min_ipk_required' => $minIpk,
        ];
    }

    /**
     * Build a base Student Eloquent query with all relations needed for zero-N+1 eligibility evaluation
     * and apply standard Eligible Yudisium filters (unit, entry_period, participant_status, search).
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Student>
     */
    public function buildEligibilityBaseQuery(array $filters = []): Builder
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->with([
                'studyProgram',
                'entryPeriod',
                'semesterStatuses.academicPeriod',
                'finalTheses',
                'studentBills',
                'yudisiumApplications.yudisiumPeriod',
                'enrollments.lectureClass.course',
                'gradeConversions.course',
            ]);

        $unitKey = is_string($filters['unit'] ?? null) ? trim($filters['unit']) : '';
        if ($unitKey !== '') {
            $programIds = $this->resolveLeafStudyProgramIds($unitKey);
            if ($programIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('study_program_id', $programIds);
            }
        }

        $entryPeriod = is_string($filters['entry_period'] ?? null) ? trim($filters['entry_period']) : '';
        if ($entryPeriod !== '') {
            $this->finalThesisService->applyEntryPeriodFilter($query, [$entryPeriod]);
        }

        $participantStatus = is_string($filters['participant_status'] ?? null) ? trim($filters['participant_status']) : '';
        if ($participantStatus === 'registered') {
            $query->whereHas('yudisiumApplications');
        } elseif ($participantStatus === 'unregistered') {
            $query->whereDoesntHave('yudisiumApplications');
        }

        $search = is_string($filters['search'] ?? null) ? trim($filters['search']) : '';
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('full_name', 'like', $like)
                    ->orWhere('nim', 'like', $like);
            });
        }

        return $query;
    }

    /**
     * Resolve student IDs matching a specific eligibility filter ('eligible' or 'ineligible')
     * so Filament table pagination stays accurate on both SQLite and MySQL.
     *
     * @param  Builder<Student>  $baseQuery
     * @return list<int>
     */
    public function resolveStudentIdsByEligibility(
        Builder $baseQuery,
        string $eligibilityStatus,
        ?int $academicPeriodId = null,
    ): array {
        $period = $this->resolveReferenceYudisiumPeriod($academicPeriodId);
        $wantEligible = $eligibilityStatus === 'eligible';

        $matchingIds = [];

        /** @var Collection<int, Student> $students */
        $students = (clone $baseQuery)->get();

        foreach ($students as $student) {
            $evaluation = $this->evaluateStudentEligibility($student, $period);
            if ($evaluation['is_eligible'] === $wantEligible) {
                $matchingIds[] = (int) $student->getKey();
            }
        }

        return $matchingIds;
    }

    /**
     * Build grouped recapitulation of eligible students matching active filters by (Program Studi, Angkatan).
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     rows: list<array{study_program_label: string, entry_period_code: string, eligible_count: int}>,
     *     total_eligible: int
     * }
     */
    public function buildEligibilityRecapitulation(array $filters = []): array
    {
        $academicPeriodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : $this->resolveDefaultAcademicPeriodId();

        $period = $this->resolveReferenceYudisiumPeriod($academicPeriodId);

        /** @var Collection<int, Student> $students */
        $students = $this->buildEligibilityBaseQuery($filters)
            ->orderBy('study_program_id')
            ->orderByDesc('entry_period_code')
            ->get();

        $eligibilityFilter = is_string($filters['eligibility_status'] ?? null)
            ? trim($filters['eligibility_status'])
            : '';

        $grouped = [];
        $totalEligible = 0;

        foreach ($students as $student) {
            $evaluation = $this->evaluateStudentEligibility($student, $period);

            if ($eligibilityFilter === 'ineligible' || ! $evaluation['is_eligible']) {
                continue;
            }

            $programLabel = (string) ($student->studyProgram?->formatted_name ?? '-');
            $entryCode = $this->formatStudentCohortLabel($student);
            $groupKey = $programLabel.'||'.$entryCode;

            if (! isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'study_program_label' => $programLabel,
                    'entry_period_code' => $entryCode,
                    'eligible_count' => 0,
                ];
            }

            $grouped[$groupKey]['eligible_count']++;
            $totalEligible++;
        }

        $rows = array_values($grouped);
        usort($rows, static function (array $a, array $b): int {
            $cmp = strcmp($a['study_program_label'], $b['study_program_label']);

            return $cmp !== 0 ? $cmp : strcmp($b['entry_period_code'], $a['entry_period_code']);
        });

        return [
            'rows' => $rows,
            'total_eligible' => $totalEligible,
        ];
    }

    /**
     * Build complete logic-free view-model for printable A4 MAHASISWA ELIGIBLE YUDISIUM report.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildEligiblePrintData(array $filters = []): array
    {
        $academicPeriodId = is_numeric($filters['academic_period_id'] ?? null)
            ? (int) $filters['academic_period_id']
            : $this->resolveDefaultAcademicPeriodId();

        $academicPeriod = $academicPeriodId !== null
            ? AcademicPeriod::query()->find($academicPeriodId)
            : null;

        $yudisiumPeriod = $this->resolveReferenceYudisiumPeriod($academicPeriodId);
        $eligibilityFilter = is_string($filters['eligibility_status'] ?? null)
            ? trim($filters['eligibility_status'])
            : '';
        $participantFilter = is_string($filters['participant_status'] ?? null)
            ? trim($filters['participant_status'])
            : '';
        $entryPeriod = is_string($filters['entry_period'] ?? null)
            ? trim($filters['entry_period'])
            : '';
        $unitKey = is_string($filters['unit'] ?? null)
            ? trim($filters['unit'])
            : $this->resolveDefaultUnitKey();

        /** @var Collection<int, Student> $students */
        $students = $this->buildEligibilityBaseQuery([
            'unit' => $unitKey,
            'entry_period' => $entryPeriod,
            'participant_status' => $participantFilter,
            'search' => $filters['search'] ?? null,
        ])
            ->orderBy('nim')
            ->get();

        $rows = [];
        $no = 1;

        foreach ($students as $student) {
            $eval = $this->evaluateStudentEligibility($student, $yudisiumPeriod);

            if ($eligibilityFilter === 'eligible' && ! $eval['is_eligible']) {
                continue;
            }
            if ($eligibilityFilter === 'ineligible' && $eval['is_eligible']) {
                continue;
            }

            $rows[] = [
                'no' => $no++,
                'nim' => (string) $student->nim,
                'student_name' => (string) $student->full_name,
                'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
                'study_duration' => $eval['study_duration_label'],
                'passed_credits' => $eval['passed_credits'],
                'ipk_formatted' => $eval['ipk_formatted'],
                'thesis_status' => $eval['thesis_status'],
                'remaining_mandatory' => $eval['remaining_mandatory_courses'],
                'is_bill_free' => $eval['is_bill_free'],
                'bill_free_label' => $eval['is_bill_free']
                    ? __('yudisium.eligibility.report.bill_free_yes')
                    : __('yudisium.eligibility.report.bill_free_no'),
                'is_eligible' => $eval['is_eligible'],
                'status_label' => $eval['is_eligible']
                    ? __('yudisium.eligibility_badges.eligible')
                    : __('yudisium.eligibility_badges.ineligible'),
                'reasons' => $eval['reasons'],
            ];
        }

        $entryOptions = $this->getEntryPeriodOptions();

        return [
            'title' => __('yudisium.eligibility.report.title'),
            'orientation' => 'landscape',
            'use_kop' => true,
            'kop' => $this->classReportService->buildKopHeader(),
            'back_url' => YudisiumEligibilityResource::getUrl('index', panel: 'academic'),
            'meta' => [
                'academic_period' => (string) ($academicPeriod?->name ?? '-'),
                'unit' => $this->resolveUnitLabel($unitKey),
                'entry_period' => ($entryPeriod !== '' && isset($entryOptions[$entryPeriod]))
                    ? $entryOptions[$entryPeriod]
                    : __('yudisium.eligibility.filters.all_entry_periods'),
                'eligibility_status' => match ($eligibilityFilter) {
                    'eligible' => __('yudisium.eligibility.filters.eligible'),
                    'ineligible' => __('yudisium.eligibility.filters.ineligible'),
                    default => __('yudisium.eligibility.filters.all_eligibility_statuses'),
                },
                'participant_status' => match ($participantFilter) {
                    'registered' => __('yudisium.eligibility.filters.registered'),
                    'unregistered' => __('yudisium.eligibility.filters.unregistered'),
                    default => __('yudisium.eligibility.filters.all_participant_statuses'),
                },
            ],
            'rows' => $rows,
        ];
    }

    /**
     * Build selectable YudisiumPeriod rows & Radio options/descriptions for the single "+" registration modal.
     *
     * @return array{
     *     periods: list<array{
     *         id: int,
     *         name: string,
     *         code: string,
     *         is_ongoing: bool,
     *         status_label: string,
     *         start_date_formatted: string,
     *         end_date_formatted: string,
     *         is_eligible: bool,
     *         eligibility_label: string,
     *         is_registered: bool
     *     }>,
     *     radio_options: array<int, string>,
     *     radio_descriptions: array<int, string>,
     *     default_period_id: ?int
     * }
     */
    public function buildStudentPeriodSelectionData(Student $student): array
    {
        if (! Schema::hasTable('yudisium_periods')) {
            return [
                'periods' => [],
                'radio_options' => [],
                'radio_descriptions' => [],
                'default_period_id' => null,
            ];
        }

        $periods = YudisiumPeriod::query()
            ->with('academicPeriod')
            ->orderByDesc('is_active')
            ->orderByDesc('registration_start_date')
            ->orderByDesc('id')
            ->get();

        $rows = [];
        $radioOptions = [];
        $radioDescriptions = [];
        $defaultPeriodId = null;

        foreach ($periods as $period) {
            $eval = $this->evaluateStudentEligibility($student, $period);
            $isOngoing = $period->isOngoing();
            $statusLabel = $isOngoing
                ? __('yudisium.period_statuses.ongoing')
                : __('yudisium.period_statuses.elapsed');
            $startFormatted = AcademicPeriod::formatLocalizedDate($period->registration_start_date) ?? '-';
            $endFormatted = AcademicPeriod::formatLocalizedDate($period->registration_end_date) ?? '-';
            $eligibilityLabel = $eval['is_eligible']
                ? __('yudisium.eligibility_badges.eligible')
                : __('yudisium.eligibility_badges.ineligible');

            $periodId = (int) $period->getKey();
            if ($defaultPeriodId === null && $isOngoing) {
                $defaultPeriodId = $periodId;
            }

            $rows[] = [
                'id' => $periodId,
                'name' => (string) $period->name,
                'code' => (string) $period->code,
                'is_ongoing' => $isOngoing,
                'status_label' => $statusLabel,
                'start_date_formatted' => $startFormatted,
                'end_date_formatted' => $endFormatted,
                'is_eligible' => $eval['is_eligible'],
                'eligibility_label' => $eligibilityLabel,
                'is_registered' => $eval['is_registered'],
            ];

            $radioOptions[$periodId] = sprintf('%s (%s)', $period->name, $statusLabel);
            $radioDescriptions[$periodId] = sprintf(
                '%s – %s | %s',
                $startFormatted,
                $endFormatted,
                $eligibilityLabel,
            );
        }

        if ($defaultPeriodId === null && $rows !== []) {
            $defaultPeriodId = $rows[0]['id'];
        }

        return [
            'periods' => $rows,
            'radio_options' => $radioOptions,
            'radio_descriptions' => $radioDescriptions,
            'default_period_id' => $defaultPeriodId,
        ];
    }

    /**
     * Create or fetch a student's YudisiumApplication for the chosen period and seed
     * all active YudisiumRequirement document rows atomically.
     */
    public function createOrUpdateApplication(Student $student, int $yudisiumPeriodId): YudisiumApplication
    {
        /** @var YudisiumPeriod $period */
        $period = YudisiumPeriod::query()->findOrFail($yudisiumPeriodId);
        $evaluation = $this->evaluateStudentEligibility($student, $period);

        return DB::transaction(function () use ($student, $period, $evaluation): YudisiumApplication {
            /** @var YudisiumApplication $application */
            $application = YudisiumApplication::query()->firstOrCreate(
                [
                    'student_id' => (int) $student->getKey(),
                    'yudisium_period_id' => (int) $period->getKey(),
                ],
                [
                    'verification_status' => YudisiumApplication::STATUS_DRAFT,
                    'is_participant' => false,
                    'is_eligible_snapshot' => (bool) $evaluation['is_eligible'],
                    'registered_at' => now(),
                ],
            );

            $this->ensureApplicationDocumentsSeeded($application);
            $this->clearEvaluationCache();

            return $application->fresh(['student', 'yudisiumPeriod', 'documents.requirement']) ?? $application;
        });
    }

    /**
     * Bulk register selected students into a target YudisiumPeriod inside a single transaction,
     * skipping students who already have an application for that period.
     *
     * @param  Collection<int, Student>  $students
     * @return array{created: int, skipped: int}
     */
    public function bulkCreateApplications(Collection $students, int $yudisiumPeriodId): array
    {
        /** @var YudisiumPeriod $period */
        $period = YudisiumPeriod::query()->findOrFail($yudisiumPeriodId);

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($students, $period, &$created, &$skipped): void {
            $studentIds = $students
                ->map(static fn (Student $s): int => (int) $s->getKey())
                ->unique()
                ->values()
                ->all();

            $existingStudentIds = YudisiumApplication::query()
                ->where('yudisium_period_id', (int) $period->getKey())
                ->whereIn('student_id', $studentIds)
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $existingLookup = array_flip($existingStudentIds);

            foreach ($students as $student) {
                $studentId = (int) $student->getKey();
                if (isset($existingLookup[$studentId])) {
                    $skipped++;

                    continue;
                }

                $evaluation = $this->evaluateStudentEligibility($student, $period);

                $application = YudisiumApplication::query()->create([
                    'student_id' => $studentId,
                    'yudisium_period_id' => (int) $period->getKey(),
                    'verification_status' => YudisiumApplication::STATUS_DRAFT,
                    'is_participant' => false,
                    'is_eligible_snapshot' => (bool) $evaluation['is_eligible'],
                    'registered_at' => now(),
                ]);

                $this->ensureApplicationDocumentsSeeded($application);
                $existingLookup[$studentId] = true;
                $created++;
            }
            $this->clearEvaluationCache();
        });

        return [
            'created' => $created,
            'skipped' => $skipped,
        ];
    }

    /**
     * Bulk approve selected yudisium applications and mark them as participants.
     *
     * @param  Collection<int, YudisiumApplication>  $applications
     */
    public function bulkApproveApplications(Collection $applications, ?int $userId): int
    {
        if ($applications->isEmpty()) {
            return 0;
        }

        $count = 0;

        DB::transaction(function () use ($applications, $userId, &$count): void {
            $now = now();

            foreach ($applications as $application) {
                $application->update([
                    'verification_status' => YudisiumApplication::STATUS_APPROVED,
                    'is_participant' => true,
                    'approved_at' => $now,
                    'approved_by' => $userId,
                ]);
                $count++;
            }
        });

        return $count;
    }

    /**
     * Bulk revert approval on selected yudisium applications.
     *
     * @param  Collection<int, YudisiumApplication>  $applications
     */
    public function bulkCancelApproval(Collection $applications): int
    {
        if ($applications->isEmpty()) {
            return 0;
        }

        $count = 0;

        DB::transaction(function () use ($applications, &$count): void {
            foreach ($applications as $application) {
                $application->update([
                    'verification_status' => YudisiumApplication::STATUS_PENDING_VERIFICATION,
                    'is_participant' => false,
                    'approved_at' => null,
                    'approved_by' => null,
                ]);
                $count++;
            }
        });

        return $count;
    }

    /**
     * Ensure every active YudisiumRequirement has a corresponding document row for this application.
     */
    public function ensureApplicationDocumentsSeeded(YudisiumApplication $application): void
    {
        if (! Schema::hasTable('yudisium_requirements') || ! Schema::hasTable('yudisium_application_documents')) {
            return;
        }

        $application->loadMissing(['student', 'yudisiumPeriod']);
        $academicPeriodId = (int) ($application->yudisiumPeriod?->ref_academic_period_id ?? 0);
        $studyProgramId = (int) ($application->student?->study_program_id ?? 0);

        if ($academicPeriodId > 0 && $studyProgramId > 0 && Schema::hasTable('yudisium_period_requirements')) {
            $activeRequirements = app(YudisiumRequirementService::class)
                ->resolveEffectiveRequirementsForStudent($academicPeriodId, $studyProgramId)
                ->filter(static fn (YudisiumRequirement $req): bool => ! (bool) $req->is_system_default)
                ->values();
        } else {
            $activeRequirements = YudisiumRequirement::query()
                ->where('is_active', true)
                ->when(
                    Schema::hasColumn('yudisium_requirements', 'is_system_default'),
                    static fn (Builder $q): Builder => $q->where('is_system_default', false),
                )
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();
        }

        $existingRequirementIds = YudisiumApplicationDocument::query()
            ->where('yudisium_application_id', (int) $application->getKey())
            ->pluck('yudisium_requirement_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $existingLookup = array_flip($existingRequirementIds);

        foreach ($activeRequirements as $requirement) {
            $reqId = (int) $requirement->getKey();
            if (isset($existingLookup[$reqId])) {
                continue;
            }

            YudisiumApplicationDocument::query()->create([
                'yudisium_application_id' => (int) $application->getKey(),
                'yudisium_requirement_id' => $reqId,
                'verification_status' => YudisiumApplication::STATUS_DRAFT,
            ]);
        }
    }

    /**
     * Build complete logic-free view-model for Detail Berkas Pengajuan Yudisium (ViewYudisiumApplication).
     *
     * @return array<string, mixed>
     */
    public function buildApplicationDetailViewData(YudisiumApplication $application): array
    {
        $this->ensureApplicationDocumentsSeeded($application);

        $application->load([
            'student.studyProgram',
            'student.entryPeriod',
            'student.semesterStatuses.academicPeriod',
            'student.finalTheses',
            'student.studentBills',
            'student.yudisiumApplications.yudisiumPeriod',
            'yudisiumPeriod.academicPeriod',
            'approvedByUser',
            'documents.requirement',
        ]);

        /** @var Student|null $student */
        $student = $application->student;
        $evaluation = $student instanceof Student
            ? $this->evaluateStudentEligibility($student, $application->yudisiumPeriod)
            : null;

        $genderLabel = '-';
        if ($student instanceof Student) {
            if ($student->gender instanceof Gender) {
                $genderLabel = $student->gender->getLabel();
            } else {
                $rawGender = self::unwrapEnumValue($student->gender);
                $genderLabel = match (strtoupper($rawGender)) {
                    'M', 'L' => Gender::Male->getLabel(),
                    'F', 'P' => Gender::Female->getLabel(),
                    default => '-',
                };
            }
        }

        $birthPlaceDate = '-';
        if ($student instanceof Student) {
            $place = trim((string) ($student->birth_place ?? ''));
            $date = AcademicPeriod::formatLocalizedDate($student->birth_date, true) ?? '';
            if ($place !== '' && $date !== '') {
                $birthPlaceDate = $place.', '.$date;
            } elseif ($place !== '') {
                $birthPlaceDate = $place;
            } elseif ($date !== '') {
                $birthPlaceDate = $date;
            }
        }

        $studentStatusLabel = '-';
        if ($student instanceof Student) {
            if ($student->status_code instanceof StudentStatusCode) {
                $studentStatusLabel = $student->status_code->getLabel();
            } elseif ($student->status instanceof StudentStatus) {
                $studentStatusLabel = $student->status->getLabel();
            } else {
                $rawStatus = self::unwrapEnumValue($student->status_code ?: $student->status);
                $studentStatusLabel = $rawStatus !== '' ? $rawStatus : '-';
            }
        }

        $documents = $application->documents
            ->sortBy(static fn (YudisiumApplicationDocument $doc): string => sprintf(
                '%05d-%010d',
                (int) ($doc->requirement?->sort_order ?? 99999),
                (int) $doc->getKey(),
            ))
            ->values();

        $documentRows = [];
        $no = 1;

        foreach ($documents as $doc) {
            $fileUrl = $this->resolvePublicFileUrl($doc->file_path);

            $documentRows[] = [
                'id' => (int) $doc->getKey(),
                'no' => $no++,
                'requirement_name' => (string) ($doc->requirement?->name ?? '-'),
                'is_required' => (bool) ($doc->requirement?->is_required ?? true),
                'has_file' => filled($doc->file_path),
                'file_path' => $doc->file_path,
                'file_url' => $fileUrl,
                'file_name' => filled($doc->original_filename)
                    ? (string) $doc->original_filename
                    : (filled($doc->file_path) ? basename((string) $doc->file_path) : null),
                'updated_at_label' => $this->formatTimestampLabel($doc->file_updated_at),
                'verification_status' => (string) ($doc->verification_status ?: YudisiumApplication::STATUS_DRAFT),
                'revision_notes' => (string) ($doc->revision_notes ?? ''),
            ];
        }

        $isEligibleNow = $evaluation !== null
            ? (bool) $evaluation['is_eligible']
            : (bool) $application->is_eligible_snapshot;

        return [
            'is_participant' => (bool) $application->is_participant,
            'summary_left' => [
                [
                    'label' => __('yudisium.detail.summary_fields.student_name'),
                    'value' => (string) ($student?->full_name ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.nim'),
                    'value' => (string) ($student?->nim ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.nik'),
                    'value' => (string) ($student?->nik ?: ($student?->national_id_number ?: '-')),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.gender'),
                    'value' => $genderLabel,
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.birth_place_date'),
                    'value' => $birthPlaceDate,
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.student_status'),
                    'value' => $studentStatusLabel,
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.entry_period'),
                    'value' => $student instanceof Student ? $this->formatStudentCohortLabel($student) : '-',
                    'badge' => null,
                ],
            ],
            'summary_right' => [
                [
                    'label' => __('yudisium.detail.summary_fields.study_program'),
                    'value' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.yudisium_period'),
                    'value' => (string) ($application->yudisiumPeriod?->display_label ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.registered_at'),
                    'value' => $this->formatDateTime($application->registered_at),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.eligibility_status'),
                    'value' => $isEligibleNow
                        ? __('yudisium.eligibility_badges.eligible')
                        : __('yudisium.eligibility_badges.ineligible'),
                    'badge' => $isEligibleNow ? 'success' : 'danger',
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.application_status'),
                    'value' => self::verificationStatusLabel((string) $application->verification_status),
                    'badge' => self::verificationStatusColor((string) $application->verification_status),
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.is_participant'),
                    'value' => $application->is_participant
                        ? __('yudisium.detail.yes')
                        : __('yudisium.detail.no'),
                    'badge' => $application->is_participant ? 'success' : 'gray',
                ],
                [
                    'label' => __('yudisium.detail.summary_fields.approved_at'),
                    'value' => $this->formatDateTime($application->approved_at),
                    'badge' => null,
                ],
            ],
            'documents' => $documentRows,
            'identity' => [
                'ktp' => [
                    'has_file' => filled($application->ktp_file_path),
                    'file_path' => $application->ktp_file_path,
                    'file_url' => $this->resolvePublicFileUrl($application->ktp_file_path),
                    'file_name' => filled($application->ktp_file_path) ? basename((string) $application->ktp_file_path) : null,
                    'verification_status' => (string) ($application->ktp_verification_status ?: YudisiumApplication::STATUS_DRAFT),
                    'updated_at_label' => $this->formatTimestampLabel($application->ktp_updated_at),
                ],
                'photo' => [
                    'has_file' => filled($application->photo_file_path),
                    'file_path' => $application->photo_file_path,
                    'file_url' => $this->resolvePublicFileUrl($application->photo_file_path),
                    'file_name' => filled($application->photo_file_path) ? basename((string) $application->photo_file_path) : null,
                    'verification_status' => (string) ($application->photo_verification_status ?: YudisiumApplication::STATUS_DRAFT),
                    'updated_at_label' => $this->formatTimestampLabel($application->photo_updated_at),
                ],
            ],
        ];
    }

    /**
     * Atomically save per-document verification statuses & revision notes, KTP/Photo statuses,
     * and recompute overall YudisiumApplication verification status & participant flag.
     *
     * @param  array<int|string, array{verification_status?: string, revision_notes?: ?string}>  $documentsState
     * @param  array{ktp_verification_status?: string, photo_verification_status?: string}  $identityState
     */
    public function saveApplicationVerification(
        YudisiumApplication $application,
        array $documentsState,
        array $identityState,
        ?int $userId,
    ): YudisiumApplication {
        $allowedStatuses = array_keys(self::verificationStatusOptions());

        return DB::transaction(function () use ($application, $documentsState, $identityState, $userId, $allowedStatuses): YudisiumApplication {
            $documents = YudisiumApplicationDocument::query()
                ->with('requirement')
                ->where('yudisium_application_id', (int) $application->getKey())
                ->get();

            foreach ($documents as $doc) {
                $docId = (int) $doc->getKey();
                $itemState = $documentsState[$docId] ?? $documentsState[(string) $docId] ?? null;

                if (! is_array($itemState)) {
                    continue;
                }

                $status = (string) ($itemState['verification_status'] ?? $doc->verification_status);
                if (! in_array($status, $allowedStatuses, true)) {
                    $status = YudisiumApplication::STATUS_DRAFT;
                }

                $notes = isset($itemState['revision_notes'])
                    ? trim((string) $itemState['revision_notes'])
                    : null;

                $doc->update([
                    'verification_status' => $status,
                    'revision_notes' => $notes !== '' ? $notes : null,
                ]);
            }

            $ktpStatus = (string) ($identityState['ktp_verification_status'] ?? $application->ktp_verification_status);
            if (! in_array($ktpStatus, $allowedStatuses, true)) {
                $ktpStatus = YudisiumApplication::STATUS_DRAFT;
            }

            $photoStatus = (string) ($identityState['photo_verification_status'] ?? $application->photo_verification_status);
            if (! in_array($photoStatus, $allowedStatuses, true)) {
                $photoStatus = YudisiumApplication::STATUS_DRAFT;
            }

            $freshDocuments = YudisiumApplicationDocument::query()
                ->with('requirement')
                ->where('yudisium_application_id', (int) $application->getKey())
                ->get();

            $requiredStatuses = [];
            $allStatuses = [$ktpStatus, $photoStatus];
            $hasUploadedPending = false;

            foreach ($freshDocuments as $doc) {
                $docStatus = (string) $doc->verification_status;
                $allStatuses[] = $docStatus;

                if ((bool) ($doc->requirement?->is_required ?? true)) {
                    $requiredStatuses[] = $docStatus;
                }

                if ($docStatus === YudisiumApplication::STATUS_PENDING_VERIFICATION) {
                    $hasUploadedPending = true;
                }
            }

            if (
                $ktpStatus === YudisiumApplication::STATUS_PENDING_VERIFICATION
                || $photoStatus === YudisiumApplication::STATUS_PENDING_VERIFICATION
            ) {
                $hasUploadedPending = true;
            }

            $requiredStatuses[] = $ktpStatus;
            $requiredStatuses[] = $photoStatus;

            $overallStatus = YudisiumApplication::STATUS_DRAFT;
            $isParticipant = (bool) $application->is_participant;
            $approvedAt = $application->approved_at;
            $approvedBy = $application->approved_by;

            if (in_array(YudisiumApplication::STATUS_NEEDS_REVISION, $allStatuses, true)) {
                $overallStatus = YudisiumApplication::STATUS_NEEDS_REVISION;
            } elseif (
                $requiredStatuses !== []
                && collect($requiredStatuses)->every(
                    static fn (string $s): bool => $s === YudisiumApplication::STATUS_APPROVED,
                )
            ) {
                $overallStatus = YudisiumApplication::STATUS_APPROVED;
                $isParticipant = true;
                $approvedAt = $approvedAt ?? now();
                $approvedBy = $approvedBy ?? $userId;
            } elseif ($hasUploadedPending) {
                $overallStatus = YudisiumApplication::STATUS_PENDING_VERIFICATION;
            } else {
                $overallStatus = YudisiumApplication::STATUS_DRAFT;
            }

            $application->update([
                'ktp_verification_status' => $ktpStatus,
                'photo_verification_status' => $photoStatus,
                'verification_status' => $overallStatus,
                'is_participant' => $isParticipant,
                'approved_at' => $approvedAt,
                'approved_by' => $approvedBy,
            ]);

            return $application->fresh(['documents.requirement']) ?? $application;
        });
    }

    /**
     * Replace or delete a per-requirement uploaded file on the public disk and stamp file_updated_at.
     */
    public function updateDocumentFile(
        YudisiumApplicationDocument $doc,
        ?string $filePath,
        ?string $originalName = null,
    ): void {
        $normalizedNew = filled($filePath) ? ltrim(str_replace('\\', '/', (string) $filePath), '/') : null;
        $oldPath = filled($doc->file_path) ? ltrim(str_replace('\\', '/', (string) $doc->file_path), '/') : null;

        DB::transaction(static function () use ($doc, $normalizedNew, $originalName, $oldPath): void {
            if ($oldPath !== null && $oldPath !== $normalizedNew && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $doc->update([
                'file_path' => $normalizedNew,
                'original_filename' => $normalizedNew !== null
                    ? (filled($originalName) ? trim((string) $originalName) : basename($normalizedNew))
                    : null,
                'file_updated_at' => now(),
            ]);
        });
    }

    /**
     * Replace or delete KTP ('ktp') or Passport Photo ('photo') on the public disk and stamp *_updated_at.
     */
    public function updateIdentityFile(YudisiumApplication $app, string $type, ?string $filePath): void
    {
        if (! in_array($type, ['ktp', 'photo'], true)) {
            throw new InvalidArgumentException(sprintf('Unsupported identity document type [%s].', $type));
        }

        $pathColumn = $type === 'ktp' ? 'ktp_file_path' : 'photo_file_path';
        $timestampColumn = $type === 'ktp' ? 'ktp_updated_at' : 'photo_updated_at';

        $normalizedNew = filled($filePath) ? ltrim(str_replace('\\', '/', (string) $filePath), '/') : null;
        $oldPath = filled($app->getAttribute($pathColumn))
            ? ltrim(str_replace('\\', '/', (string) $app->getAttribute($pathColumn)), '/')
            : null;

        DB::transaction(static function () use ($app, $pathColumn, $timestampColumn, $normalizedNew, $oldPath): void {
            if ($oldPath !== null && $oldPath !== $normalizedNew && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $app->update([
                $pathColumn => $normalizedNew,
                $timestampColumn => now(),
            ]);
        });
    }

    /**
     * Format student cohort/entry label (e.g. "2022" or "2022 Ganjil").
     */
    public function formatStudentCohortLabel(Student $student): string
    {
        if ($student->entryPeriod !== null && filled($student->entryPeriod->name)) {
            return (string) $student->entryPeriod->name;
        }

        if (filled($student->entry_period_code)) {
            return (string) $student->entry_period_code;
        }

        return (string) $student->getCohortYear();
    }

    /**
     * Format study duration as "X Tahun Y Bulan (N semester)".
     */
    public function formatStudyDuration(Student $student, int $semesters): string
    {
        $startDate = null;

        if ($student->entry_date instanceof CarbonInterface) {
            $startDate = $student->entry_date->copy();
        } else {
            $cohortYear = $student->getCohortYear();
            if ($cohortYear >= 1990 && $cohortYear <= (int) now()->format('Y')) {
                $startDate = Carbon::create($cohortYear, 9, 1);
            }
        }

        if ($startDate instanceof CarbonInterface && $startDate->lte(now())) {
            $diff = $startDate->diff(now());
            $years = (int) $diff->y;
            $months = (int) $diff->m;
        } else {
            $years = intdiv($semesters, 2);
            $months = ($semesters % 2) * 6;
        }

        return __('yudisium.study_duration_format', [
            'years' => $years,
            'months' => $months,
            'semesters' => $semesters,
        ]);
    }

    /**
     * Count mandatory curriculum courses not yet passed by the student.
     */
    public function countRemainingMandatoryCourses(Student $student, int $passedCredits, int $minCredits): int
    {
        if (
            ! Schema::hasTable('study_program_curricula')
            || ! Schema::hasTable('study_program_curriculum_courses')
            || $student->study_program_id === null
        ) {
            return 0;
        }

        $curriculumYear = trim((string) ($student->curriculum_year ?? ''));
        $cacheKey = sprintf('%d:%s', (int) $student->study_program_id, $curriculumYear);

        if (! array_key_exists($cacheKey, $this->mandatoryCourseIdsCache)) {
            $curriculumQuery = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', (int) $student->study_program_id);

            $curriculum = $curriculumYear !== ''
                ? (clone $curriculumQuery)->where('curriculum_year', $curriculumYear)->first()
                : null;

            if (! $curriculum instanceof StudyProgramCurriculum) {
                $curriculum = $curriculumQuery->orderByDesc('curriculum_year')->first();
            }

            $this->mandatoryCourseIdsCache[$cacheKey] = $curriculum instanceof StudyProgramCurriculum
                ? StudyProgramCurriculumCourse::query()
                    ->where('study_program_curriculum_id', (int) $curriculum->getKey())
                    ->where('is_active', true)
                    ->where('is_mandatory', true)
                    ->pluck('course_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->unique()
                    ->values()
                    ->all()
                : [];
        }

        $mandatoryCourseIds = $this->mandatoryCourseIdsCache[$cacheKey];
        if ($mandatoryCourseIds === []) {
            return 0;
        }

        $enrollments = $student->relationLoaded('enrollments')
            ? $student->enrollments
            : (Schema::hasTable('lecture_class_enrollments')
                ? LectureClassEnrollment::query()
                    ->with('lectureClass.course')
                    ->where('student_id', $student->getKey())
                    ->get()
                : collect());

        $conversions = $student->relationLoaded('gradeConversions')
            ? $student->gradeConversions
            : (Schema::hasTable('student_grade_conversions')
                ? StudentGradeConversion::query()
                    ->where('student_id', $student->getKey())
                    ->get()
                : collect());

        $passedCourseIds = [];
        $trackedPassedCredits = 0;

        foreach ($enrollments as $enrollment) {
            if (! $this->transcriptService->isEnrollmentPassed($enrollment)) {
                continue;
            }

            $course = $enrollment->lectureClass?->course;
            $courseId = $enrollment->lectureClass?->course_id;
            if ($courseId !== null && ! isset($passedCourseIds[(int) $courseId])) {
                $passedCourseIds[(int) $courseId] = true;
                $trackedPassedCredits += (int) round((float) ($course?->credits ?: $course?->total_credits ?: 0));
            }
        }

        foreach ($conversions as $conversion) {
            if ((bool) $conversion->is_passed && $conversion->course_id !== null && ! isset($passedCourseIds[(int) $conversion->course_id])) {
                $passedCourseIds[(int) $conversion->course_id] = true;
                $trackedPassedCredits += (int) round((float) ($conversion->course?->credits ?: $conversion->course?->total_credits ?: 0));
            }
        }

        // When AKM already reports passed_credits >= minCredits while historical KRS rows are not
        // fully materialized in lecture_class_enrollments, treat mandatory courses as completed.
        if ($passedCredits >= $minCredits && $trackedPassedCredits < $minCredits) {
            return 0;
        }

        $remaining = 0;
        foreach ($mandatoryCourseIds as $courseId) {
            if (! isset($passedCourseIds[$courseId])) {
                $remaining++;
            }
        }

        return $remaining;
    }

    /**
     * Resolve a public disk URL when a stored relative file path exists.
     */
    public function resolvePublicFileUrl(?string $filePath): ?string
    {
        if (blank($filePath)) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', (string) $filePath), '/');

        return Storage::disk('public')->exists($normalized)
            ? asset('storage/'.$normalized)
            : null;
    }

    /**
     * Format a timestamp as localized "Terakhir Diubah: d M Y H:i" (or "-").
     */
    public function formatTimestampLabel(CarbonInterface|string|null $timestamp): string
    {
        if (blank($timestamp)) {
            return __('yudisium.detail.never_updated');
        }

        $carbon = $timestamp instanceof CarbonInterface
            ? $timestamp->copy()
            : Carbon::parse((string) $timestamp);

        return __('yudisium.detail.last_updated', [
            'time' => $carbon->locale(app()->getLocale())->translatedFormat('j M Y, H:i'),
        ]);
    }

    /**
     * Format a date/timestamp cleanly for summary cards.
     */
    public function formatDateTime(CarbonInterface|string|null $timestamp): string
    {
        if (blank($timestamp)) {
            return '-';
        }

        $carbon = $timestamp instanceof CarbonInterface
            ? $timestamp->copy()
            : Carbon::parse((string) $timestamp);

        return $carbon->locale(app()->getLocale())->translatedFormat('j F Y, H:i');
    }

    /**
     * Canonical status options for YudisiumDecree (Penetapan SK Yudisium).
     *
     * @return array<string, string>
     */
    public static function decreeStatusOptions(): array
    {
        return [
            YudisiumDecree::STATUS_DRAFT => __('yudisium.decree.statuses.draft'),
            YudisiumDecree::STATUS_FINALIZED => __('yudisium.decree.statuses.finalized'),
        ];
    }

    /**
     * Resolve localized label for a YudisiumDecree status value.
     */
    public static function decreeStatusLabel(?string $status): string
    {
        $options = self::decreeStatusOptions();

        if ($status === null || $status === '') {
            return $options[YudisiumDecree::STATUS_DRAFT];
        }

        return $options[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }

    /**
     * Resolve semantic Filament color for a YudisiumDecree status value.
     */
    public static function decreeStatusColor(?string $status): string
    {
        return match ($status) {
            YudisiumDecree::STATUS_FINALIZED => 'success',
            default => 'gray',
        };
    }

    /**
     * Resolve default active YudisiumPeriod ID (preferring active YUDISIUM 20261, then active, then latest).
     */
    public function resolveDefaultActiveYudisiumPeriodId(): ?int
    {
        if (! Schema::hasTable('yudisium_periods')) {
            return null;
        }

        $preferred = YudisiumPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('registration_start_date')
            ->orderByDesc('id')
            ->value('id');

        if ($preferred !== null) {
            return (int) $preferred;
        }

        $fallback = YudisiumPeriod::query()
            ->orderByDesc('registration_start_date')
            ->orderByDesc('id')
            ->value('id');

        return $fallback !== null ? (int) $fallback : null;
    }

    /**
     * Build query of selectable YudisiumApplication participants for Penetapan SK Yudisium:
     * strictly is_participant = true and yudisium_decree_id IS NULL (plus already-attached rows when editing).
     *
     * @return Builder<YudisiumApplication>
     */
    public function buildSelectableDecreeParticipantsQuery(
        ?int $academicPeriodId = null,
        ?int $yudisiumPeriodId = null,
        ?string $unitKey = null,
        ?string $search = null,
        ?int $editingDecreeId = null,
    ): Builder {
        $query = YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->with([
                'student.studyProgram',
                'student.entryPeriod',
                'yudisiumPeriod.academicPeriod',
            ])
            ->where('yudisium_applications.is_participant', true);

        if ($editingDecreeId !== null && $editingDecreeId > 0) {
            $query->where(static function (Builder $inner) use ($editingDecreeId): void {
                $inner->whereNull('yudisium_applications.yudisium_decree_id')
                    ->orWhere('yudisium_applications.yudisium_decree_id', $editingDecreeId);
            });
        } else {
            $query->whereNull('yudisium_applications.yudisium_decree_id');
        }

        if ($academicPeriodId !== null && $academicPeriodId > 0) {
            $query->whereHas('yudisiumPeriod', static fn (Builder $q): Builder => $q
                ->where('ref_academic_period_id', $academicPeriodId));
        }

        if ($yudisiumPeriodId !== null && $yudisiumPeriodId > 0) {
            $query->where('yudisium_applications.yudisium_period_id', $yudisiumPeriodId);
        }

        $normalizedUnit = is_string($unitKey) ? trim($unitKey) : '';
        if ($normalizedUnit !== '') {
            $programIds = $this->resolveLeafStudyProgramIds($normalizedUnit);
            if ($programIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('academic_students.study_program_id', $programIds);
            }
        }

        $normalizedSearch = is_string($search) ? trim($search) : '';
        if ($normalizedSearch !== '') {
            $like = '%'.$normalizedSearch.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('academic_students.nim', 'like', $like)
                    ->orWhere('academic_students.full_name', 'like', $like);
            });
        }

        return $query
            ->orderBy('academic_students.nim', 'asc')
            ->orderBy('yudisium_applications.id', 'asc');
    }

    /**
     * Create or update a YudisiumDecree and attach selected participants transactionally,
     * stamping sk_number, sk_date, and graduation_date onto attached YudisiumApplication rows.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int|string>  $applicationIds
     */
    public function createOrUpdateDecree(
        array $data,
        array $applicationIds,
        ?YudisiumDecree $decree = null,
        ?int $userId = null,
    ): YudisiumDecree {
        $normalizedIds = collect($applicationIds)
            ->filter(static fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($normalizedIds === []) {
            throw ValidationException::withMessages([
                'selectedApplicationIds' => __('yudisium.decree.validation.participants_required'),
            ]);
        }

        $decreeNumber = trim((string) ($data['decree_number'] ?? ''));
        $decreeDate = (string) ($data['decree_date'] ?? '');
        $ceremonyDate = (string) ($data['ceremony_date'] ?? '');

        $duplicateExists = YudisiumDecree::query()
            ->where('decree_number', $decreeNumber)
            ->when(
                $decree instanceof YudisiumDecree,
                static fn (Builder $q): Builder => $q->whereKeyNot((int) $decree->getKey()),
            )
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'decreeFormData.decree_number' => __('yudisium.decree.validation.decree_number_unique'),
            ]);
        }

        return DB::transaction(function () use ($data, $normalizedIds, $decree, $userId, $decreeNumber, $decreeDate, $ceremonyDate): YudisiumDecree {
            $editingId = $decree instanceof YudisiumDecree ? (int) $decree->getKey() : null;

            $validApplications = YudisiumApplication::query()
                ->with(['yudisiumPeriod', 'student'])
                ->whereIn('id', $normalizedIds)
                ->where('is_participant', true)
                ->where(static function (Builder $inner) use ($editingId): void {
                    $inner->whereNull('yudisium_decree_id');
                    if ($editingId !== null) {
                        $inner->orWhere('yudisium_decree_id', $editingId);
                    }
                })
                ->get();

            if ($validApplications->isEmpty()) {
                throw ValidationException::withMessages([
                    'selectedApplicationIds' => __('yudisium.decree.validation.participants_required'),
                ]);
            }

            /** @var YudisiumApplication $firstApplication */
            $firstApplication = $validApplications->first();
            $validIds = $validApplications
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->values()
                ->all();

            $yudisiumPeriodId = is_numeric($data['yudisium_period_id'] ?? null) && (int) $data['yudisium_period_id'] > 0
                ? (int) $data['yudisium_period_id']
                : ($firstApplication->yudisium_period_id !== null ? (int) $firstApplication->yudisium_period_id : null);

            $academicPeriodId = is_numeric($data['ref_academic_period_id'] ?? null) && (int) $data['ref_academic_period_id'] > 0
                ? (int) $data['ref_academic_period_id']
                : null;

            if ($academicPeriodId === null && $yudisiumPeriodId !== null) {
                $matchedYp = YudisiumPeriod::query()->find($yudisiumPeriodId);
                $academicPeriodId = $matchedYp?->ref_academic_period_id;
            }

            if ($academicPeriodId === null) {
                $academicPeriodId = $firstApplication->yudisiumPeriod?->ref_academic_period_id
                    ?? $this->resolveDefaultAcademicPeriodId();
            }

            if ($decree instanceof YudisiumDecree) {
                $wasFinalized = $decree->status === YudisiumDecree::STATUS_FINALIZED;

                $decree->update([
                    'decree_number' => $decreeNumber,
                    'yudisium_period_id' => $yudisiumPeriodId,
                    'ref_academic_period_id' => $academicPeriodId,
                    'decree_date' => $decreeDate,
                    'ceremony_date' => $ceremonyDate,
                ]);

                // Detach participants removed during edit
                $removedApplications = YudisiumApplication::query()
                    ->with('student')
                    ->where('yudisium_decree_id', (int) $decree->getKey())
                    ->whereNotIn('id', $validIds)
                    ->get();

                foreach ($removedApplications as $removed) {
                    $removed->update([
                        'yudisium_decree_id' => null,
                        'sk_number' => null,
                        'sk_date' => null,
                        'graduation_date' => null,
                    ]);

                    if ($wasFinalized && $removed->student instanceof Student) {
                        $currentStatus = self::unwrapEnumValue($removed->student->status);
                        if ($currentStatus === StudentStatus::Graduated->value) {
                            $removed->student->status = StudentStatus::Active;
                            $removed->student->save();
                        }
                    }
                }
            } else {
                /** @var YudisiumDecree $decree */
                $decree = YudisiumDecree::query()->create([
                    'decree_number' => $decreeNumber,
                    'yudisium_period_id' => $yudisiumPeriodId,
                    'ref_academic_period_id' => $academicPeriodId,
                    'decree_date' => $decreeDate,
                    'ceremony_date' => $ceremonyDate,
                    'status' => YudisiumDecree::STATUS_DRAFT,
                    'created_by' => $userId,
                ]);
            }

            // Attach selected participants & stamp SK metadata cleanly
            YudisiumApplication::query()
                ->whereIn('id', $validIds)
                ->update([
                    'yudisium_decree_id' => (int) $decree->getKey(),
                    'sk_number' => $decreeNumber,
                    'sk_date' => $decreeDate,
                    'graduation_date' => $ceremonyDate,
                ]);

            if ($decree->status === YudisiumDecree::STATUS_FINALIZED) {
                foreach ($validApplications as $app) {
                    if ($app->student instanceof Student) {
                        $app->student->status = StudentStatus::Graduated;
                        $app->student->save();
                    }
                }
            }

            return $decree->fresh([
                'yudisiumPeriod.academicPeriod',
                'academicPeriod',
                'participants.student.studyProgram',
                'finalizedByUser',
                'createdByUser',
            ]) ?? $decree;
        });
    }

    /**
     * Finalize a YudisiumDecree (status = finalized), ensure attached participants carry SK fields,
     * and update attached students' status to graduated (syncing status_code automatically).
     */
    public function finalizeDecree(YudisiumDecree $decree, ?int $userId): YudisiumDecree
    {
        return DB::transaction(static function () use ($decree, $userId): YudisiumDecree {
            $decree->update([
                'status' => YudisiumDecree::STATUS_FINALIZED,
                'finalized_by' => $userId,
                'finalized_at' => now(),
            ]);

            $decreeDate = $decree->decree_date instanceof CarbonInterface
                ? $decree->decree_date->toDateString()
                : $decree->decree_date;
            $ceremonyDate = $decree->ceremony_date instanceof CarbonInterface
                ? $decree->ceremony_date->toDateString()
                : $decree->ceremony_date;

            $participants = YudisiumApplication::query()
                ->with('student')
                ->where('yudisium_decree_id', (int) $decree->getKey())
                ->get();

            foreach ($participants as $participant) {
                $participant->update([
                    'sk_number' => $participant->sk_number ?: $decree->decree_number,
                    'sk_date' => $participant->sk_date ?? $decreeDate,
                    'graduation_date' => $participant->graduation_date ?? $ceremonyDate,
                ]);

                if ($participant->student instanceof Student) {
                    $participant->student->status = StudentStatus::Graduated;
                    $participant->student->save();
                }
            }

            return $decree->fresh([
                'yudisiumPeriod.academicPeriod',
                'academicPeriod',
                'participants.student.studyProgram',
                'finalizedByUser',
                'createdByUser',
            ]) ?? $decree;
        });
    }

    /**
     * Revert a finalized YudisiumDecree back to draft and restore graduated attached students to active.
     */
    public function revertDecreeFinalization(YudisiumDecree $decree): YudisiumDecree
    {
        return DB::transaction(static function () use ($decree): YudisiumDecree {
            $decree->update([
                'status' => YudisiumDecree::STATUS_DRAFT,
                'finalized_by' => null,
                'finalized_at' => null,
            ]);

            $participants = YudisiumApplication::query()
                ->with('student')
                ->where('yudisium_decree_id', (int) $decree->getKey())
                ->get();

            foreach ($participants as $participant) {
                if (! $participant->student instanceof Student) {
                    continue;
                }

                $currentStatus = self::unwrapEnumValue($participant->student->status);
                if ($currentStatus === StudentStatus::Graduated->value) {
                    $participant->student->status = StudentStatus::Active;
                    $participant->student->save();
                }
            }

            return $decree->fresh([
                'yudisiumPeriod.academicPeriod',
                'academicPeriod',
                'participants.student.studyProgram',
                'finalizedByUser',
                'createdByUser',
            ]) ?? $decree;
        });
    }

    /**
     * Delete a YudisiumDecree cleanly: detach participants, clear SK fields, restore graduated students
     * if finalized, and delete the decree record.
     */
    public function deleteDecree(YudisiumDecree $decree): void
    {
        DB::transaction(static function () use ($decree): void {
            $wasFinalized = $decree->status === YudisiumDecree::STATUS_FINALIZED;

            $participants = YudisiumApplication::query()
                ->with('student')
                ->where('yudisium_decree_id', (int) $decree->getKey())
                ->get();

            foreach ($participants as $participant) {
                if ($wasFinalized && $participant->student instanceof Student) {
                    $currentStatus = self::unwrapEnumValue($participant->student->status);
                    if ($currentStatus === StudentStatus::Graduated->value) {
                        $participant->student->status = StudentStatus::Active;
                        $participant->student->save();
                    }
                }
            }

            YudisiumApplication::query()
                ->where('yudisium_decree_id', (int) $decree->getKey())
                ->update([
                    'yudisium_decree_id' => null,
                    'sk_number' => null,
                    'sk_date' => null,
                    'graduation_date' => null,
                ]);

            $decree->delete();
        });
    }

    /**
     * Build logic-free view-model for ViewYudisiumDecree (Detail SK Yudisium).
     *
     * @return array{
     *     status: string,
     *     summary_left: list<array{label: string, value: string, badge: ?string}>,
     *     summary_right: list<array{label: string, value: string, badge: ?string}>,
     *     participants: list<array<string, mixed>>
     * }
     */
    public function buildDecreeDetailViewData(YudisiumDecree $decree): array
    {
        $decree->load([
            'yudisiumPeriod.academicPeriod',
            'academicPeriod',
            'finalizedByUser',
            'createdByUser',
            'participants.student.studyProgram',
            'participants.student.entryPeriod',
            'participants.yudisiumPeriod.academicPeriod',
        ]);

        $participants = $decree->participants
            ->sortBy(static fn (YudisiumApplication $app): string => sprintf(
                '%s-%010d',
                (string) ($app->student?->nim ?? ''),
                (int) $app->getKey(),
            ))
            ->values();

        $participantRows = [];
        $no = 1;

        foreach ($participants as $app) {
            $student = $app->student;
            $statusLabel = '-';
            $statusColor = 'gray';

            if ($student instanceof Student) {
                if ($student->status instanceof StudentStatus) {
                    $statusLabel = $student->status->getLabel();
                    $statusColor = is_string($student->status->getColor()) ? $student->status->getColor() : 'gray';
                } elseif ($student->status_code instanceof StudentStatusCode) {
                    $statusLabel = $student->status_code->getLabel();
                    $statusColor = is_string($student->status_code->getColor()) ? $student->status_code->getColor() : 'gray';
                } else {
                    $rawStatus = self::unwrapEnumValue($student->status);
                    $statusLabel = $rawStatus !== '' ? $rawStatus : '-';
                }
            }

            $participantRows[] = [
                'id' => (int) $app->getKey(),
                'no' => $no++,
                'nim' => (string) ($student?->nim ?? '-'),
                'student_name' => (string) ($student?->full_name ?? '-'),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'entry_period' => $student instanceof Student ? $this->formatStudentCohortLabel($student) : '-',
                'yudisium_period' => (string) ($app->yudisiumPeriod?->display_label ?? '-'),
                'student_status_label' => $statusLabel,
                'student_status_color' => $statusColor,
                'sk_number' => filled($app->sk_number) ? (string) $app->sk_number : '-',
                'sk_date' => AcademicPeriod::formatLocalizedDate($app->sk_date) ?? '-',
            ];
        }

        $status = (string) ($decree->status ?: YudisiumDecree::STATUS_DRAFT);

        return [
            'status' => $status,
            'summary_left' => [
                [
                    'label' => __('yudisium.decree.detail.fields.decree_number'),
                    'value' => (string) $decree->decree_number,
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.decree_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($decree->decree_date, true) ?? '-',
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.ceremony_date'),
                    'value' => AcademicPeriod::formatLocalizedDate($decree->ceremony_date, true) ?? '-',
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.status'),
                    'value' => self::decreeStatusLabel($status),
                    'badge' => self::decreeStatusColor($status),
                ],
            ],
            'summary_right' => [
                [
                    'label' => __('yudisium.decree.detail.fields.academic_period'),
                    'value' => (string) ($decree->academicPeriod?->name ?? $decree->yudisiumPeriod?->academicPeriod?->name ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.yudisium_period'),
                    'value' => (string) ($decree->yudisiumPeriod?->display_label ?? '-'),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.participants_count'),
                    'value' => (string) count($participantRows),
                    'badge' => 'info',
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.finalized_at'),
                    'value' => $this->formatDateTime($decree->finalized_at),
                    'badge' => null,
                ],
                [
                    'label' => __('yudisium.decree.detail.fields.finalized_by'),
                    'value' => (string) ($decree->finalizedByUser?->name ?? '-'),
                    'badge' => null,
                ],
            ],
            'participants' => $participantRows,
        ];
    }

    /**
     * Format a numbering pattern by replacing contiguous "*" runs with zero-padded sequence digits.
     * Example: formatPatternNumber('15.***', 1) => '15.001'; if no "*" exists, returns pattern as-is.
     */
    public function formatPatternNumber(string $pattern, int $sequence): string
    {
        $trimmed = trim($pattern);

        if ($trimmed === '' || ! str_contains($trimmed, '*')) {
            return $trimmed;
        }

        return preg_replace_callback(
            '/\*+/',
            static fn (array $matches): string => str_pad((string) $sequence, strlen($matches[0]), '0', STR_PAD_LEFT),
            $trimmed,
        ) ?? $trimmed;
    }

    /**
     * Generate document numbers & dates for all is_participant = true rows matching the active
     * Yudisium Period and Study Program unit filters, ordered strictly by academic_students.nim ASC.
     */
    public function generateDocumentNumbers(
        string $docType,
        string $pattern,
        int $startNumber,
        string $date,
        ?int $yudisiumPeriodId,
        ?string $unitKey,
    ): int {
        $columnMap = [
            'sk' => ['sk_number', 'sk_date'],
            'diploma' => ['diploma_number', 'diploma_date'],
            'transcript' => ['transcript_number', 'transcript_date'],
            'skpi' => ['skpi_number', 'skpi_date'],
        ];

        if (! isset($columnMap[$docType])) {
            throw new InvalidArgumentException(sprintf('Unsupported yudisium document numbering type [%s].', $docType));
        }

        [$numberColumn, $dateColumn] = $columnMap[$docType];
        $sequence = max(1, $startNumber);

        $query = YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->where('yudisium_applications.is_participant', true);

        if ($yudisiumPeriodId !== null && $yudisiumPeriodId > 0) {
            $query->where('yudisium_applications.yudisium_period_id', $yudisiumPeriodId);
        }

        $normalizedUnit = is_string($unitKey) ? trim($unitKey) : '';
        if ($normalizedUnit !== '') {
            $programIds = $this->resolveLeafStudyProgramIds($normalizedUnit);
            if ($programIds === []) {
                return 0;
            }
            $query->whereIn('academic_students.study_program_id', $programIds);
        }

        $applications = $query
            ->orderBy('academic_students.nim', 'asc')
            ->orderBy('yudisium_applications.id', 'asc')
            ->get();

        if ($applications->isEmpty()) {
            return 0;
        }

        $updated = 0;
        $recordHistories = Schema::hasTable('yudisium_application_histories');
        $participantService = $recordHistories ? app(YudisiumParticipantService::class) : null;

        DB::transaction(function () use (
            $applications,
            $pattern,
            &$sequence,
            $date,
            $numberColumn,
            $dateColumn,
            &$updated,
            $participantService,
        ): void {
            foreach ($applications as $application) {
                $before = $participantService?->extractTrackedAuditValues($application);

                $application->update([
                    $numberColumn => $this->formatPatternNumber($pattern, $sequence),
                    $dateColumn => $date,
                ]);

                if ($participantService instanceof YudisiumParticipantService) {
                    $after = $participantService->extractTrackedAuditValues($application->fresh() ?? $application);
                    if ($before !== $after) {
                        $participantService->recordHistory(
                            app: $application,
                            actionLabel: YudisiumApplicationHistory::ACTION_DOCUMENT_NUMBERING,
                            oldValues: $before,
                            newValues: $after,
                        );
                    }
                }

                $sequence++;
                $updated++;
            }
        });

        return $updated;
    }
}
