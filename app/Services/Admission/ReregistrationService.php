<?php

namespace App\Services\Admission;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\FeeBlockingStage;
use App\Enums\InvoiceStatus;
use App\Models\Admission\Applicant;
use App\Models\Admission\DocumentType;
use App\Models\Finance\Invoice;

/**
 * Evaluates and synchronizes applicant re-registration completion state.
 */
class ReregistrationService
{
    /**
     * Determine whether all required re-registration documents are uploaded and verified.
     */
    public function hasVerifiedReregistrationDocuments(Applicant $applicant): bool
    {
        $requiredTypeIds = DocumentType::query()
            ->forStage(AdmissionDocumentStage::Reregistration)
            ->where('is_required', true)
            ->pluck('id');

        if ($requiredTypeIds->isEmpty()) {
            return true;
        }

        $verifiedCount = $applicant->documents()
            ->whereIn('document_type_id', $requiredTypeIds)
            ->where('verification_status', DocumentVerificationStatus::Verified->value)
            ->count();

        return $verifiedCount >= $requiredTypeIds->count();
    }

    /**
     * Determine whether the applicant's re-registration fee requirement is paid or waived.
     */
    public function hasSettledReregistrationFee(Applicant $applicant): bool
    {
        $applicant->loadMissing('wave');

        $reregistrationInvoices = Invoice::query()
            ->where('applicant_id', $applicant->getKey())
            ->where('blocking_stage', FeeBlockingStage::Reregistration->value)
            ->whereNotIn('status', [InvoiceStatus::Cancelled->value, InvoiceStatus::Expired->value])
            ->get();

        $hasUnpaid = $reregistrationInvoices->contains(
            static fn (Invoice $invoice): bool => $invoice->status === InvoiceStatus::Unpaid,
        );

        if ($hasUnpaid) {
            return false;
        }

        $hasSettled = $reregistrationInvoices->contains(
            static fn (Invoice $invoice): bool => $invoice->status->isSettled(),
        );

        $waveFee = (float) ($applicant->wave?->reregistration_fee ?? 0);

        if ($waveFee > 0) {
            return $hasSettled;
        }

        return true;
    }

    /**
     * Evaluate re-registration requirements and persist the applicant's is_reregistered flag.
     */
    public function evaluateAndSync(Applicant $applicant): Applicant
    {
        $applicant->refresh();

        if ($applicant->status === ApplicantStatus::Enrolled) {
            return $applicant;
        }

        $isCompleted = $applicant->status === ApplicantStatus::Passed
            && $this->hasSettledReregistrationFee($applicant)
            && $this->hasVerifiedReregistrationDocuments($applicant);

        if ($isCompleted && ! $applicant->is_reregistered) {
            $applicant->forceFill([
                'is_reregistered' => true,
                'reregistered_at' => now(),
            ])->save();
        } elseif (! $isCompleted && $applicant->is_reregistered) {
            $applicant->forceFill([
                'is_reregistered' => false,
                'reregistered_at' => null,
            ])->save();
        }

        return $applicant->refresh();
    }
}
