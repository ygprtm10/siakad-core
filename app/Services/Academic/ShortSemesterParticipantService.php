<?php

namespace App\Services\Academic;

use App\Enums\InvoiceStatus;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\ShortSemesterCourse;
use App\Models\Academic\ShortSemesterParticipant;
use App\Models\Academic\ShortSemesterPeriod;
use App\Models\Academic\ShortSemesterRegistration;
use App\Models\Academic\Student;
use App\Models\Academic\StudentBill;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Finance\Invoice;
use App\Models\Reference\AcademicPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Reusable domain service for SIM Akademik
 * Perkuliahan > Semester Pendek > Generate Peserta Kelas Semester Pendek (list-pesertapendek).
 *
 * Manages student-level SP summaries, live 5-card KPI calculations, KRS approval,
 * active-period guarded class participant + AKM generation, and logic-free detail modal data.
 * All helper methods are public.
 */
class ShortSemesterParticipantService
{
    public function __construct(
        public readonly ShortSemesterPeriodService $periodService,
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly YudisiumService $yudisiumService,
    ) {}

    /**
     * Canonical SP KRS status options.
     *
     * @return array<string, string>
     */
    public static function krsStatusOptions(): array
    {
        return [
            ShortSemesterParticipant::KRS_NOT_FILLED => __('short_semester.participants.krs_statuses.not_filled'),
            ShortSemesterParticipant::KRS_SUBMITTED => __('short_semester.participants.krs_statuses.submitted'),
            ShortSemesterParticipant::KRS_NEEDS_VALIDATION => __('short_semester.participants.krs_statuses.needs_validation'),
            ShortSemesterParticipant::KRS_APPROVED => __('short_semester.participants.krs_statuses.approved'),
        ];
    }

    /**
     * Resolve localized label for an SP KRS status value.
     */
    public static function krsStatusLabel(?string $status): string
    {
        $options = self::krsStatusOptions();

        return $status !== null && isset($options[$status])
            ? $options[$status]
            : ($status ?: '-');
    }

    /**
     * Resolve Filament semantic badge color for an SP KRS status value.
     */
    public static function krsStatusColor(?string $status): string
    {
        return match ($status) {
            ShortSemesterParticipant::KRS_SUBMITTED => 'warning',
            ShortSemesterParticipant::KRS_NEEDS_VALIDATION => 'info',
            ShortSemesterParticipant::KRS_APPROVED => 'success',
            default => 'gray',
        };
    }

    /**
     * Canonical SP payment status options.
     *
     * @return array<string, string>
     */
    public static function paymentStatusOptions(): array
    {
        return [
            ShortSemesterParticipant::PAYMENT_PAID => __('short_semester.participants.payment_statuses.paid'),
            ShortSemesterParticipant::PAYMENT_UNPAID => __('short_semester.participants.payment_statuses.unpaid'),
            ShortSemesterParticipant::PAYMENT_NO_BILL => __('short_semester.participants.payment_statuses.no_bill'),
        ];
    }

    /**
     * Resolve localized label for a payment status value.
     */
    public static function paymentStatusLabel(?string $status): string
    {
        $options = self::paymentStatusOptions();

        return $status !== null && isset($options[$status])
            ? $options[$status]
            : ($status ?: '-');
    }

    /**
     * Resolve Filament semantic badge color for a payment status value.
     */
    public static function paymentStatusColor(?string $status): string
    {
        return match ($status) {
            ShortSemesterParticipant::PAYMENT_PAID => 'success',
            ShortSemesterParticipant::PAYMENT_UNPAID => 'danger',
            default => 'gray',
        };
    }

    /**
     * Canonical SP semester status options.
     *
     * @return array<string, string>
     */
    public static function semesterStatusOptions(): array
    {
        return [
            ShortSemesterParticipant::SEMESTER_ACTIVE => __('short_semester.participants.semester_statuses.active'),
            ShortSemesterParticipant::SEMESTER_INACTIVE => __('short_semester.participants.semester_statuses.inactive'),
            ShortSemesterParticipant::SEMESTER_NOT_CREATED => __('short_semester.participants.semester_statuses.not_created'),
        ];
    }

