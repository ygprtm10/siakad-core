<?php

namespace Database\Seeders;

use App\Enums\ApplicantStatus;
use App\Enums\ProgramRecommendationStatus;
use App\Models\Admission\AdmissionApplicantChoice;
use App\Models\Admission\Applicant;
use Illuminate\Database\Seeder;

/**
 * Idempotently populates AdmissionApplicantChoice rows (PIL 1, PIL 2) from existing
 * AdmissionApplicant records so Rekomendasi Prodi displays rich data immediately.
 */
class SpmbGraduationOperationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $applicants = Applicant::query()
            ->with(['applicantSelections'])
            ->orderBy('id')
            ->get();

        foreach ($applicants as $applicant) {
            $score = $applicant->selection_score !== null
                ? round((float) $applicant->selection_score, 2)
                : ($applicant->applicantSelections->whereNotNull('score')->isNotEmpty()
                    ? round((float) $applicant->applicantSelections->whereNotNull('score')->avg('score'), 2)
                    : null);

            $choices = [];

            if ($applicant->first_choice_program_id !== null) {
                $choices[1] = (int) $applicant->first_choice_program_id;
            }

            $secondProgramId = $applicant->second_choice_program_id ?? $applicant->second_study_program_id;
            if ($secondProgramId !== null) {
                $choices[2] = (int) $secondProgramId;
            }

            $isValidatedPassed = in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Enrolled], true)
                && $applicant->accepted_program_id !== null;

            foreach ($choices as $choiceNumber => $programId) {
                if ($isValidatedPassed) {
                    $isAcceptedChoice = (int) $applicant->accepted_program_id === $programId;
                    $status = $isAcceptedChoice
                        ? ProgramRecommendationStatus::Accepted
                        : ProgramRecommendationStatus::Rejected;
                    $isValidated = true;
                } else {
                    $status = ProgramRecommendationStatus::Pending;
                    $isValidated = false;
                }

                AdmissionApplicantChoice::query()->updateOrCreate(
                    [
                        'admission_applicant_id' => $applicant->getKey(),
                        'choice_number' => $choiceNumber,
                    ],
                    [
                        'ref_study_program_id' => $programId,
                        'final_score' => $score,
                        'recommendation_status' => $status,
                        'is_reserve' => false,
                        'is_validated' => $isValidated,
                        'is_email_sent' => false,
                    ],
                );
            }
        }
    }
}
