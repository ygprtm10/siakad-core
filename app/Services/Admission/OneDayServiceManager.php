<?php

namespace App\Services\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Exceptions\AdmissionException;
use App\Models\Admission\AdmissionInterest;
use App\Models\Admission\Applicant;
use App\Models\Admission\DocumentType;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service encapsulating One Day Service (ODS) fast-track admission workflows:
 * prospective lead follow-up, CSV contact export, registration verification,
 * quick selection decisions, and re-registration verification with optional instant NIM generation.
 */
class OneDayServiceManager
{
    public function __construct(
        private readonly ApplicantWorkflowService $workflowService,
        private readonly ReregistrationService $reregistrationService,
        private readonly GenerateStudentNumberService $studentNumberService,
    ) {}

    /**
     * Toggle the contacted status of a prospective interest lead and update its timestamp.
     */
    public function toggleInterestContacted(AdmissionInterest $interest): AdmissionInterest
    {
        $nextState = ! (bool) $interest->is_contacted;

        $interest->forceFill([
            'is_contacted' => $nextState,
            'contacted_at' => $nextState ? now() : null,
        ])->save();

        return $interest->refresh();
    }

    /**
     * Process an ODS Stage 2 applicant verification decision ('approve', 'reject', or 'revision').
     */
    public function verifyApplicantInOds(
        Applicant $applicant,
        User $actor,
        string $decision,
        ?string $notes = null,
    ): Applicant {
        return DB::transaction(function () use ($applicant, $actor, $decision, $notes): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $registrationDocTypeIds = DocumentType::query()
                ->forStage(AdmissionDocumentStage::Registration)
                ->pluck('id');

            if ($decision === 'approve') {
                if ($registrationDocTypeIds->isNotEmpty()) {
                    $lockedApplicant->documents()
                        ->whereIn('document_type_id', $registrationDocTypeIds)
                        ->update([
                            'verification_status' => DocumentVerificationStatus::Verified->value,
                            'rejection_note' => null,
                            'verified_by' => $actor->getKey(),
                            'verified_at' => now(),
                        ]);
                }

                if ($lockedApplicant->status === ApplicantStatus::Draft) {
                    $lockedApplicant->forceFill([
                        'status' => ApplicantStatus::Submitted,
                        'submitted_at' => $lockedApplicant->submitted_at ?? now(),
                    ])->save();
                }

                if (! $lockedApplicant->status->canTransitionTo(ApplicantStatus::Verified)) {
                    throw new AdmissionException(__('admission.errors.invalid_status_transition', [
                        'from' => $lockedApplicant->status->getLabel(),
                        'to' => ApplicantStatus::Verified->getLabel(),
                    ]));
                }

                $lockedApplicant->forceFill([
                    'status' => ApplicantStatus::Verified,
                    'verified_at' => now(),
                    'verified_by' => $actor->getKey(),
                    'selection_notes' => filled($notes) ? $notes : $lockedApplicant->selection_notes,
                ])->save();

                return $lockedApplicant->refresh();
            }

            if ($decision === 'revision') {
                if ($registrationDocTypeIds->isNotEmpty()) {
                    $lockedApplicant->documents()
                        ->whereIn('document_type_id', $registrationDocTypeIds)
                        ->where('verification_status', '!=', DocumentVerificationStatus::Verified->value)
                        ->update([
                            'verification_status' => DocumentVerificationStatus::Rejected->value,
                            'rejection_note' => $notes,
                            'verified_by' => $actor->getKey(),
                            'verified_at' => now(),
                        ]);
                }

                $lockedApplicant->forceFill([
                    'status' => ApplicantStatus::Draft,
                    'submitted_at' => null,
                    'selection_notes' => $notes,
                ])->save();

                return $lockedApplicant->refresh();
            }

            if ($decision === 'reject') {
                if ($registrationDocTypeIds->isNotEmpty()) {
                    $lockedApplicant->documents()
                        ->whereIn('document_type_id', $registrationDocTypeIds)
                        ->update([
                            'verification_status' => DocumentVerificationStatus::Rejected->value,
                            'rejection_note' => $notes,
                            'verified_by' => $actor->getKey(),
                            'verified_at' => now(),
                        ]);
                }

                $lockedApplicant->forceFill([
                    'status' => ApplicantStatus::Failed,
                    'accepted_program_id' => null,
                    'selection_notes' => $notes,
                    'verified_by' => $actor->getKey(),
                    'verified_at' => now(),
                ])->save();

                return $lockedApplicant->refresh();
            }

            throw new AdmissionException(__('admission.errors.invalid_status_transition', [
                'from' => $lockedApplicant->status->getLabel(),
                'to' => $decision,
            ]));
        });
    }

    /**
     * Record a quick one-click pass or fail selection outcome in ODS Stage 3.
     */
    public function decideSelectionInOds(
        Applicant $applicant,
        bool $passed,
        ?int $acceptedProgramId = null,
        ?float $score = null,
        ?string $notes = null,
    ): Applicant {
        return $this->workflowService->decideSelection(
            $applicant,
            $passed,
            $acceptedProgramId,
            $score,
            $notes,
        );
    }

    /**
     * Process an ODS Stage 4 re-registration document verification decision with optional fast NIM generation.
     *
     * @return array{applicant: Applicant, nim_generated: bool, nim_warning: ?string}
     */
    public function verifyReregistrationInOds(
        Applicant $applicant,
        User $actor,
        string $decision,
        ?string $notes = null,
        bool $generateNim = false,
    ): array {
        $nimGenerated = false;
        $nimWarning = null;

        $updatedApplicant = DB::transaction(function () use (
            $applicant,
            $actor,
            $decision,
            $notes,
            $generateNim,
            &$nimGenerated,
            &$nimWarning,
        ): Applicant {
            /** @var Applicant $lockedApplicant */
            $lockedApplicant = Applicant::query()
                ->whereKey($applicant->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $reregDocTypeIds = DocumentType::query()
                ->forStage(AdmissionDocumentStage::Reregistration)
                ->pluck('id');

            if ($decision === 'approve') {
                if ($reregDocTypeIds->isNotEmpty()) {
                    $lockedApplicant->documents()
                        ->whereIn('document_type_id', $reregDocTypeIds)
                        ->update([
                            'verification_status' => DocumentVerificationStatus::Verified->value,
                            'rejection_note' => null,
                            'verified_by' => $actor->getKey(),
                            'verified_at' => now(),
                        ]);
                }

                if (filled($notes)) {
                    $lockedApplicant->forceFill(['selection_notes' => $notes])->save();
                }

                $feeSettled = $this->reregistrationService->hasSettledReregistrationFee($lockedApplicant);
                $docsVerified = $this->reregistrationService->hasVerifiedReregistrationDocuments($lockedApplicant);

                if ($lockedApplicant->status === ApplicantStatus::Passed && $feeSettled && $docsVerified) {
                    $lockedApplicant->forceFill([
                        'is_reregistered' => true,
                        'reregistered_at' => $lockedApplicant->reregistered_at ?? now(),
                    ])->save();
                } else {
                    $lockedApplicant = $this->reregistrationService->evaluateAndSync($lockedApplicant);
                }

                if ($generateNim && blank($lockedApplicant->nim)) {
                    try {
                        $lockedApplicant = $this->studentNumberService->generate($lockedApplicant);
                        $nimGenerated = true;
                    } catch (AdmissionException $exception) {
                        $nimWarning = $exception->getMessage();
                    }
                }

                return $lockedApplicant->refresh();
            }

            if ($reregDocTypeIds->isNotEmpty()) {
                $lockedApplicant->documents()
                    ->whereIn('document_type_id', $reregDocTypeIds)
                    ->update([
                        'verification_status' => DocumentVerificationStatus::Rejected->value,
                        'rejection_note' => $notes,
                        'verified_by' => $actor->getKey(),
                        'verified_at' => now(),
                    ]);
            }

            $lockedApplicant->forceFill([
                'is_reregistered' => false,
                'reregistered_at' => null,
                'selection_notes' => $notes,
            ])->save();

            return $lockedApplicant->refresh();
        });

        return [
            'applicant' => $updatedApplicant,
            'nim_generated' => $nimGenerated,
            'nim_warning' => $nimWarning,
        ];
    }

    /**
     * Stream a CSV download of filtered prospective leads for ODS WhatsApp/email outreach.
     *
     * @param  Collection<int, AdmissionInterest>  $interests
     */
    public function exportInterestsCsv(Collection $interests): StreamedResponse
    {
        $filename = 'spmb-ods-leads-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($interests): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Full Name',
                'WhatsApp Number',
                'Email',
                'School Origin',
                'Admission Track',
                'Degree Level',
                'Planned Entry Year',
                'First Program Choice',
                'Second Program Choice',
                'Contacted',
                'Contacted At',
                'Submitted At',
            ]);

            foreach ($interests as $interest) {
                fputcsv($handle, [
                    $interest->full_name,
                    $interest->whatsapp_number,
                    $interest->email ?? '',
                    $interest->school_origin,
                    $interest->track?->name ?? '',
                    $interest->degree_level,
                    $interest->planned_entry_year,
                    $interest->firstStudyProgram?->name ?? '',
                    $interest->secondStudyProgram?->name ?? '',
                    $interest->is_contacted ? 'Yes' : 'No',
                    $interest->contacted_at?->format('Y-m-d H:i:s') ?? '',
                    $interest->created_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
