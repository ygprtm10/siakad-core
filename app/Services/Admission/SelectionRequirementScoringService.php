<?php

namespace App\Services\Admission;

use App\Enums\RequirementVerificationStatus;
use App\Enums\SelectionPassingStatus;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionRequirement;
use App\Models\Reference\RefSelectionType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Computes and resets administrative selection scores from verified applicant requirements
 * and synchronizes per-applicant requirement checklists.
 */
class SelectionRequirementScoringService
{
    public function __construct(
        private readonly SelectionScoreService $scoreService,
    ) {}

    /**
     * Calculate requirement points/completeness for the given applicants and write the
     * resulting score into their ADM (Seleksi Administrasi) selection record.
     *
     * @param  Collection<int, Applicant>  $applicants
     * @return array{processed: int, passed: int, failed: int}
     */
    public function generateScoresForApplicants(Collection $applicants): array
    {
        $admSelectionType = RefSelectionType::query()->where('code', 'ADM')->first();
        $admRequirementType = RefRequirementType::query()->where('code', 'ADM')->first();

        if ($admSelectionType === null || $applicants->isEmpty()) {
            return ['processed' => 0, 'passed' => 0, 'failed' => 0];
        }

        $processed = 0;
        $passed = 0;
        $failed = 0;

        DB::transaction(function () use (
            $applicants,
            $admSelectionType,
            $admRequirementType,
            &$processed,
            &$passed,
            &$failed,
        ): void {
            foreach ($applicants as $applicant) {
                $query = AdmissionApplicantRequirement::query()
                    ->where('admission_applicant_id', $applicant->getKey());

                if ($admRequirementType !== null) {
                    $query->where('ref_requirement_type_id', $admRequirementType->getKey());
                }

                $requirements = $query->get();
                $totalCount = $requirements->count();
                $acceptedRows = $requirements->filter(
                    static fn (AdmissionApplicantRequirement $row): bool => $row->verification_status === RequirementVerificationStatus::Accepted,
                );
                $acceptedCount = $acceptedRows->count();

                $totalPoints = $acceptedRows->sum(
                    static fn (AdmissionApplicantRequirement $row): float => (float) $row->requirement_points + (float) $row->choice_points,
                );

                if ($totalPoints > 0.0) {
                    $computedScore = min(100.00, round($totalPoints, 2));
                } else {
                    $computedScore = $totalCount > 0
                        ? round(($acceptedCount / $totalCount) * 100, 2)
                        : 0.00;
                }

                $isPassed = $totalCount > 0 && ($acceptedCount === $totalCount || $computedScore >= 60.00);
                $status = $isPassed ? SelectionPassingStatus::Passed : SelectionPassingStatus::Failed;

                $this->scoreService->upsertSelectionScore($applicant, $admSelectionType->getKey(), [
                    'score' => $computedScore,
                    'passing_status' => $status,
                    'notes' => __('spmb.selection.requirements.generated_note', [
                        'accepted' => $acceptedCount,
                        'total' => $totalCount,
                    ]),
                ]);

                $processed++;

                if ($isPassed) {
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
     * Clear/reset generated ADM completeness scores for the given applicants.
     *
     * @param  Collection<int, Applicant>  $applicants
     */
    public function cancelScoresForApplicants(Collection $applicants): int
    {
        $admSelectionType = RefSelectionType::query()->where('code', 'ADM')->first();

        if ($admSelectionType === null || $applicants->isEmpty()) {
            return 0;
        }

        $applicantIds = $applicants->pluck('id')->all();
        $affected = 0;

        DB::transaction(function () use ($applicants, $applicantIds, $admSelectionType, &$affected): void {
            $affected = AdmissionApplicantSelection::query()
                ->whereIn('admission_applicant_id', $applicantIds)
                ->where('ref_selection_type_id', $admSelectionType->getKey())
                ->update([
                    'score' => null,
                    'passing_status' => SelectionPassingStatus::Pending->value,
                    'notes' => null,
                ]);

            foreach ($applicants as $applicant) {
                $this->scoreService->syncApplicantAggregateScore($applicant);
            }
        });

        return $affected;
    }

    /**
     * Ensure checklist rows exist for the applicant and given requirement stage type,
     * based on the applicant's track configuration or the master requirement mappings.
     */
    public function ensureChecklistForApplicant(Applicant $applicant, int $requirementTypeId): int
    {
        $created = 0;

        $trackRequirementIds = AdmissionTrackRequirement::query()
            ->where('admission_track_id', $applicant->admission_track_id)
            ->where('ref_requirement_type_id', $requirementTypeId)
            ->pluck('ref_selection_requirement_id')
            ->all();

        $requirements = $trackRequirementIds !== []
            ? RefSelectionRequirement::query()->whereIn('id', $trackRequirementIds)->orderBy('name')->get()
            : RefSelectionRequirement::query()
                ->where(static function ($query) use ($requirementTypeId): void {
                    $query->where('ref_requirement_type_id', $requirementTypeId)
                        ->orWhereHas(
                            'requirementTypes',
                            static fn ($sub) => $sub->where('ref_requirement_types.id', $requirementTypeId),
                        );
                })
                ->orderBy('name')
                ->get();

        foreach ($requirements as $requirement) {
            $exists = AdmissionApplicantRequirement::query()
                ->where('admission_applicant_id', $applicant->getKey())
                ->where('ref_selection_requirement_id', $requirement->getKey())
                ->exists();

            if ($exists) {
                continue;
            }

            AdmissionApplicantRequirement::query()->create([
                'admission_applicant_id' => $applicant->getKey(),
                'ref_requirement_type_id' => $requirementTypeId,
                'ref_selection_requirement_id' => $requirement->getKey(),
                'verification_status' => RequirementVerificationStatus::Pending->value,
                'requirement_points' => (float) $requirement->points,
                'choice_points' => 0.00,
            ]);

            $created++;
        }

        return $created;
    }
}
