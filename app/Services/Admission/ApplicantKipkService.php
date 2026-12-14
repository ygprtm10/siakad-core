<?php

namespace App\Services\Admission;

use App\Enums\KipkPassingStatus;
use App\Enums\RequirementVerificationStatus;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Evaluates and resets KIP-Kuliah (Bidikmisi) passing decisions from verified BM requirements.
 */
class ApplicantKipkService
{
    /**
     * Count accepted KIP-K (BM) requirements, aggregate their points, and decide passing status.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{processed: int, passed: int, failed: int}
     */
    public function processPassing(Collection $applicants, float $minimumPassingScore = 10.00): array
    {
        $bmType = RefRequirementType::query()->where('code', 'BM')->first();
        $processed = 0;
        $passed = 0;
        $failed = 0;

        DB::transaction(function () use (
            $applicants,
            $bmType,
            $minimumPassingScore,
            &$processed,
            &$passed,
            &$failed,
        ): void {
            foreach ($applicants as $applicant) {
                $acceptedRequirements = $bmType !== null
                    ? AdmissionApplicantRequirement::query()
                        ->where('admission_applicant_id', $applicant->getKey())
                        ->where('ref_requirement_type_id', $bmType->getKey())
                        ->where('verification_status', RequirementVerificationStatus::Accepted->value)
                        ->get()
                    : collect();

                $acceptedDocs = $acceptedRequirements->count();
                $totalScore = round((float) $acceptedRequirements->sum(
                    static fn (AdmissionApplicantRequirement $row): float => (float) $row->requirement_points + (float) $row->choice_points,
                ), 2);

                $isEligible = $acceptedDocs > 0 && $totalScore >= $minimumPassingScore;
                $status = $isEligible ? KipkPassingStatus::Passed : KipkPassingStatus::Failed;

                $applicant->forceFill([
                    'is_kipk_applicant' => true,
                    'kipk_accepted_docs' => $acceptedDocs,
                    'kipk_score' => $totalScore,
                    'kipk_status' => $status,
                ])->save();

                $processed++;

                if ($isEligible) {
                    $passed++;
                } else {
                    $failed++;
                }
            }
        });

        return [
            'processed' => $processed,
            'passed' => $passed,
            'failed' => $failed,
        ];
    }

    /**
     * Reset KIP-Kuliah passing status back to pending for the given applicants.
     *
     * @param  Collection<int, Applicant>  $applicants
     */
    public function cancelPassing(Collection $applicants): int
    {
        $ids = $applicants->pluck('id')->all();

        if ($ids === []) {
            return 0;
        }

        return Applicant::query()
            ->whereIn('id', $ids)
            ->update([
                'kipk_status' => KipkPassingStatus::Pending->value,
            ]);
    }
}
