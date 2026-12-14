<?php

namespace App\Services\Admission;

use App\Enums\ApplicantStatus;
use App\Enums\ProgramRecommendationStatus;
use App\Mail\GraduationDecisionMail;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\Applicant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Handles SEVIMA Rekomendasi Prodi (list_kelulusan) business logic:
 * quota summaries, manual status overrides, score/quota-based recommendations,
 * validation & applicant program sync, and graduation email dispatch.
 */
class ProgramRecommendationService
{
    /**
     * Idempotently ensure choice rows (PIL 1, PIL 2) exist for an applicant from their selected study programs.
     */
    public function ensureChoicesForApplicant(Applicant $applicant): int
    {
        $created = 0;
        $programMap = [];

        if ($applicant->first_choice_program_id !== null) {
            $programMap[1] = (int) $applicant->first_choice_program_id;
        }

        $secondProgramId = $applicant->second_choice_program_id ?? $applicant->second_study_program_id;
        if ($secondProgramId !== null) {
            $programMap[2] = (int) $secondProgramId;
        }

        $score = $this->resolveApplicantScore($applicant);

        foreach ($programMap as $choiceNumber => $programId) {
            $exists = AdmissionApplicantChoice::query()
                ->where('admission_applicant_id', $applicant->getKey())
                ->where('choice_number', $choiceNumber)
                ->exists();

            if ($exists) {
                continue;
            }

            $isPreAccepted = $applicant->accepted_program_id !== null
                && (int) $applicant->accepted_program_id === $programId
                && in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Enrolled], true);

            AdmissionApplicantChoice::query()->create([
                'admission_applicant_id' => $applicant->getKey(),
                'choice_number' => $choiceNumber,
                'ref_study_program_id' => $programId,
                'final_score' => $score,
                'recommendation_status' => $isPreAccepted
                    ? ProgramRecommendationStatus::Accepted
                    : ProgramRecommendationStatus::Pending,
                'is_reserve' => false,
                'is_validated' => $isPreAccepted,
                'is_email_sent' => false,
            ]);

