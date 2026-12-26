<?php

namespace App\Services\Academic;

use App\Exceptions\AcademicException;
use App\Models\Academic\FinalThesis;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalThesisFinalGradeService
{
    public function __construct(
        private FinalThesisStageGradeService $stages,
        private GradeCalculationService $grades,
    ) {}

    public function state(FinalThesis $thesis): array
    {
        $state = $this->stages->state($thesis);
        $names = array_column($state['stages'], 'name');
        $score = $this->stages->preview($state);
        $letter = null;
        $error = is_numeric($score) ? null : $score;
        $program = $thesis->student->study_program_id;

        if (count(array_unique($names)) !== count($names)) {
            $error = __('academic.final_theses.stage_grades.duplicate');
        }
        if ($error === null) {
            try {
                $letter = $this->grades->resolveGradeScale((float) $score, $program)->grade_letter;
            } catch (AcademicException $e) {
                $error = $e->getMessage();
            }
        }

        return $state + [
            'program' => $program,
            'current_score' => $thesis->final_score,
            'current_letter' => $thesis->grade_letter,
            'score' => $error === null ? $score : null,
            'letter' => $letter,
            'error' => $error,
            'matches' => $error === null && $score === $thesis->final_score && $letter === $thesis->grade_letter,
        ];
    }

    public function save(FinalThesis $thesis, array $original): FinalThesis
    {
        return DB::transaction(function () use ($thesis, $original) {
            $current = FinalThesis::query()->lockForUpdate()->findOrFail($thesis->id);
            $state = $this->state($current);
            if ($current->status !== FinalThesis::STATUS_ACTIVE || $state != $original
                || $state['scores'] !== $original['scores'] || $state['current_score'] !== $original['current_score']) {
                throw ValidationException::withMessages(['grade' => __('academic.final_theses.final_grade.stale')]);
            }
            if ($state['error'] !== null) {
                throw ValidationException::withMessages(['grade' => $state['error']]);
            }

            $current->update(['final_score' => $state['score'], 'grade_letter' => $state['letter']]);

            return $current->refresh();
        });
    }
}
