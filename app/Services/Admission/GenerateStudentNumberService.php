<?php

namespace App\Services\Admission;

use App\Enums\ApplicantStatus;
use App\Exceptions\AdmissionException;
use App\Models\Academic\Student;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * SEVIMA Stage A service: safely generates sequential NIMs on admission_applicants (draft in Admission).
 */
class GenerateStudentNumberService
{
    public function __construct(
        private readonly ReregistrationService $reregistrationService,
    ) {}

    /**
     * Generate and assign a sequential unique NIM to an eligible applicant inside a locked transaction.
     */
    public function generate(Applicant $applicant): Applicant
    {
        return DB::transaction(function () use ($applicant): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplicant->status !== ApplicantStatus::Passed || $lockedApplicant->accepted_program_id === null) {
                throw new AdmissionException(__('admission.errors.nim_requires_passed_program'));
            }

            if (filled($lockedApplicant->nim)) {
                throw new AdmissionException(__('admission.errors.nim_already_generated'));
            }

            if ($lockedApplicant->student_id !== null) {
                throw new AdmissionException(__('admission.errors.applicant_already_enrolled'));
            }

            /** @var AdmissionWave $wave */
            $wave = AdmissionWave::query()
                ->with('academicPeriod')
                ->whereKey($lockedApplicant->admission_wave_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (blank($wave->nim_prefix)) {
                throw new AdmissionException(__('admission.errors.wave_nim_prefix_missing'));
            }

            if (! $this->reregistrationService->hasVerifiedReregistrationDocuments($lockedApplicant)) {
                throw new AdmissionException(__('admission.errors.reregistration_documents_incomplete'));
            }

            if (! $this->reregistrationService->hasSettledReregistrationFee($lockedApplicant)) {
                throw new AdmissionException(__('admission.errors.reregistration_payment_incomplete'));
            }

            if (! $lockedApplicant->is_reregistered) {
                $lockedApplicant->forceFill([
                    'is_reregistered' => true,
                    'reregistered_at' => $lockedApplicant->reregistered_at ?? now(),
                ])->save();
            }

            $program = StudyProgram::query()
                ->withoutUnitScope()
                ->find($lockedApplicant->accepted_program_id);

            $resolvedPrefix = $this->resolvePrefixPattern($wave, $program);
            $sequenceLength = max(1, (int) $wave->nim_sequence_length);
            $nextSequence = (int) $wave->nim_last_sequence;

            do {
                $nextSequence++;
                $candidateNim = $resolvedPrefix.str_pad((string) $nextSequence, $sequenceLength, '0', STR_PAD_LEFT);

                $existsInAdmission = Applicant::query()
                    ->where('nim', $candidateNim)
                    ->exists();
                $existsInAcademic = Student::query()
                    ->withoutUnitScope()
                    ->where('nim', $candidateNim)
                    ->exists();
            } while ($existsInAdmission || $existsInAcademic);

            $wave->forceFill(['nim_last_sequence' => $nextSequence])->save();

            // Stage A deliberately keeps status as Passed and student_id null (draft in Admission).
            $lockedApplicant->forceFill([
                'nim' => $candidateNim,
                'nim_generated_at' => now(),
            ])->save();

            return $lockedApplicant->refresh();
        });
    }

    /**
     * Generate NIMs in bulk, returning lists of succeeded applicants and per-applicant failure reasons.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{succeeded: array<int, Applicant>, failed: array<int, string>}
     */
    public function generateBulk(Collection $applicants): array
    {
        $succeeded = [];
        $failed = [];

        foreach ($applicants as $applicant) {
            try {
                $succeeded[$applicant->getKey()] = $this->generate($applicant);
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
     * Clear a draft NIM while the applicant has not yet been enrolled into Academic.
     */
    public function cancelGeneratedNim(Applicant $applicant): Applicant
    {
        return DB::transaction(function () use ($applicant): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedApplicant->student_id !== null || $lockedApplicant->status === ApplicantStatus::Enrolled) {
                throw new AdmissionException(__('admission.errors.cannot_cancel_nim_enrolled'));
            }

            if (blank($lockedApplicant->nim)) {
                throw new AdmissionException(__('admission.errors.nim_not_generated'));
            }

            $lockedApplicant->forceFill([
                'nim' => null,
                'nim_generated_at' => null,
            ])->save();

            return $lockedApplicant->refresh();
        });
    }

    /**
     * Resolve optional template placeholders in the wave's NIM prefix.
     */
    private function resolvePrefixPattern(AdmissionWave $wave, ?StudyProgram $program): string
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
