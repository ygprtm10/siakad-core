<?php

namespace App\Services\Academic;

use App\Enums\FeeBlockingStage;
use App\Enums\FinalProjectStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\FinalProject;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Services\Finance\AcademicBlockingService;
use App\Settings\AcademicSettings;

/**
 * Evaluates all Judicium (Yudisium) clearance requirements: minimum earned SKS, minimum IPK,
 * passing thesis defense grade, finance clearance via AcademicBlockingService, and library clearance flag.
 */
class GraduationEligibilityService
{
    public function __construct(
        private readonly AcademicSettings $academicSettings,
        private readonly GradeCalculationService $gradeCalculationService,
        private readonly AcademicBlockingService $academicBlockingService,
    ) {}

    /**
     * Evaluate the complete Judicium clearance checklist for a student.
     *
     * @return array{
     *     eligible: bool,
     *     earned_credits: int,
     *     min_graduation_credits: int,
     *     credits_met: bool,
     *     cumulative_gpa: float,
     *     min_graduation_gpa: float,
     *     gpa_met: bool,
     *     final_project: FinalProject|null,
     *     thesis_passed: bool,
     *     finance_clearance: array<string, mixed>,
     *     finance_cleared: bool,
     *     library_cleared: bool,
     *     missing_requirements: list<string>
     * }
     */
    public function evaluate(
        Student $student,
        ?Graduation $graduation = null,
        ?AcademicPeriod $period = null,
    ): array {
        $resolvedGraduation = $graduation ?? $student->graduation()->first();
        $resolvedPeriod = $period ?? $resolvedGraduation?->academicPeriod;

        $cumulative = $this->gradeCalculationService->calculateCumulativeGpa($student);
        $earnedCredits = (int) $cumulative['earned_credits'];
        $cumulativeGpa = round((float) $cumulative['cumulative_gpa'], 2);

        $minCredits = (int) $this->academicSettings->min_graduation_credits;
        $minGpa = round((float) $this->academicSettings->min_graduation_gpa, 2);

        $creditsMet = $earnedCredits >= $minCredits;
        $gpaMet = $cumulativeGpa >= $minGpa;

        /** @var FinalProject|null $passingProject */
        $passingProject = FinalProject::query()
            ->where('student_id', $student->getKey())
            ->where('status', FinalProjectStatus::Passed->value)
            ->where('is_passing', true)
            ->whereNotNull('final_score')
            ->latest('id')
            ->first();

        $latestProject = $passingProject ?? FinalProject::query()
            ->where('student_id', $student->getKey())
            ->latest('id')
            ->first();

        $thesisPassed = $passingProject !== null && $passingProject->hasPassingDefense();

        $financeCheck = $this->academicBlockingService->check(
            $student,
            FeeBlockingStage::Graduation,
            $resolvedPeriod,
        );
        $financeCleared = (bool) $financeCheck['eligible'];
        $libraryCleared = (bool) ($resolvedGraduation?->library_cleared ?? false);

        $missing = [];

        if (! $creditsMet) {
            $missing[] = __('academic.graduations.checklist.missing_credits', [
                'earned' => $earnedCredits,
                'required' => $minCredits,
            ]);
        }

        if (! $gpaMet) {
            $missing[] = __('academic.graduations.checklist.missing_gpa', [
                'gpa' => number_format($cumulativeGpa, 2),
                'required' => number_format($minGpa, 2),
            ]);
        }

        if (! $thesisPassed) {
            $missing[] = __('academic.graduations.checklist.missing_thesis');
        }

        if (! $financeCleared) {
            $missing[] = __('academic.graduations.checklist.missing_finance', [
                'reason' => (string) ($financeCheck['reason'] ?? ''),
            ]);
        }

        if (! $libraryCleared) {
            $missing[] = __('academic.graduations.checklist.missing_library');
        }

        return [
            'eligible' => $missing === [],
            'earned_credits' => $earnedCredits,
            'min_graduation_credits' => $minCredits,
            'credits_met' => $creditsMet,
            'cumulative_gpa' => $cumulativeGpa,
            'min_graduation_gpa' => $minGpa,
            'gpa_met' => $gpaMet,
            'final_project' => $latestProject,
            'thesis_passed' => $thesisPassed,
            'finance_clearance' => $financeCheck,
            'finance_cleared' => $financeCleared,
            'library_cleared' => $libraryCleared,
            'missing_requirements' => $missing,
        ];
    }

    /**
     * Assert that all Judicium graduation clearances are satisfied, throwing AcademicException otherwise.
     *
     * @return array<string, mixed>
     */
    public function assertEligible(
        Student $student,
        Graduation $graduation,
        ?AcademicPeriod $period = null,
    ): array {
        $result = $this->evaluate($student, $graduation, $period);

        if (! $result['eligible']) {
            throw new AcademicException(__('academic.errors.graduation_requirements_incomplete', [
                'reasons' => implode(' ', $result['missing_requirements']),
            ]));
        }

        return $result;
    }
}