            $created++;
        }

        return $created;
    }

    /**
     * Build quota summary rows (Program Studi, Kuota, Diterima, Sisa Kuota) for the Kuota modal.
     *
     * @return list<array{track_name: string, program_name: string, quota: int|null, accepted: int, remaining: int|null}>
     */
    public function getQuotaSummary(
        ?int $academicPeriodId = null,
        ?int $refWaveId = null,
        ?int $refTrackId = null,
        ?int $refLearningSystemId = null,
        ?int $studyProgramId = null,
    ): array {
        $distributions = AdmissionTrackStudyProgram::query()
            ->with(['track.wave.academicPeriod', 'studyProgram'])
            ->when(
                $academicPeriodId !== null,
                static fn (Builder $query): Builder => $query->whereHas(
                    'track.wave',
                    static fn (Builder $waveQuery): Builder => $waveQuery->where('academic_period_id', $academicPeriodId),
                ),
            )
            ->when(
                $refWaveId !== null,
                static fn (Builder $query): Builder => $query->whereHas(
                    'track',
                    static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_admission_wave_id', $refWaveId),
                ),
            )
            ->when(
                $refTrackId !== null,
                static fn (Builder $query): Builder => $query->whereHas(
                    'track',
                    static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_admission_track_id', $refTrackId),
                ),
            )
            ->when(
                $refLearningSystemId !== null,
                static fn (Builder $query): Builder => $query->whereHas(
                    'track',
                    static fn (Builder $trackQuery): Builder => $trackQuery->where('ref_learning_system_id', $refLearningSystemId),
                ),
            )
            ->when(
                $studyProgramId !== null,
                static fn (Builder $query): Builder => $query->where('ref_study_program_id', $studyProgramId),
            )
            ->orderBy('admission_track_id')
            ->orderBy('ref_study_program_id')
            ->get();

        $acceptedCounts = AdmissionApplicantChoice::query()
            ->join('admission_applicants', 'admission_applicants.id', '=', 'admission_applicant_choices.admission_applicant_id')
            ->where('admission_applicant_choices.recommendation_status', ProgramRecommendationStatus::Accepted->value)
            ->selectRaw('admission_applicants.admission_track_id, admission_applicant_choices.ref_study_program_id, COUNT(*) as accepted_total')
            ->groupBy('admission_applicants.admission_track_id', 'admission_applicant_choices.ref_study_program_id')
            ->get()
            ->mapWithKeys(static fn ($row): array => [
                sprintf('%d:%d', (int) $row->admission_track_id, (int) $row->ref_study_program_id) => (int) $row->accepted_total,
            ])
            ->all();

        $rows = [];

        foreach ($distributions as $distribution) {
            $key = sprintf('%d:%d', (int) $distribution->admission_track_id, (int) $distribution->ref_study_program_id);
            $accepted = $acceptedCounts[$key] ?? 0;
            $quota = $distribution->quota !== null ? (int) $distribution->quota : null;
            $remaining = $quota !== null ? max(0, $quota - $accepted) : null;

            $rows[] = [
                'track_name' => (string) ($distribution->track?->name ?? '-'),
                'program_name' => $distribution->formatted_program_name,
                'quota' => $quota,
                'accepted' => $accepted,
                'remaining' => $remaining,
            ];
        }

        return $rows;
    }

    /**
     * Manually set recommendation_status (Set Diterima / Set Ditolak) on unvalidated choice rows.
     *
     * @param  Collection<int, AdmissionApplicantChoice>  $choices
     */
    public function setStatus(Collection $choices, ProgramRecommendationStatus $status): int
    {
        if ($choices->isEmpty()) {
            return 0;
        }

        $updated = 0;

        DB::transaction(function () use ($choices, $status, &$updated): void {
            foreach ($choices as $choice) {
                $fresh = AdmissionApplicantChoice::query()->lockForUpdate()->find($choice->getKey());

                if ($fresh === null || $fresh->is_validated) {
                    continue;
                }

                $fresh->forceFill([
                    'recommendation_status' => $status,
                    'is_reserve' => $status === ProgramRecommendationStatus::Reserve,
                ])->save();

                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Evaluate unvalidated choice rows against AdmissionTrackStudyProgram passing_grade and remaining quota
     * across PIL 1 -> 2 -> 3, setting recommendation_status with is_validated = false.
     *
     * @param  Collection<int, AdmissionApplicantChoice>  $choices
     * @return array{processed: int, accepted: int, rejected: int, skipped_validated: int}
     */
    public function generateRecommendations(Collection $choices): array
    {
        if ($choices->isEmpty()) {
            return ['processed' => 0, 'accepted' => 0, 'rejected' => 0, 'skipped_validated' => 0];
        }

        $processed = 0;
        $accepted = 0;
        $rejected = 0;
        $skippedValidated = 0;

        DB::transaction(function () use (
            $choices,
            &$processed,
            &$accepted,
            &$rejected,
            &$skippedValidated,
        ): void {
            $choiceIds = $choices->pluck('id')->all();

            /** @var Collection<int, AdmissionApplicantChoice> $loadedChoices */
            $loadedChoices = AdmissionApplicantChoice::query()
                ->with(['applicant.applicantSelections'])
                ->whereIn('id', $choiceIds)
                ->lockForUpdate()
                ->get();

            $unvalidated = $loadedChoices->filter(static fn (AdmissionApplicantChoice $item): bool => ! $item->is_validated);
            $skippedValidated = $loadedChoices->count() - $unvalidated->count();

            if ($unvalidated->isEmpty()) {
                return;
            }

            $trackIds = $unvalidated
                ->map(static fn (AdmissionApplicantChoice $item): ?int => $item->applicant?->admission_track_id)
                ->filter()
                ->unique()
                ->values()
                ->all();

            $distributions = AdmissionTrackStudyProgram::query()
                ->whereIn('admission_track_id', $trackIds)
                ->get()
                ->keyBy(static fn (AdmissionTrackStudyProgram $dist): string => sprintf(
                    '%d:%d',
                    (int) $dist->admission_track_id,
                    (int) $dist->ref_study_program_id,
                ));

            // Count already-validated accepted seats per (track, study_program) so quota is respected strictly.
            $occupiedSeats = AdmissionApplicantChoice::query()
                ->join('admission_applicants', 'admission_applicants.id', '=', 'admission_applicant_choices.admission_applicant_id')
                ->whereIn('admission_applicants.admission_track_id', $trackIds)
                ->where('admission_applicant_choices.is_validated', true)
                ->where('admission_applicant_choices.recommendation_status', ProgramRecommendationStatus::Accepted->value)
                ->selectRaw('admission_applicants.admission_track_id, admission_applicant_choices.ref_study_program_id, COUNT(*) as occupied_total')
                ->groupBy('admission_applicants.admission_track_id', 'admission_applicant_choices.ref_study_program_id')
                ->get()
                ->mapWithKeys(static fn ($row): array => [
                    sprintf('%d:%d', (int) $row->admission_track_id, (int) $row->ref_study_program_id) => (int) $row->occupied_total,
                ])
                ->all();

            /** @var array<string, int|null> $remainingQuotas */
            $remainingQuotas = [];
            foreach ($distributions as $key => $dist) {
                if ($dist->quota === null) {
                    $remainingQuotas[$key] = null;
                } else {
                    $remainingQuotas[$key] = max(0, (int) $dist->quota - ($occupiedSeats[$key] ?? 0));
                }
            }

            // Identify applicants who already hold a validated Accepted choice.
            $applicantIds = $unvalidated->pluck('admission_applicant_id')->unique()->values()->all();
            $alreadyAcceptedApplicantIds = AdmissionApplicantChoice::query()
                ->whereIn('admission_applicant_id', $applicantIds)
                ->where('is_validated', true)
                ->where('recommendation_status', ProgramRecommendationStatus::Accepted->value)
                ->pluck('admission_applicant_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $alreadyAcceptedLookup = array_flip($alreadyAcceptedApplicantIds);

            // Rank applicants by highest effective score descending so top scorers get priority for limited quotas.
            $groupedByApplicant = $unvalidated
                ->groupBy('admission_applicant_id')
                ->sortByDesc(function (Collection $applicantChoices): array {
                    /** @var AdmissionApplicantChoice $first */
                    $first = $applicantChoices->first();
                    $maxScore = $applicantChoices->max(fn (AdmissionApplicantChoice $c): float => $this->resolveChoiceScore($c));

                    return [$maxScore, -1 * (int) $first->admission_applicant_id];
                });

            foreach ($groupedByApplicant as $applicantId => $applicantChoices) {
                $placed = isset($alreadyAcceptedLookup[(int) $applicantId]);

                /** @var Collection<int, AdmissionApplicantChoice> $orderedChoices */
                $orderedChoices = $applicantChoices->sortBy('choice_number')->values();

                foreach ($orderedChoices as $choice) {
                    $score = $this->resolveChoiceScore($choice);
                    $trackId = (int) ($choice->applicant?->admission_track_id ?? 0);
                    $programId = (int) $choice->ref_study_program_id;
                    $quotaKey = sprintf('%d:%d', $trackId, $programId);

                    /** @var AdmissionTrackStudyProgram|null $distribution */
                    $distribution = $distributions->get($quotaKey);
                    $passingGrade = (float) ($distribution?->passing_grade ?? 0.0);
                    $hasQuota = ! array_key_exists($quotaKey, $remainingQuotas)
                        || $remainingQuotas[$quotaKey] === null
                        || $remainingQuotas[$quotaKey] > 0;

                    if (! $placed && $score >= $passingGrade && $hasQuota) {
                        $choice->forceFill([
                            'final_score' => $score,
                            'recommendation_status' => ProgramRecommendationStatus::Accepted,
                            'is_reserve' => false,
                            'is_validated' => false,
                        ])->save();

                        if (array_key_exists($quotaKey, $remainingQuotas) && $remainingQuotas[$quotaKey] !== null) {
                            $remainingQuotas[$quotaKey]--;
                        }

                        $placed = true;
                        $accepted++;
                    } else {
                        $choice->forceFill([
                            'final_score' => $score,
                            'recommendation_status' => ProgramRecommendationStatus::Rejected,
                            'is_reserve' => false,
                            'is_validated' => false,
                        ])->save();

                        $rejected++;
                    }

                    $processed++;
                }
            }
        });

        return [
            'processed' => $processed,
            'accepted' => $accepted,
            'rejected' => $rejected,
            'skipped_validated' => $skippedValidated,
        ];
    }

    /**
     * Reset unvalidated (is_validated = false) recommendations back to pending.
     *
     * @param  Collection<int, AdmissionApplicantChoice>  $choices
     */
    public function cancelRecommendations(Collection $choices): int
    {
        if ($choices->isEmpty()) {
            return 0;
        }

        return AdmissionApplicantChoice::query()
            ->whereIn('id', $choices->pluck('id')->all())
            ->where('is_validated', false)
            ->where('recommendation_status', '!=', ProgramRecommendationStatus::Pending->value)
            ->update([
                'recommendation_status' => ProgramRecommendationStatus::Pending->value,
                'is_reserve' => false,
            ]);
    }

    /**
     * Lock non-pending recommendations (is_validated = true) and sync accepted_program_id on AdmissionApplicant.
     *
     * @param  Collection<int, AdmissionApplicantChoice>  $choices
     * @return array{validated: int, applicants_synced: int}
     */
    public function validateRecommendations(Collection $choices): array
    {
        if ($choices->isEmpty()) {
            return ['validated' => 0, 'applicants_synced' => 0];
        }

        $validated = 0;
        $affectedApplicantIds = [];

        DB::transaction(function () use ($choices, &$validated, &$affectedApplicantIds): void {
            $lockedChoices = AdmissionApplicantChoice::query()
                ->whereIn('id', $choices->pluck('id')->all())
                ->where('is_validated', false)
                ->where('recommendation_status', '!=', ProgramRecommendationStatus::Pending->value)
                ->lockForUpdate()
                ->get();

            foreach ($lockedChoices as $choice) {
                $choice->forceFill(['is_validated' => true])->save();
                $affectedApplicantIds[(int) $choice->admission_applicant_id] = true;
                $validated++;
            }

            foreach (array_keys($affectedApplicantIds) as $applicantId) {
                $applicant = Applicant::query()->lockForUpdate()->find($applicantId);

                if ($applicant !== null) {
                    $this->syncApplicantFromValidatedChoices($applicant);
                }
            }
        });

        return [
            'validated' => $validated,
            'applicants_synced' => count($affectedApplicantIds),
        ];
    }

    /**
     * Run Generate Rekomendasi followed immediately by Validasi in a single atomic transaction.
     *
     * @param  Collection<int, AdmissionApplicantChoice>  $choices
     * @return array{processed: int, accepted: int, rejected: int, validated: int, applicants_synced: int}
     */
    public function autoRecommendAndValidate(Collection $choices): array
    {
        if ($choices->isEmpty()) {
            return [
                'processed' => 0,
                'accepted' => 0,
                'rejected' => 0,
                'validated' => 0,
                'applicants_synced' => 0,
            ];
        }

        return DB::transaction(function () use ($choices): array {
            $generated = $this->generateRecommendations($choices);
            $refreshed = AdmissionApplicantChoice::query()
                ->whereIn('id', $choices->pluck('id')->all())
                ->get();
            $validated = $this->validateRecommendations($refreshed);

            return [
                'processed' => $generated['processed'],
                'accepted' => $generated['accepted'],
                'rejected' => $generated['rejected'],
                'validated' => $validated['validated'],
                'applicants_synced' => $validated['applicants_synced'],
            ];
        });
    }

    /**
     * Dispatch graduation decision emails for validated choices and mark is_email_sent = true.
     *
     * @param  Collection<int, AdmissionApplicantChoice>  $choices
     * @return array{sent: int, skipped: int}
     */
    public function sendGraduationEmails(Collection $choices): array
    {
        if ($choices->isEmpty()) {
            return ['sent' => 0, 'skipped' => 0];
        }

        $loadedChoices = AdmissionApplicantChoice::query()
            ->with(['applicant.track', 'applicant.user', 'studyProgram'])
            ->whereIn('id', $choices->pluck('id')->all())
            ->where('is_validated', true)
            ->whereIn('recommendation_status', [
                ProgramRecommendationStatus::Accepted->value,
                ProgramRecommendationStatus::Rejected->value,
            ])
            ->orderBy('choice_number')
            ->get();

        $sent = 0;
        $skipped = 0;

        foreach ($loadedChoices->groupBy('admission_applicant_id') as $applicantChoices) {
            /** @var AdmissionApplicantChoice|null $primaryChoice */
            $primaryChoice = $applicantChoices->first(
                static fn (AdmissionApplicantChoice $item): bool => $item->recommendation_status === ProgramRecommendationStatus::Accepted,
            ) ?? $applicantChoices->first();

            if ($primaryChoice === null || $primaryChoice->applicant === null) {
                $skipped++;

                continue;
            }

            $email = trim((string) ($primaryChoice->applicant->email ?? $primaryChoice->applicant->user?->email ?? ''));

            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $skipped++;

                continue;
            }

            Mail::to($email)->send(new GraduationDecisionMail($primaryChoice));

            AdmissionApplicantChoice::query()
                ->whereIn('id', $applicantChoices->pluck('id')->all())
                ->update(['is_email_sent' => true]);

            $sent++;
        }

        return [
            'sent' => $sent,
            'skipped' => $skipped,
        ];
    }

    /**
     * Synchronize an applicant's accepted_program_id and status from their validated program choices.
     */
    public function syncApplicantFromValidatedChoices(Applicant $applicant): void
    {
        $allChoices = AdmissionApplicantChoice::query()
            ->where('admission_applicant_id', $applicant->getKey())
            ->orderBy('choice_number')
            ->get();

        $acceptedChoice = $allChoices->first(
            static fn (AdmissionApplicantChoice $item): bool => $item->is_validated
                && $item->recommendation_status === ProgramRecommendationStatus::Accepted,
        );

        if ($acceptedChoice !== null) {
            $updates = [
                'accepted_program_id' => $acceptedChoice->ref_study_program_id,
            ];

            if ($applicant->status !== ApplicantStatus::Enrolled) {
                $updates['status'] = ApplicantStatus::Passed;
                $updates['passed_at'] = $applicant->passed_at ?? now();
            }

            $applicant->forceFill($updates)->save();

            return;
        }

        $allValidatedRejected = $allChoices->isNotEmpty()
            && $allChoices->every(
                static fn (AdmissionApplicantChoice $item): bool => $item->is_validated
                    && $item->recommendation_status === ProgramRecommendationStatus::Rejected,
            );

        if ($allValidatedRejected && $applicant->status !== ApplicantStatus::Enrolled) {
            $applicant->forceFill([
                'accepted_program_id' => null,
                'status' => ApplicantStatus::Failed,
            ])->save();
        }
    }

    /**
     * Resolve the numeric evaluation score for a choice row (falling back to applicant aggregate scores).
     */
    private function resolveChoiceScore(AdmissionApplicantChoice $choice): float
    {
        if ($choice->final_score !== null) {
            return round((float) $choice->final_score, 2);
        }

        if ($choice->applicant !== null) {
            return $this->resolveApplicantScore($choice->applicant) ?? 0.00;
        }

        return 0.00;
    }

    /**
     * Resolve an applicant's aggregate selection score from selection_score or selection stages average.
     */
    private function resolveApplicantScore(Applicant $applicant): ?float
    {
        if ($applicant->selection_score !== null) {
            return round((float) $applicant->selection_score, 2);
        }

        $selections = $applicant->relationLoaded('applicantSelections')
            ? $applicant->applicantSelections
            : $applicant->applicantSelections()->get();

        $scored = $selections->filter(static fn ($item): bool => $item->score !== null);

        if ($scored->isEmpty()) {
            return null;
        }

        return round((float) $scored->avg('score'), 2);
    }
}
