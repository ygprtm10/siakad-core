<?php

namespace App\Services\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\RegionLevel;
use App\Exceptions\AdmissionException;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionWave;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\Reference\Region;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orchestrates applicant draft creation, cascading region validation, document verification, and selection workflow.
 */
class ApplicantWorkflowService
{
    public function __construct(
        private readonly AdmissionPaymentService $paymentService,
        private readonly ReregistrationService $reregistrationService,
    ) {}

    /**
     * Resolve and validate a strict 3-level Neo Feeder region hierarchy (Province -> Regency -> District).
     *
     * @return array{province_region_id: int, regency_region_id: int, district_region_id: int, feeder_region_id: string}
     */
    public function resolveRegionHierarchy(int $districtRegionId): array
    {
        /** @var Region|null $district */
        $district = Region::query()
            ->with('parent.parent')
            ->whereKey($districtRegionId)
            ->first();

        if ($district === null || $district->level !== RegionLevel::District) {
            throw new AdmissionException(__('admission.errors.invalid_district_region'));
        }

        $regency = $district->parent;
        $province = $regency?->parent;

        if (
            $regency === null
            || $regency->level !== RegionLevel::Regency
            || $province === null
            || $province->level !== RegionLevel::Province
        ) {
            throw new AdmissionException(__('admission.errors.invalid_region_hierarchy'));
        }

        return [
            'province_region_id' => $province->getKey(),
            'regency_region_id' => $regency->getKey(),
            'district_region_id' => $district->getKey(),
            'feeder_region_id' => $district->feeder_region_id,
        ];
    }

    /**
     * Create a new draft admission applicant and issue the registration form invoice when applicable.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createApplicantDraft(
        ?User $user,
        AdmissionWave $wave,
        AdmissionTrack $track,
        array $attributes = [],
    ): Applicant {
        return DB::transaction(function () use ($user, $wave, $track, $attributes): Applicant {
            if (isset($attributes['district_region_id']) && filled($attributes['district_region_id'])) {
                $attributes = array_merge(
                    $attributes,
                    $this->resolveRegionHierarchy((int) $attributes['district_region_id']),
                );
            }

            $applicant = Applicant::query()->create(array_merge([
                'user_id' => $user?->getKey(),
                'admission_wave_id' => $wave->getKey(),
                'admission_track_id' => $track->getKey(),
                'registration_number' => $this->generateRegistrationNumber($wave, $track),
                'full_name' => $attributes['full_name'] ?? $user?->name ?? 'Applicant',
                'email' => $attributes['email'] ?? $user?->email,
                'status' => ApplicantStatus::Draft,
                'is_reregistered' => false,
            ], $attributes));

            if ((float) $wave->registration_fee > 0.0) {
                $this->paymentService->createAdmissionInvoice($applicant, FeeBlockingStage::AdmissionForm);
            }

            return $applicant->refresh();
        });
    }

    /**
     * Assign a validated Province -> Regency -> District hierarchy to an applicant and sync feeder_region_id.
     */
    public function assignRegion(Applicant $applicant, int $districtRegionId): Applicant
    {
        $hierarchy = $this->resolveRegionHierarchy($districtRegionId);

        $applicant->forceFill($hierarchy)->save();

        return $applicant->refresh();
    }

