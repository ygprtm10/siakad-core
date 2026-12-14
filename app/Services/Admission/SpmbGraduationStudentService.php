<?php

namespace App\Services\Admission;

use App\Enums\ApplicantStatus;
use App\Exceptions\AdmissionException;
use App\Models\Academic\Student;
use App\Models\Admission\AdmissionCancelledNim;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Handles SEVIMA Kelulusan re-registration confirmation, NIM generation with
 * cancelled-NIM reuse/skipping, NIM cancellation logging, and Student enrollment/rollback.
 */
class SpmbGraduationStudentService
{
    public function __construct(
        private readonly StudentEnrollmentService $enrollmentService,
    ) {}

    /**
     * Confirm re-registration (Sahkan Daftar Ulang) for an applicant.
     */
    public function confirmReregistration(Applicant $applicant): Applicant
    {
        return DB::transaction(static function () use ($applicant): Applicant {
            /** @var Applicant $locked */
            $locked = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $updates = [
                'is_reregistered' => true,
                'reregistered_at' => $locked->reregistered_at ?? now(),
            ];

            if (
                $locked->accepted_program_id !== null
                && ! in_array($locked->status, [ApplicantStatus::Passed, ApplicantStatus::Enrolled], true)
            ) {
                $updates['status'] = ApplicantStatus::Passed;
                $updates['passed_at'] = $locked->passed_at ?? now();
            }

            $locked->forceFill($updates)->save();

            return $locked->refresh();
        });
    }

    /**
     * Assign a NIM to a re-registered applicant: first reusing the oldest cancelled NIM for
     * their track & study program, otherwise incrementing via AdmissionTrackStudyProgram prefix/digits.
     */
    public function generateNim(Applicant $applicant): Applicant
    {
        return DB::transaction(function () use ($applicant): Applicant {
            /** @var Applicant $locked */
            $locked = Applicant::query()
                ->with(['wave.academicPeriod'])
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->is_reregistered) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.reregistration_required'));
            }

            if ($locked->accepted_program_id === null) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.accepted_program_required'));
            }