    /**
     * Resolve localized label for a semester status value.
     */
    public static function semesterStatusLabel(?string $status): string
    {
        $options = self::semesterStatusOptions();

        return $status !== null && isset($options[$status])
            ? $options[$status]
            : ($status ?: '-');
    }

    /**
     * Resolve Filament semantic badge color for a semester status value.
     */
    public static function semesterStatusColor(?string $status): string
    {
        return match ($status) {
            ShortSemesterParticipant::SEMESTER_ACTIVE => 'success',
            ShortSemesterParticipant::SEMESTER_INACTIVE => 'warning',
            default => 'gray',
        };
    }

    /**
     * Build hierarchical Unit/Program Studi filter options via StudyProgramSettingService.
     *
     * @return array<string, string>
     */
    public function getUnitFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve default root University unit key for hierarchical filter.
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->yudisiumService->resolveDefaultUnitKey();
    }

    /**
     * Resolve leaf StudyProgram IDs matching a hierarchical unit filter key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIds(?string $unitKey): array
    {
        return $this->yudisiumService->resolveLeafStudyProgramIds($unitKey);
    }

    /**
     * Build selectable entry academic period options ordered descending by code.
     *
     * @return array<int, string>
     */
    public function getEntryPeriodOptions(): array
    {
        return $this->studyProgramSettingService->buildPeriodOptions();
    }

    /**
     * Resolve the active ShortSemesterPeriod display label (or fallback dash when none is active).
     */
    public function resolveActivePeriodLabel(): string
    {
        if (! Schema::hasTable('short_semester_periods')) {
            return __('short_semester.participants.no_active_period');
        }

        $active = ShortSemesterPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->first();

        if (! $active instanceof ShortSemesterPeriod) {
            return __('short_semester.participants.no_active_period');
        }

        return sprintf('%s - %s', $active->code, $active->name);
    }

    /**
     * Recalculate offered_credits, SP payment_status, and AKM semester_status for a student in an SP period,
     * upserting the student's ShortSemesterParticipant summary row.
     */
    public function syncParticipantSummary(int $shortSemesterPeriodId, int $studentId): ShortSemesterParticipant
    {
        $registrations = ShortSemesterRegistration::query()
            ->with(['shortSemesterCourse.course'])
            ->where('student_id', $studentId)
            ->whereHas('shortSemesterCourse', static fn (Builder $q): Builder => $q
                ->where('short_semester_period_id', $shortSemesterPeriodId))
            ->get();

        $offeredCredits = 0;

        foreach ($registrations as $registration) {
            $course = $registration->shortSemesterCourse?->course;

            if ($course === null) {
                continue;
            }

            $credits = (float) ($course->credits ?? 0);
            $effective = $credits > 0 ? $credits : (float) ($course->total_credits ?? 0);
            $offeredCredits += (int) round($effective);
        }

        $spPeriod = ShortSemesterPeriod::query()->find($shortSemesterPeriodId);
        $matchingAcademicPeriod = $spPeriod instanceof ShortSemesterPeriod
            ? AcademicPeriod::query()->where('code', (string) $spPeriod->code)->first()
            : null;

        /** @var ShortSemesterParticipant $participant */
        $participant = ShortSemesterParticipant::query()->firstOrNew([
            'short_semester_period_id' => $shortSemesterPeriodId,
            'student_id' => $studentId,
        ]);

        $participant->offered_credits = $offeredCredits;

        if (! $participant->exists) {
            $participant->submitted_krs_credits = 0;
            $participant->krs_status = ShortSemesterParticipant::KRS_NOT_FILLED;
            $participant->payment_status = ShortSemesterParticipant::PAYMENT_NO_BILL;
            $participant->semester_status = ShortSemesterParticipant::SEMESTER_NOT_CREATED;
        }

        if ($matchingAcademicPeriod instanceof AcademicPeriod) {
            $resolvedPayment = $this->resolvePaymentStatusFromBills($studentId, (int) $matchingAcademicPeriod->getKey());

            if ($resolvedPayment !== null) {
                $participant->payment_status = $resolvedPayment;
            }

            if (Schema::hasTable('student_semester_statuses')) {
                $akm = StudentSemesterStatus::query()
                    ->where('student_id', $studentId)
                    ->where('ref_academic_period_id', (int) $matchingAcademicPeriod->getKey())
                    ->first();

                if ($akm instanceof StudentSemesterStatus) {
                    $participant->semester_status = (string) $akm->status === StudentSemesterStatus::STATUS_ACTIVE
                        ? ShortSemesterParticipant::SEMESTER_ACTIVE
                        : ShortSemesterParticipant::SEMESTER_INACTIVE;
                }
            }
        }

        $participant->save();

        return $participant->fresh(['period', 'student']) ?? $participant;
    }

    /**
     * Evaluate payment status from student_bills and finance_invoices for a student on an academic period.
     * Returns null when no billing records exist so manually set test/admin states are preserved.
     */
    public function resolvePaymentStatusFromBills(int $studentId, int $academicPeriodId): ?string
    {
        $hasAnyBill = false;
        $hasUnpaidBill = false;

        if (Schema::hasTable('student_bills')) {
            $bills = StudentBill::query()
                ->where('student_id', $studentId)
                ->where('ref_academic_period_id', $academicPeriodId)
                ->get(['is_paid', 'amount', 'fine_amount', 'discount_amount', 'paid_amount']);

            if ($bills->isNotEmpty()) {
                $hasAnyBill = true;

                foreach ($bills as $bill) {
                    if (! (bool) $bill->is_paid && $bill->remaining_amount > 0.0) {
                        $hasUnpaidBill = true;
                        break;
                    }
                }
            }
        }

        if (Schema::hasTable('finance_invoices')) {
            $invoices = Invoice::query()
                ->where('student_id', $studentId)
                ->where('academic_period_id', $academicPeriodId)
                ->whereNotIn('status', [InvoiceStatus::Cancelled->value, InvoiceStatus::Split->value])
                ->get(['status']);

            if ($invoices->isNotEmpty()) {
                $hasAnyBill = true;

                foreach ($invoices as $invoice) {
                    $statusVal = ShortSemesterCourseService::stringifyEnumOrScalar($invoice->status);

                    if (in_array($statusVal, [InvoiceStatus::Unpaid->value, InvoiceStatus::Expired->value], true)) {
                        $hasUnpaidBill = true;
                        break;
                    }
                }
            }
        }

        if (! $hasAnyBill) {
            return null;
        }

        return $hasUnpaidBill
            ? ShortSemesterParticipant::PAYMENT_UNPAID
            : ShortSemesterParticipant::PAYMENT_PAID;
    }

    /**
     * Apply the 5 standard list-pesertapendek filters to a ShortSemesterParticipant query.
     *
     * @param  Builder<ShortSemesterParticipant>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<ShortSemesterParticipant>
     */
    public function applyParticipantFilters(Builder $query, array $filters): Builder
    {
        $periodId = is_numeric($filters['short_semester_period_id'] ?? null) && (int) $filters['short_semester_period_id'] > 0
            ? (int) $filters['short_semester_period_id']
            : null;

        if ($periodId !== null) {
            $query->where('short_semester_participants.short_semester_period_id', $periodId);
        }

        $unitKey = is_string($filters['unit_key'] ?? null) ? trim($filters['unit_key']) : '';
        if ($unitKey !== '') {
            $programIds = $this->resolveLeafStudyProgramIds($unitKey);

            if ($programIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('student', static fn (Builder $studentQuery): Builder => $studentQuery
                    ->withoutUnitScope()
                    ->whereIn('study_program_id', $programIds));
            }
        }

        $entryPeriodId = is_numeric($filters['entry_period_id'] ?? null) && (int) $filters['entry_period_id'] > 0
            ? (int) $filters['entry_period_id']
            : null;

        if ($entryPeriodId !== null) {
            $query->whereHas('student', static fn (Builder $studentQuery): Builder => $studentQuery
                ->withoutUnitScope()
                ->where('entry_period_id', $entryPeriodId));
        }

        $krsStatus = is_string($filters['krs_status'] ?? null) ? trim($filters['krs_status']) : '';
        if ($krsStatus !== '') {
            $query->where('short_semester_participants.krs_status', $krsStatus);
        }

        $paymentStatus = is_string($filters['payment_status'] ?? null) ? trim($filters['payment_status']) : '';
        if ($paymentStatus !== '') {
            $query->where('short_semester_participants.payment_status', $paymentStatus);
        }

        return $query;
    }

    /**
     * Compute the 5 live KPI card counts respecting all active top filters.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     period_name: string,
     *     total_registered: int,
     *     not_filled_krs: int,
     *     krs_submitted_followup: int,
     *     needs_krs_validation: int,
     *     active_students: int
     * }
     */
    public function buildKpiStats(array $filters): array
    {
        $periodId = is_numeric($filters['short_semester_period_id'] ?? null) && (int) $filters['short_semester_period_id'] > 0
            ? (int) $filters['short_semester_period_id']
            : $this->periodService->resolveDefaultPeriodId();

        $period = $periodId !== null && Schema::hasTable('short_semester_periods')
            ? ShortSemesterPeriod::query()->find($periodId)
            : null;

        $periodName = $period instanceof ShortSemesterPeriod
            ? (string) $period->name
            : '-';

        if (! Schema::hasTable('short_semester_participants')) {
            return [
                'period_name' => $periodName,
                'total_registered' => 0,
                'not_filled_krs' => 0,
                'krs_submitted_followup' => 0,
                'needs_krs_validation' => 0,
                'active_students' => 0,
            ];
        }

        $effectiveFilters = $filters;
        if ($periodId !== null) {
            $effectiveFilters['short_semester_period_id'] = $periodId;
        }

        $baseQuery = $this->applyParticipantFilters(ShortSemesterParticipant::query(), $effectiveFilters);

        return [
            'period_name' => $periodName,
            'total_registered' => (clone $baseQuery)->count(),
            'not_filled_krs' => (clone $baseQuery)
                ->where('short_semester_participants.krs_status', ShortSemesterParticipant::KRS_NOT_FILLED)
                ->count(),
            'krs_submitted_followup' => (clone $baseQuery)
                ->where('short_semester_participants.krs_status', ShortSemesterParticipant::KRS_SUBMITTED)
                ->count(),
            'needs_krs_validation' => (clone $baseQuery)
                ->where('short_semester_participants.krs_status', ShortSemesterParticipant::KRS_NEEDS_VALIDATION)
                ->count(),
            'active_students' => (clone $baseQuery)
                ->where('short_semester_participants.semester_status', ShortSemesterParticipant::SEMESTER_ACTIVE)
                ->count(),
        ];
    }

    /**
     * Approve SP KRS for checked participants who have submitted KRS & passed payment clearance (paid).
     *
     * @param  Collection<int, ShortSemesterParticipant>  $participants
     * @return array{approved: int, skipped: int}
     */
    public function approveKrsForParticipants(Collection $participants, ?int $userId): array
    {
        return DB::transaction(static function () use ($participants, $userId): array {
            $approved = 0;
            $skipped = 0;

            foreach ($participants as $record) {
                if (! $record instanceof ShortSemesterParticipant) {
                    continue;
                }

                $participant = ShortSemesterParticipant::query()->find($record->getKey());

                if (! $participant instanceof ShortSemesterParticipant) {
                    continue;
                }

                $eligibleKrs = in_array((string) $participant->krs_status, [
                    ShortSemesterParticipant::KRS_NEEDS_VALIDATION,
                    ShortSemesterParticipant::KRS_SUBMITTED,
                ], true);

                $isPaid = (string) $participant->payment_status === ShortSemesterParticipant::PAYMENT_PAID;

                if (! $eligibleKrs || ! $isPaid) {
                    $skipped++;

                    continue;
                }

                $submittedCredits = (int) $participant->submitted_krs_credits > 0
                    ? (int) $participant->submitted_krs_credits
                    : (int) $participant->offered_credits;

                $participant->update([
                    'krs_status' => ShortSemesterParticipant::KRS_APPROVED,
                    'submitted_krs_credits' => $submittedCredits,
                    'krs_approved_at' => now(),
                    'krs_approved_by' => $userId,
                ]);
                $approved++;
            }

            return [
                'approved' => $approved,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Generate active StudentSemesterStatus (AKM) and LectureClassEnrollment records for eligible checked participants.
     * Strictly enforces server-side that the selected ShortSemesterPeriod is active!
     *
     * @param  Collection<int, ShortSemesterParticipant>  $participants
     * @return array{generated: int, enrollments_created: int, skipped: int}
     */
    public function generateClassParticipantsAndSemesterStatus(
        ShortSemesterPeriod $period,
        Collection $participants,
    ): array {
        $freshPeriod = ShortSemesterPeriod::query()->find($period->getKey()) ?? $period;

        if (! (bool) $freshPeriod->is_active) {
            throw ValidationException::withMessages([
                'period' => __('short_semester.participants.tooltips.select_active_period', [
                    'period' => $this->resolveActivePeriodLabel(),
                ]),
            ]);
        }

        $courseService = app(ShortSemesterCourseService::class);

        return DB::transaction(function () use ($freshPeriod, $participants, $courseService): array {
            $academicPeriod = $courseService->ensureAcademicPeriodForShortSemester($freshPeriod);
            $generated = 0;
            $enrollmentsCreated = 0;
            $skipped = 0;
            $touchedOfferingIds = [];

            foreach ($participants as $record) {
                if (! $record instanceof ShortSemesterParticipant) {
                    continue;
                }

                $participant = ShortSemesterParticipant::query()
                    ->with('student')
                    ->find($record->getKey());

                if (! $participant instanceof ShortSemesterParticipant
                    || (int) $participant->short_semester_period_id !== (int) $freshPeriod->getKey()
                    || ! $participant->student instanceof Student) {
                    $skipped++;

                    continue;
                }

                $student = $participant->student;

                $registrations = ShortSemesterRegistration::query()
                    ->with(['shortSemesterCourse.lectureClasses'])
                    ->where('student_id', (int) $student->getKey())
                    ->whereHas('shortSemesterCourse', static fn (Builder $q): Builder => $q
                        ->where('short_semester_period_id', (int) $freshPeriod->getKey()))
                    ->get();

                $enrollmentKrsStatus = (string) $participant->krs_status === ShortSemesterParticipant::KRS_APPROVED
                    ? LectureClassEnrollment::KRS_STATUS_APPROVED
                    : LectureClassEnrollment::KRS_STATUS_PENDING;

                foreach ($registrations as $registration) {
                    $offering = $registration->shortSemesterCourse;

                    if (! $offering instanceof ShortSemesterCourse) {
                        continue;
                    }

                    $targetClass = $this->resolveTargetLectureClassForOffering($offering);

                    if (! $targetClass instanceof LectureClass) {
                        continue;
                    }

                    $enrollment = LectureClassEnrollment::query()->firstOrCreate(
                        [
                            'lecture_class_id' => (int) $targetClass->getKey(),
                            'student_nim' => (string) $student->nim,
                        ],
                        [
                            'student_id' => (int) $student->getKey(),
                            'student_name' => (string) $student->full_name,
                            'study_program_id' => $student->study_program_id,
                            'entry_year' => $student->cohort_year !== null ? (string) $student->cohort_year : null,
                            'krs_status' => $enrollmentKrsStatus,
                        ],
                    );

                    if ($enrollment->wasRecentlyCreated) {
                        $enrollmentsCreated++;
                    } elseif ((string) $enrollment->krs_status !== $enrollmentKrsStatus) {
                        $enrollment->update(['krs_status' => $enrollmentKrsStatus]);
                    }

                    $targetClass->update([
                        'enrolled_count' => $targetClass->enrollments()->count(),
                    ]);

                    $registration->update([
                        'status' => ShortSemesterRegistration::STATUS_PARTICIPANT,
                        'lecture_class_id' => (int) $targetClass->getKey(),
                    ]);

                    $touchedOfferingIds[(int) $offering->getKey()] = true;
                }

                $effectiveCredits = (int) $participant->offered_credits > 0
                    ? (int) $participant->offered_credits
                    : (int) $participant->submitted_krs_credits;

                StudentSemesterStatus::query()->updateOrCreate(
                    [
                        'student_id' => (int) $student->getKey(),
                        'ref_academic_period_id' => (int) $academicPeriod->getKey(),
                    ],
                    [
                        'semester_number' => max(1, (int) ($student->current_semester ?? 1)),
                        'status' => StudentSemesterStatus::STATUS_ACTIVE,
                        'semester_credits' => $effectiveCredits,
                        'is_krs_submitted' => (string) $participant->krs_status !== ShortSemesterParticipant::KRS_NOT_FILLED,
                        'is_krs_approved' => (string) $participant->krs_status === ShortSemesterParticipant::KRS_APPROVED,
                    ],
                );

                $participant->update([
                    'semester_status' => ShortSemesterParticipant::SEMESTER_ACTIVE,
                    'generated_at' => now(),
                ]);

                $generated++;
            }

            foreach (array_keys($touchedOfferingIds) as $offeringId) {
                $offering = ShortSemesterCourse::query()->find($offeringId);

                if ($offering instanceof ShortSemesterCourse) {
                    $courseService->recalculateOfferingMetrics($offering);
                }
            }

            return [
                'generated' => $generated,
                'enrollments_created' => $enrollmentsCreated,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Pick the first available LectureClass attached to an SP offering (preferring one under capacity).
     */
    public function resolveTargetLectureClassForOffering(ShortSemesterCourse $offering): ?LectureClass
    {
        $classes = $offering->lectureClasses()
            ->orderBy('lecture_classes.id')
            ->get();

        if ($classes->isEmpty()) {
            return null;
        }

        $underCapacity = $classes->first(
            static fn (LectureClass $cls): bool => (int) $cls->enrolled_count < max(1, (int) $cls->capacity),
        );

        return $underCapacity instanceof LectureClass ? $underCapacity : $classes->first();
    }

    /**
     * Build logic-free view payload for the read-only Detail modal on list-pesertapendek.
     *
     * @return array<string, mixed>
     */
    public function buildParticipantDetailViewData(ShortSemesterParticipant $participant): array
    {
        $participant->loadMissing(['period', 'student.studyProgram', 'student.entryPeriod', 'approvedByUser']);
        $student = $participant->student;
        $period = $participant->period;

        $registrations = ShortSemesterRegistration::query()
            ->with(['shortSemesterCourse.course', 'lectureClass.lecturers.employee'])
            ->where('student_id', (int) $participant->student_id)
            ->whereHas('shortSemesterCourse', static fn (Builder $q): Builder => $q
                ->where('short_semester_period_id', (int) $participant->short_semester_period_id))
            ->orderBy('id')
            ->get();

        $courses = [];
        $no = 1;

        foreach ($registrations as $reg) {
            $course = $reg->shortSemesterCourse?->course;
            $cls = $reg->lectureClass;

            $courses[] = [
                'no' => $no,
                'code' => $course?->code ?: '-',
                'name' => $course?->name ?: '-',
                'credits' => $course?->formatted_credits ?: '0',
                'registration_status_label' => ShortSemesterCourseService::registrationStatusLabel($reg->status),
                'registration_status_color' => ShortSemesterCourseService::registrationStatusColor($reg->status),
                'class_name' => $cls?->name ?: '-',
                'lecturers' => $cls?->lecturer_names_summary ?: '-',
            ];
            $no++;
        }

        $akm = null;
        if ($period instanceof ShortSemesterPeriod) {
            $academicPeriod = AcademicPeriod::query()->where('code', (string) $period->code)->first();

            if ($academicPeriod instanceof AcademicPeriod && Schema::hasTable('student_semester_statuses')) {
                $akm = StudentSemesterStatus::query()
                    ->where('student_id', (int) $participant->student_id)
                    ->where('ref_academic_period_id', (int) $academicPeriod->getKey())
                    ->first();
            }
        }

        $email = $student?->email ?: ($student?->campus_email ?: ($student?->personal_email ?: '-'));
        $phone = $student?->mobile_phone ?: ($student?->phone ?: '-');

        return [
            'period_label' => $period instanceof ShortSemesterPeriod
                ? sprintf('%s - %s', $period->code, $period->name)
                : '-',
            'nim' => $student?->nim ?: '-',
            'full_name' => $student?->full_name ?: '-',
            'study_program' => $student?->studyProgram?->formatted_name ?: '-',
            'entry_period' => $student?->entryPeriod?->name ?: ($student?->entry_period_code ?: '-'),
            'email' => $email,
            'phone' => $phone,
            'offered_credits' => (int) $participant->offered_credits,
            'submitted_krs_credits' => (int) $participant->submitted_krs_credits,
            'semester_status_label' => self::semesterStatusLabel($participant->semester_status),
            'semester_status_color' => self::semesterStatusColor($participant->semester_status),
            'payment_status_label' => self::paymentStatusLabel($participant->payment_status),
            'payment_status_color' => self::paymentStatusColor($participant->payment_status),
            'krs_status_label' => self::krsStatusLabel($participant->krs_status),
            'krs_status_color' => self::krsStatusColor($participant->krs_status),
            'krs_approved_at' => $participant->krs_approved_at?->format('d-m-Y H:i') ?? '-',
            'krs_approved_by' => $participant->approvedByUser?->name ?: '-',
            'generated_at' => $participant->generated_at?->format('d-m-Y H:i') ?? '-',
            'akm_exists' => $akm instanceof StudentSemesterStatus,
            'akm_semester' => $akm instanceof StudentSemesterStatus ? (int) $akm->semester_number : null,
            'akm_credits' => $akm instanceof StudentSemesterStatus ? (int) $akm->semester_credits : null,
            'akm_krs_approved' => $akm instanceof StudentSemesterStatus ? (bool) $akm->is_krs_approved : false,
            'courses' => $courses,
        ];
    }

    /**
     * Format selected student names for the Setujui KRS confirmation modal without calling getSelectedRecords().
     *
     * @param  array<int, int|string>  $participantIds
     */
    public function formatSelectedStudentNamesForConfirmation(array $participantIds): string
    {
        $ids = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $participantIds),
            static fn (int $id): bool => $id > 0,
        )));

        $intro = __('short_semester.participants.modals.approve_krs.description');

        if ($ids === []) {
            return $intro;
        }

        $names = ShortSemesterParticipant::query()
            ->with('student')
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->get()
            ->map(static function (ShortSemesterParticipant $p): ?string {
                if (! $p->student instanceof Student) {
                    return null;
                }

                return sprintf('• %s - %s', $p->student->nim, $p->student->full_name);
            })
            ->filter()
            ->values()
            ->all();

        if ($names === []) {
            return $intro;
        }

        $preview = array_slice($names, 0, 15);
        if (count($names) > 15) {
            $preview[] = __('short_semester.participants.modals.approve_krs.and_more', [
                'count' => count($names) - 15,
            ]);
        }

        return $intro."\n\n".implode("\n", $preview);
    }
}
