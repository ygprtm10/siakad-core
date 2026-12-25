<?php

namespace App\Services\Academic;

use App\Models\Academic\FinalThesis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FinalThesisStageGradeService
{
    public function __construct(private FinalThesisService $theses) {}

    public function state(FinalThesis $thesis): array
    {
        $stages = $this->theses->resolveActiveStageDefinitions($thesis);
        $scores = array_map(fn ($stage) => $thesis->stage_grades[$stage['name']] ?? null, $stages);

        return compact('stages', 'scores');
    }

    public function preview(array $state): string
    {
        $total = $weighted = 0;
        $missing = false;
        foreach ($state['stages'] as $i => $stage) {
            $weight = (int) round($stage['weight_pct'] * 100);
            if ($weight < 0 || $weight > 10000) {
                return __('academic.final_theses.stage_grades.weights');
            }
            $total += $weight;
            $score = $state['scores'][$i] ?? null;
            if ($weight > 0 && $score === null) {
                $missing = true;
            }
            $weighted += $weight * (int) round((float) $score * 100);
        }

        if ($total !== 10000) {
            return __('academic.final_theses.stage_grades.weights');
        }

        return $missing
            ? __('academic.final_theses.stage_grades.incomplete')
            : number_format($weighted / 1000000, 2, '.', '');
    }

    public function save(FinalThesis $thesis, array $scores, array $original): FinalThesis
    {
        Validator::make(['data' => ['scores' => $scores]], [
            'data.scores' => ['required', 'array', 'list', 'size:'.count($original['stages'])],
            'data.scores.*' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
        ])->validate();

        return DB::transaction(function () use ($thesis, $scores, $original) {
            $current = FinalThesis::query()->lockForUpdate()->findOrFail($thesis->id);
            $state = $this->state($current);
            if ($current->status !== FinalThesis::STATUS_ACTIVE || $state['stages'] != $original['stages']
                || $state['scores'] !== $original['scores']) {
                throw ValidationException::withMessages(['data.scores' => __('academic.final_theses.stage_grades.stale')]);
            }

            $names = array_column($state['stages'], 'name');
            if (count(array_unique($names)) !== count($names)) {
                throw ValidationException::withMessages(['data.scores' => __('academic.final_theses.stage_grades.duplicate')]);
            }

            // Keep scores of retired stages when the active stage list changes.
            $grades = $current->stage_grades ?? [];
            foreach ($names as $i => $name) {
                if (blank($scores[$i])) {
                    unset($grades[$name]);
                } else {
                    $grades[$name] = number_format((float) $scores[$i], 2, '.', '');
                }
            }
            $current->update(['stage_grades' => $grades]);

            return $current->refresh();
        });
    }
}