            if (filled($locked->nim)) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.nim_already_assigned'));
            }

            if ($locked->is_student_generated || $locked->student_id !== null) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.already_student'));
            }

            // 1. Check oldest available cancelled NIM for this track & study program.
            $reusableCancelled = AdmissionCancelledNim::query()
                ->where('ref_study_program_id', $locked->accepted_program_id)
                ->where(static function ($query) use ($locked): void {
                    $query->where('admission_track_id', $locked->admission_track_id)
                        ->orWhereNull('admission_track_id');
                })
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($reusableCancelled as $cancelledRecord) {
                $candidateNim = trim((string) $cancelledRecord->nim);

                if ($candidateNim === '' || $this->isNimOccupied($candidateNim)) {
                    continue;
                }

                $cancelledRecord->delete();

                $locked->forceFill([
                    'nim' => $candidateNim,
                    'nim_generated_at' => now(),
                ])->save();

                return $locked->refresh();
            }

            // 2. Generate next sequential NIM using AdmissionTrackStudyProgram prefix + digits (fallback to wave).
            /** @var AdmissionTrackStudyProgram|null $distribution */
            $distribution = AdmissionTrackStudyProgram::query()
                ->where('admission_track_id', $locked->admission_track_id)
                ->where('ref_study_program_id', $locked->accepted_program_id)
                ->lockForUpdate()
                ->first();

            /** @var AdmissionWave|null $wave */
            $wave = AdmissionWave::query()
                ->with('academicPeriod')
                ->whereKey($locked->admission_wave_id)
                ->lockForUpdate()
                ->first();

            $program = StudyProgram::query()
                ->withoutUnitScope()
                ->find($locked->accepted_program_id);

            $usedDistribution = $distribution !== null && filled($distribution->nim_prefix);

            if ($usedDistribution) {
                $prefix = trim((string) $distribution->nim_prefix);
                $digits = max(1, (int) ($distribution->nim_sequence_digits ?: 4));
                $trackedSequence = (int) $distribution->nim_last_sequence;
            } elseif ($wave !== null && filled($wave->nim_prefix)) {
                $prefix = $this->resolveWavePrefixPattern($wave, $program);
                $digits = max(1, (int) ($wave->nim_sequence_length ?: 4));
                $trackedSequence = (int) $wave->nim_last_sequence;
            } else {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.nim_prefix_missing'));
            }

            $highestExisting = $this->findHighestNumericSuffix($prefix, $digits);
            $nextSequence = max($trackedSequence, $highestExisting);

            do {
                $nextSequence++;
                $candidateNim = $prefix.str_pad((string) $nextSequence, $digits, '0', STR_PAD_LEFT);
            } while ($this->isNimOccupied($candidateNim, includeCancelled: true));

            if ($usedDistribution && $distribution !== null) {
                $distribution->forceFill(['nim_last_sequence' => $nextSequence])->save();
            } elseif ($wave !== null) {
                $wave->forceFill(['nim_last_sequence' => $nextSequence])->save();
            }

            $locked->forceFill([
                'nim' => $candidateNim,
                'nim_generated_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Generate NIMs in bulk for eligible re-registered applicants.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{succeeded: int, failed: array<int, string>}
     */
    public function generateNimBulk(Collection $applicants): array
    {
        $succeeded = 0;
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $this->generateNim($applicant);
                $succeeded++;
            } catch (AdmissionException $exception) {
                $failed[$applicant->getKey()] = $exception->getMessage();
            }
        }

        return [
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }

    /**
     * Cancel an applicant's NIM (when not yet converted to Student) and archive it in admission_cancelled_nims.
     */
    public function cancelNim(Applicant $applicant, ?int $cancelledByUserId = null): Applicant
    {
        return DB::transaction(function () use ($applicant, $cancelledByUserId): Applicant {
            /** @var Applicant $locked */
            $locked = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->is_student_generated || $locked->student_id !== null || $locked->status === ApplicantStatus::Enrolled) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.cannot_cancel_nim_student_generated'));
            }

            if (blank($locked->nim)) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.nim_not_assigned'));
            }

            $cancelledNim = trim((string) $locked->nim);
            $studyProgramId = $locked->accepted_program_id ?? $locked->first_choice_program_id;

            if ($studyProgramId === null) {
                throw new AdmissionException(__('spmb.graduation.generate_student.errors.accepted_program_required'));
            }

            // Ensure nim_last_sequence reflects at least this cancelled NIM's sequence so deleting it skips forward.
            $distribution = AdmissionTrackStudyProgram::query()
                ->where('admission_track_id', $locked->admission_track_id)
                ->where('ref_study_program_id', $studyProgramId)
                ->lockForUpdate()
                ->first();

            if ($distribution !== null && filled($distribution->nim_prefix)) {
                $prefix = trim((string) $distribution->nim_prefix);
                $suffix = $this->extractNumericSuffix($cancelledNim, $prefix);

                if ($suffix !== null && $suffix > (int) $distribution->nim_last_sequence) {
                    $distribution->forceFill(['nim_last_sequence' => $suffix])->save();
                }
            }

            AdmissionCancelledNim::query()->updateOrCreate(
                ['nim' => $cancelledNim],
                [
                    'admission_track_id' => $locked->admission_track_id,
                    'ref_study_program_id' => $studyProgramId,
                    'cancelled_by' => $cancelledByUserId,
                ],
            );

            $locked->forceFill([
                'nim' => null,
                'nim_generated_at' => null,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Cancel NIMs in bulk for applicants without generated student records.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{succeeded: int, failed: array<int, string>}
     */
    public function cancelNimBulk(Collection $applicants, ?int $cancelledByUserId = null): array
    {
        $succeeded = 0;
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $this->cancelNim($applicant, $cancelledByUserId);
                $succeeded++;
            } catch (AdmissionException $exception) {
                $failed[$applicant->getKey()] = $exception->getMessage();
            }
        }

        return [
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }

    /**
     * Convert an applicant with an assigned NIM into an active academic Student record.
     */
    public function generateStudent(Applicant $applicant): Student
    {
        $fresh = Applicant::query()->findOrFail($applicant->getKey());

        if (
            $fresh->accepted_program_id !== null
            && $fresh->is_reregistered
            && filled($fresh->nim)
            && $fresh->status !== ApplicantStatus::Passed
            && $fresh->status !== ApplicantStatus::Enrolled
        ) {
            $fresh->forceFill([
                'status' => ApplicantStatus::Passed,
                'passed_at' => $fresh->passed_at ?? now(),
            ])->save();
        }

        return $this->enrollmentService->enroll($fresh);
    }

    /**
     * Generate academic Student records in bulk for applicants with assigned NIMs.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{succeeded: int, failed: array<int, string>}
     */
    public function generateStudentBulk(Collection $applicants): array
    {
        $succeeded = 0;
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $this->generateStudent($applicant);
                $succeeded++;
            } catch (AdmissionException $exception) {
                $failed[$applicant->getKey()] = $exception->getMessage();
            }
        }

        return [
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }

    /**
     * Revert an enrolled student back to an applicant with is_student_generated = false
     * so their NIM can subsequently be cancelled or regenerated.
     */
    public function cancelStudent(Applicant $applicant): Applicant
    {
        return $this->enrollmentService->cancelEnrollment($applicant);
    }

    /**
     * Revert academic Student generation in bulk.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{succeeded: int, failed: array<int, string>}
     */
    public function cancelStudentBulk(Collection $applicants): array
    {
        $succeeded = 0;
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $this->cancelStudent($applicant);
                $succeeded++;
            } catch (AdmissionException $exception) {
                $failed[$applicant->getKey()] = $exception->getMessage();
            }
        }

        return [
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }

    /**
     * Check whether a candidate NIM is already used by an applicant, student, or cancelled NIM pool.
     */
    private function isNimOccupied(string $nim, bool $includeCancelled = false): bool
    {
        if (Applicant::query()->where('nim', $nim)->exists()) {
            return true;
        }

        if (Student::query()->withoutUnitScope()->where('nim', $nim)->exists()) {
            return true;
        }

        if ($includeCancelled && AdmissionCancelledNim::query()->where('nim', $nim)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Scan applicants, students, and cancelled NIMs for the highest numeric suffix matching the prefix.
     */
    private function findHighestNumericSuffix(string $prefix, int $digits): int
    {
        $highest = 0;

        $applicantNims = Applicant::query()
            ->whereNotNull('nim')
            ->where('nim', 'like', $prefix.'%')
            ->pluck('nim');

        $studentNims = Student::query()
            ->withoutUnitScope()
            ->whereNotNull('nim')
            ->where('nim', 'like', $prefix.'%')
            ->pluck('nim');

        $cancelledNims = AdmissionCancelledNim::query()
            ->where('nim', 'like', $prefix.'%')
            ->pluck('nim');

        foreach ($applicantNims->merge($studentNims)->merge($cancelledNims) as $existingNim) {
            $suffix = $this->extractNumericSuffix((string) $existingNim, $prefix);

            if ($suffix !== null && $suffix > $highest) {
                $highest = $suffix;
            }
        }

        return $highest;
    }

    /**
     * Extract trailing integer sequence from a NIM matching the given prefix.
     */
    private function extractNumericSuffix(string $nim, string $prefix): ?int
    {
        if (! str_starts_with($nim, $prefix)) {
            return null;
        }

        $remainder = substr($nim, strlen($prefix));

        if ($remainder === '' || ! ctype_digit($remainder)) {
            return null;
        }

        return (int) $remainder;
    }

    /**
     * Resolve template placeholders in an AdmissionWave fallback NIM prefix.
     */
    private function resolveWavePrefixPattern(AdmissionWave $wave, ?StudyProgram $program): string
    {
        $periodCode = (string) ($wave->academicPeriod?->code ?? '');
        $year = strlen($periodCode) >= 4 ? substr($periodCode, 0, 4) : now()->format('Y');

        return strtr(trim((string) $wave->nim_prefix), [
            '{YYYY}' => $year,
            '{YY}' => substr($year, -2),
            '{PROGRAM_CODE}' => strtoupper((string) ($program?->code ?? '')),
            '{PRODI}' => strtoupper((string) ($program?->code ?? '')),
            '{WAVE}' => (string) $wave->wave_number,
        ]);
    }
}
