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

        $components = [];
        foreach ($stages as $i => $stage) {
            foreach ($stage['elements'] ?? [] as $j => $element) {
                $components[$i][$j] = $thesis->element_scores[$stage['name']][$element['name']] ?? null;
            }
        }

        return compact('stages', 'scores', 'components');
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

    public function save(FinalThesis $thesis, array $scores, array $original, array $components = []): FinalThesis
    {
        foreach ($original['components'] as $i => $values) {
            $scores[$i] = null;
        }
        ksort($scores);
        Validator::make(['data' => compact('scores', 'components')], [
            'data.components.*' => ['array'],
            'data.components.*.*' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
            'data.scores' => ['required', 'array', 'list', 'size:'.count($original['stages'])],
            'data.scores.*' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,100'],
        ])->validate();

        return DB::transaction(function () use ($thesis, $scores, $original, $components) {
            $current = FinalThesis::query()->lockForUpdate()->findOrFail($thesis->id);
            $state = $this->state($current);
            if ($current->status !== FinalThesis::STATUS_ACTIVE || $state['stages'] != $original['stages']
                || $state['components'] !== $original['components'] || $state['scores'] !== $original['scores']) {
                throw ValidationException::withMessages(['data.scores' => __('academic.final_theses.stage_grades.stale')]);
            }

            $names = array_column($state['stages'], 'name');
            if (count(array_unique($names)) !== count($names)) {
                throw ValidationException::withMessages(['data.scores' => __('academic.final_theses.stage_grades.duplicate')]);
            }

            // Keep scores of retired stages when the active stage list changes.
            $grades = $current->stage_grades ?? [];
            $elementScores = $current->element_scores ?? [];
            foreach ($names as $i => $name) {
                if (isset($state['components'][$i])) {
                    $values = $components[$i] ?? [];
                    if (array_keys($values) !== array_keys($state['components'][$i])) {
                        throw ValidationException::withMessages(['data.scores' => __('academic.final_theses.stage_grades.stale')]);
                    }
                    $elementScores[$name] = [];
                    $weighted = 0;
                    $complete = true;
                    foreach ($state['stages'][$i]['elements'] as $j => $element) {
                        if (blank($values[$j])) {
                            $complete = $complete && $element['weight_pct'] == 0;

                            continue;
                        }
                        $elementScores[$name][$element['name']] = number_format((float) $values[$j], 2, '.', '');
                        $weighted += (int) round($values[$j] * 100) * (int) round($element['weight_pct'] * 100);
                    }
                    $scores[$i] = $complete ? round($weighted / 1000000, 2) : null;
                }

                if (blank($scores[$i])) {
                    unset($grades[$name]);
                } else {
                    $grades[$name] = number_format((float) $scores[$i], 2, '.', '');
                }
            }
            $current->update(['stage_grades' => $grades, 'element_scores' => $elementScores]);

            return $current->refresh();
        });
    }
}
