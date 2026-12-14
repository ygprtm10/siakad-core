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
 * Handles UKT group calculation, cancellation, and validation workflows for SPMB applicants.
 */
class ApplicantUktService
{
    public const GROUP_KIPK = 'UKT KIP Kuliah';

    /**
     * Ordered UKT group brackets mapping socioeconomic scores to tuition amounts.
     *
     * @return list<array{name: string, max_score: float|null, amount: float}>
     */
    public function getBrackets(): array
    {
        return [
            ['name' => 'Kelompok UKT 1', 'max_score' => 20.00, 'amount' => 500000.00],
            ['name' => 'Kelompok UKT 2', 'max_score' => 40.00, 'amount' => 1000000.00],
            ['name' => 'Kelompok UKT 3', 'max_score' => 60.00, 'amount' => 2500000.00],
            ['name' => 'Kelompok UKT 4', 'max_score' => 80.00, 'amount' => 4000000.00],
            ['name' => 'Kelompok UKT 5', 'max_score' => null, 'amount' => 5500000.00],
        ];
    }

    /**
     * Return selectable UKT group labels for filters and edit forms.
     *
     * @return array<string, string>
     */
    public function getGroupOptions(): array
    {
        $options = [
            self::GROUP_KIPK => self::GROUP_KIPK,
        ];

        foreach ($this->getBrackets() as $bracket) {
            $options[$bracket['name']] = $bracket['name'];
        }

        return $options;
    }

    /**
     * Resolve default tuition amount for a given UKT group name.
     */
    public function resolveAmountForGroup(?string $groupName): ?float
    {
        if (! filled($groupName)) {
            return null;
        }

        if ($groupName === self::GROUP_KIPK) {
            return 0.00;
        }

        foreach ($this->getBrackets() as $bracket) {
            if ($bracket['name'] === $groupName) {
                return $bracket['amount'];
            }
        }

        return null;
    }

    /**
     * Determine UKT group name and tuition amount for an applicant based on score and KIP-K status.
     *
     * @return array{group_name: string, amount: float}
     */
    public function resolveGroupForApplicant(Applicant $applicant, float $score): array
    {
        if ($applicant->kipk_status === KipkPassingStatus::Passed) {
            return [
                'group_name' => self::GROUP_KIPK,
                'amount' => 0.00,
            ];
        }

        foreach ($this->getBrackets() as $bracket) {
            if ($bracket['max_score'] === null || $score <= $bracket['max_score']) {
                return [
                    'group_name' => $bracket['name'],
                    'amount' => $bracket['amount'],
                ];
            }
        }

        return [
            'group_name' => 'Kelompok UKT 5',
            'amount' => 5500000.00,
        ];
    }

    /**
     * Count accepted UKT requirements, sum their points, and assign UKT group & amount
     * for all unvalidated applicants in the collection.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{processed: int, skipped_validated: int}
     */
    public function generateUkt(Collection $applicants): array
    {
        $uktType = RefRequirementType::query()->where('code', 'UKT')->first();
        $processed = 0;
        $skippedValidated = 0;

        DB::transaction(function () use ($applicants, $uktType, &$processed, &$skippedValidated): void {
            foreach ($applicants as $applicant) {
                if ($applicant->is_ukt_validated) {
                    $skippedValidated++;

                    continue;
                }

                $acceptedRequirements = $uktType !== null
                    ? AdmissionApplicantRequirement::query()
                        ->where('admission_applicant_id', $applicant->getKey())
                        ->where('ref_requirement_type_id', $uktType->getKey())
                        ->where('verification_status', RequirementVerificationStatus::Accepted->value)
                        ->get()
                    : collect();

                $acceptedDocs = $acceptedRequirements->count();
                $totalScore = round((float) $acceptedRequirements->sum(
                    static fn (AdmissionApplicantRequirement $row): float => (float) $row->requirement_points + (float) $row->choice_points,
                ), 2);

                $resolved = $this->resolveGroupForApplicant($applicant, $totalScore);

                $applicant->forceFill([
                    'ukt_accepted_docs' => $acceptedDocs,
                    'ukt_score' => $totalScore,
                    'ukt_group_name' => $resolved['group_name'],
                    'ukt_amount' => $resolved['amount'],
                ])->save();

                $processed++;
            }
        });

        return [
            'processed' => $processed,
            'skipped_validated' => $skippedValidated,
        ];
    }

    /**
     * Reset unvalidated UKT calculations back to 0 / null.
     *
     * @param  Collection<int, Applicant>  $applicants
     */
    public function cancelUkt(Collection $applicants): int
    {
        $ids = $applicants
            ->filter(static fn (Applicant $applicant): bool => ! $applicant->is_ukt_validated)
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return 0;
        }

        return Applicant::query()
            ->whereIn('id', $ids)
            ->where('is_ukt_validated', false)
            ->update([
                'ukt_accepted_docs' => 0,
                'ukt_score' => null,
                'ukt_group_name' => null,
                'ukt_amount' => null,
            ]);
    }

    /**
     * Validate UKT assignments for applicants that already have an assigned UKT group.
     *
     * @param  Collection<int, Applicant>  $applicants
     */
    public function validateUkt(Collection $applicants): int
    {
        $ids = $applicants
            ->filter(static fn (Applicant $applicant): bool => filled($applicant->ukt_group_name))
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return 0;
        }

        return Applicant::query()
            ->whereIn('id', $ids)
            ->whereNotNull('ukt_group_name')
            ->where('ukt_group_name', '!=', '')
            ->update([
                'is_ukt_validated' => true,
            ]);
    }

    /**
     * Revoke UKT validation for the given applicants.
     *
     * @param  Collection<int, Applicant>  $applicants
     */
    public function cancelValidation(Collection $applicants): int
    {
        $ids = $applicants->pluck('id')->all();

        if ($ids === []) {
            return 0;
        }

        return Applicant::query()
            ->whereIn('id', $ids)
            ->update([
                'is_ukt_validated' => false,
            ]);
    }
}
