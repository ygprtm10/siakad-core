<?php

namespace App\Services\Academic;

use App\Models\Academic\CourseClass;
use App\Models\Academic\EvaluationResponse;
use App\Models\Academic\LectureClass;

class LectureClassFeedbackService
{
    /** Return null for an ambiguous or missing match, and an empty list for no feedback. */
    public function comments(LectureClass $class): ?array
    {
        $criteria = [
            'study_program_id' => $class->study_program_id,
            'course_id' => $class->course_id,
            'name' => $class->name,
        ];
        $period = $class->ref_academic_period_id;
        if (LectureClass::query()->where($criteria)->where('ref_academic_period_id', $period)->count() !== 1) {
            return null;
        }

        $matches = CourseClass::query()->where($criteria)->where('academic_period_id', $period)
            ->limit(2)->get(['id', 'name']);
        if ($matches->count() !== 1 || $matches->first()->name !== $class->name) {
            return null;
        }

        return EvaluationResponse::query()
            ->where('course_class_id', $matches->first()->id)
            ->where('academic_period_id', $period)
            ->whereNotNull('submitted_at')
            ->whereNotNull('comment')
            ->orderByDesc('submitted_at')
            ->pluck('comment')->filter(fn ($comment) => filled($comment))->values()->all();
    }
}