    /**
     * Finalize and submit an applicant's registration form (draft -> submitted).
     */
    public function submitApplication(Applicant $applicant): Applicant
    {
        return DB::transaction(function () use ($applicant): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedApplicant->status->canTransitionTo(ApplicantStatus::Submitted)) {
                throw new AdmissionException(__('admission.errors.invalid_status_transition', [
                    'from' => $lockedApplicant->status->getLabel(),
                    'to' => ApplicantStatus::Submitted->getLabel(),
                ]));
            }

            if (blank($lockedApplicant->full_name) || blank($lockedApplicant->mother_name)) {
                throw new AdmissionException(__('admission.errors.incomplete_biodata'));
            }

            if (
                blank($lockedApplicant->national_id_number)
                || ! preg_match('/^\d{16}$/', (string) $lockedApplicant->national_id_number)
            ) {
                throw new AdmissionException(__('admission.errors.invalid_national_id_number'));
            }

            if ($lockedApplicant->district_region_id === null || blank($lockedApplicant->feeder_region_id)) {
                throw new AdmissionException(__('admission.errors.region_required'));
            }

            if ($lockedApplicant->first_choice_program_id === null) {
                throw new AdmissionException(__('admission.errors.study_program_required'));
            }

            $requiredRegistrationTypes = DocumentType::query()
                ->forStage(AdmissionDocumentStage::Registration)
                ->where('is_required', true)
                ->pluck('id');

            if ($requiredRegistrationTypes->isNotEmpty()) {
                $uploadedCount = $lockedApplicant->documents()
                    ->whereIn('document_type_id', $requiredRegistrationTypes)
                    ->count();

                if ($uploadedCount < $requiredRegistrationTypes->count()) {
                    throw new AdmissionException(__('admission.errors.missing_registration_documents'));
                }
            }

            $lockedApplicant->forceFill([
                'status' => ApplicantStatus::Submitted,
                'submitted_at' => now(),
            ])->save();

            return $lockedApplicant->refresh();
        });
    }

    /**
     * Verify a submitted applicant after checking registration documents (submitted -> verified).
     */
    public function verifyApplication(Applicant $applicant, User $verifier): Applicant
    {
        return DB::transaction(function () use ($applicant, $verifier): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedApplicant->status->canTransitionTo(ApplicantStatus::Verified)) {
                throw new AdmissionException(__('admission.errors.invalid_status_transition', [
                    'from' => $lockedApplicant->status->getLabel(),
                    'to' => ApplicantStatus::Verified->getLabel(),
                ]));
            }

            $requiredRegistrationTypes = DocumentType::query()
                ->forStage(AdmissionDocumentStage::Registration)
                ->where('is_required', true)
                ->pluck('id');

            if ($requiredRegistrationTypes->isNotEmpty()) {
                $verifiedCount = $lockedApplicant->documents()
                    ->whereIn('document_type_id', $requiredRegistrationTypes)
                    ->where('verification_status', DocumentVerificationStatus::Verified->value)
                    ->count();

                if ($verifiedCount < $requiredRegistrationTypes->count()) {
                    throw new AdmissionException(__('admission.errors.unverified_registration_documents'));
                }
            }

            $lockedApplicant->forceFill([
                'status' => ApplicantStatus::Verified,
                'verified_at' => now(),
                'verified_by' => $verifier->getKey(),
            ])->save();

            return $lockedApplicant->refresh();
        });
    }

    /**
     * Record selection outcome for a verified applicant (verified -> passed | failed).
     */
    public function decideSelection(
        Applicant $applicant,
        bool $passed,
        ?int $acceptedProgramId = null,
        ?float $score = null,
        ?string $notes = null,
    ): Applicant {
        return DB::transaction(function () use ($applicant, $passed, $acceptedProgramId, $score, $notes): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->with(['wave', 'track.defaultScholarship'])
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $targetStatus = $passed ? ApplicantStatus::Passed : ApplicantStatus::Failed;

            if (! $lockedApplicant->status->canTransitionTo($targetStatus)) {
                throw new AdmissionException(__('admission.errors.invalid_status_transition', [
                    'from' => $lockedApplicant->status->getLabel(),
                    'to' => $targetStatus->getLabel(),
                ]));
            }

            if ($passed) {
                $programId = $acceptedProgramId ?? $lockedApplicant->first_choice_program_id;

                if (
                    $programId === null
                    || ! StudyProgram::query()->withoutUnitScope()->whereKey($programId)->exists()
                ) {
                    throw new AdmissionException(__('admission.errors.accepted_program_required'));
                }

                $lockedApplicant->forceFill([
                    'accepted_program_id' => $programId,
                    'selection_score' => $score ?? $lockedApplicant->selection_score,
                    'selection_notes' => $notes ?? $lockedApplicant->selection_notes,
                    'status' => ApplicantStatus::Passed,
                    'passed_at' => now(),
                ])->save();

                if ((float) $lockedApplicant->wave->reregistration_fee > 0.0) {
                    $this->paymentService->createAdmissionInvoice(
                        $lockedApplicant,
                        FeeBlockingStage::Reregistration,
                    );
                }

                return $this->reregistrationService->evaluateAndSync($lockedApplicant);
            }

            $lockedApplicant->forceFill([
                'accepted_program_id' => null,
                'selection_score' => $score ?? $lockedApplicant->selection_score,
                'selection_notes' => $notes ?? $lockedApplicant->selection_notes,
                'status' => ApplicantStatus::Failed,
            ])->save();

            return $lockedApplicant->refresh();
        });
    }

    /**
     * Verify or reject an individual applicant document and re-evaluate re-registration completion.
     */
    public function verifyDocument(
        ApplicantDocument $document,
        User $verifier,
        DocumentVerificationStatus $status,
        ?string $rejectionNote = null,
    ): ApplicantDocument {
        return DB::transaction(function () use ($document, $verifier, $status, $rejectionNote): ApplicantDocument {
            $document->forceFill([
                'verification_status' => $status,
                'rejection_note' => $status === DocumentVerificationStatus::Rejected ? $rejectionNote : null,
                'verified_by' => $verifier->getKey(),
                'verified_at' => now(),
            ])->save();

            $this->reregistrationService->evaluateAndSync($document->applicant);

            return $document->refresh();
        });
    }

    /**
     * Generate a unique applicant registration number using the track's applicant_code_prefix
     * and zero-padded sequence (applicant_code_digits) when configured, falling back to wave code.
     */
    public function generateRegistrationNumber(AdmissionWave $wave, ?AdmissionTrack $track = null): string
    {
        if ($track !== null && filled($track->applicant_code_prefix)) {
            $prefix = strtoupper(trim((string) $track->applicant_code_prefix));
            $digits = max(1, (int) ($track->applicant_code_digits ?: 3));

            $existingNumbers = Applicant::query()
                ->where('registration_number', 'like', $prefix.'%')
                ->pluck('registration_number');

            $maxSequence = 0;
            $prefixLength = strlen($prefix);

            foreach ($existingNumbers as $number) {
                $suffix = substr((string) $number, $prefixLength);
                if ($suffix !== '' && ctype_digit($suffix)) {
                    $maxSequence = max($maxSequence, (int) $suffix);
                }
            }

            $sequence = $maxSequence + 1;

            do {
                $candidate = $prefix.str_pad((string) $sequence, $digits, '0', STR_PAD_LEFT);
                $sequence++;
            } while (Applicant::query()->where('registration_number', $candidate)->exists());

            return $candidate;
        }

        $prefix = sprintf('PMB-%s-', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $wave->code) ?: 'WAVE'));

        do {
            $candidate = $prefix.Str::upper(Str::random(6));
        } while (Applicant::query()->where('registration_number', $candidate)->exists());

        return $candidate;
    }
}
