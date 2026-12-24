<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassLecturer;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use Illuminate\Support\Collection;

/**
 * View-model and aggregation service for SIM Akademik
 * Perkuliahan > Data Kelas > Kelas Kuliah > Rekap Kuesioner.
 *
 * All helper methods are public and return logic-free arrays so Blade templates
 * never require @php blocks.
 */
class LectureClassQuestionnaireService
{
    /**
     * Return [employee_id => full_name] options from the class's assigned lecturers.
     *
     * @return array<int, string>
     */
    public function getClassLecturerOptions(LectureClass $class): array
    {
        $class->loadMissing('lecturers.employee');

        $options = [];

        foreach ($class->lecturers as $assignment) {
            if (! $assignment instanceof LectureClassLecturer) {
                continue;
            }

            $employee = $assignment->employee;

            if (! $employee instanceof Employee) {
                continue;
            }

            $label = trim((string) ($employee->full_name_with_titles ?: $employee->full_name));

            if ($label !== '') {
                $options[(int) $assignment->employee_id] = $label;
            }
        }

        return $options;
    }

    /**
     * Resolve the default selected lecturer employee ID (primary lecturer first, else first assigned).
     */
    public function resolveDefaultEmployeeId(LectureClass $class): ?int
    {
        $class->loadMissing('lecturers');

        $primary = $class->lecturers->firstWhere('is_primary', true)
            ?? $class->lecturers->first();

        return $primary instanceof LectureClassLecturer
            ? (int) $primary->employee_id
            : null;
    }

    /**
     * Return distinct non-null questionnaire categories (Jenis Kuesioner) for an academic period.
     *
     * @return array<string, string>
     */
    public function getCategoryOptions(int $academicPeriodId): array
    {
        $categories = QuestionnaireQuestion::query()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->where('is_active', true)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $options = [];

        foreach ($categories as $category) {
            $trimmed = trim((string) $category);

            if ($trimmed !== '') {
                $options[$trimmed] = $trimmed;
            }
        }

        return $options;
    }

    /**
     * Build the complete logic-free recap payload for ViewLectureClassQuestionnaireRecap.
     *
     * @return array{
     *     respondents_count: int,
     *     total_enrolled: int,
     *     has_scale_questions: bool,
     *     has_open_questions: bool,
     *     scale_questions: list<array{
     *         no: int,
     *         id: int,
     *         category: ?string,
     *         question_text: string,
     *         respondents_count: int,
     *         average_score: string
     *     }>,
     *     open_questions: list<array{
     *         no: int,
     *         id: int,
     *         category: ?string,
     *         question_text: string,
     *         answers: list<string>,
     *         answers_count: int
     *     }>
     * }
     */
    public function buildRecapViewData(LectureClass $class, ?int $employeeId, ?string $category): array
    {
        $totalEnrolled = $class->enrollments()->count();
        $normalizedCategory = $category !== null && trim($category) !== '' ? trim($category) : null;

        $answersBaseQuery = LectureClassQuestionnaireAnswer::query()
            ->where('lecture_class_id', $class->getKey());

        if ($employeeId !== null) {
            $answersBaseQuery->where('employee_id', $employeeId);
        }

        $respondentsCount = (clone $answersBaseQuery)
            ->distinct()
            ->count('lecture_class_enrollment_id');

        $questionsQuery = QuestionnaireQuestion::query()
            ->where('ref_academic_period_id', (int) $class->ref_academic_period_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($normalizedCategory !== null) {
            $questionsQuery->where('category', $normalizedCategory);
        }

        /** @var Collection<int, QuestionnaireQuestion> $questions */
        $questions = $questionsQuery->get();

        $questionIds = $questions->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        /** @var Collection<int, Collection<int, LectureClassQuestionnaireAnswer>> $answersByQuestion */
        $answersByQuestion = $questionIds !== []
            ? (clone $answersBaseQuery)
                ->whereIn('questionnaire_question_id', $questionIds)
                ->orderBy('submitted_at')
                ->orderBy('id')
                ->get()
                ->groupBy('questionnaire_question_id')
            : collect();

        $scaleQuestions = [];
        $openQuestions = [];
        $scaleNo = 1;
        $openNo = 1;

        foreach ($questions as $question) {
            /** @var Collection<int, LectureClassQuestionnaireAnswer> $questionAnswers */
            $questionAnswers = $answersByQuestion->get($question->getKey(), collect());

            if ($question->question_type === QuestionnaireQuestion::TYPE_OPEN) {
                $textAnswers = $questionAnswers
                    ->pluck('answer_text')
                    ->map(static fn (mixed $text): string => trim((string) ($text ?? '')))
                    ->filter(static fn (string $text): bool => $text !== '')
                    ->values()
                    ->all();

                $openQuestions[] = [
                    'no' => $openNo++,
                    'id' => (int) $question->getKey(),
                    'category' => filled($question->category) ? (string) $question->category : null,
                    'question_text' => (string) $question->question_text,
                    'answers' => $textAnswers,
                    'answers_count' => count($textAnswers),
                ];

                continue;
            }

            $scoredAnswers = $questionAnswers->filter(
                static fn (LectureClassQuestionnaireAnswer $answer): bool => $answer->score !== null,
            );

            $scoredCount = $scoredAnswers->count();
            $averageScore = $scoredCount > 0
                ? number_format((float) $scoredAnswers->avg('score'), 2, '.', '')
                : '-';

            $scaleQuestions[] = [
                'no' => $scaleNo++,
                'id' => (int) $question->getKey(),
                'category' => filled($question->category) ? (string) $question->category : null,
                'question_text' => (string) $question->question_text,
                'respondents_count' => $scoredCount,
                'average_score' => $averageScore,
            ];
        }

        return [
            'respondents_count' => $respondentsCount,
            'total_enrolled' => $totalEnrolled,
            'has_scale_questions' => $scaleQuestions !== [],
            'has_open_questions' => $openQuestions !== [],
            'scale_questions' => $scaleQuestions,
            'open_questions' => $openQuestions,
        ];
    }
}
