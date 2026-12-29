<?php

namespace App\Services\Academic;

use App\Models\Academic\EdomCategory;
use App\Models\Academic\EvaluationResponse;
use App\Models\Academic\LectureClassQuestionnaireAnswer;
use App\Models\Academic\QuestionnaireAnswer;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefUniversityEducationLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Reusable domain service for SIM Akademik Perkuliahan > Kuesioner
 * (Daftar Pertanyaan, Daftar Jawaban, Kategori Edom).
 *
 * All helper methods are public and safe for both Filament resources and tests.
 */
class QuestionnaireMasterService
{
    /**
     * Return [id => name] options for academic periods ordered newest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve the default active/latest seeded academic period ID for Kuesioner filters.
     * Prefers the latest period that already has seeded questions/answers, then falls back
     * to the active academic period or latest period overall.
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        if (Schema::hasTable('questionnaire_questions')) {
            $latestQuestionPeriodId = AcademicPeriod::query()
                ->whereIn('id', QuestionnaireQuestion::query()->select('ref_academic_period_id'))
                ->orderByDesc('code')
                ->value('id');

            if (is_numeric($latestQuestionPeriodId)) {
                return (int) $latestQuestionPeriodId;
            }
        }

        if (Schema::hasTable('questionnaire_answers')) {
            $latestAnswerPeriodId = AcademicPeriod::query()
                ->whereIn('id', QuestionnaireAnswer::query()->select('ref_academic_period_id'))
                ->orderByDesc('code')
                ->value('id');

            if (is_numeric($latestAnswerPeriodId)) {
                return (int) $latestAnswerPeriodId;
            }
        }

        $activeId = AcademicPeriod::query()
            ->active()
            ->orderByDesc('code')
            ->value('id');

        if (is_numeric($activeId)) {
            return (int) $activeId;
        }

        $latestId = AcademicPeriod::query()
            ->orderByDesc('code')
            ->value('id');

        return is_numeric($latestId) ? (int) $latestId : null;
    }

    /**
     * Return [id => "{degree_code} - {degree_name}"] options for Tk. Pendidikan.
     *
     * @return array<int, string>
     */
    public function getEducationLevelOptions(): array
    {
        return RefUniversityEducationLevel::query()
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (RefUniversityEducationLevel $level): array => [
                (int) $level->getKey() => $level->display_label,
            ])
            ->all();
    }

    /**
     * Resolve the default Tk. Pendidikan ID (defaults to S1 - Strata 1).
     */
    public function resolveDefaultEducationLevelId(): ?int
    {
        $s1Id = RefUniversityEducationLevel::query()
            ->where('degree_code', 'S1')
            ->value('id');

        if (is_numeric($s1Id)) {
            return (int) $s1Id;
        }

        $firstId = RefUniversityEducationLevel::query()
            ->orderBy('id')
            ->value('id');

        return is_numeric($firstId) ? (int) $firstId : null;
    }

    /**
     * Return [id => name] options for Kategori Edom ordered by sort_order.
     *
     * @return array<int, string>
     */
    public function getEdomCategoryOptions(): array
    {
        return EdomCategory::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve human-readable academic period name for callout & notification text.
     */
    public function getPeriodName(?int $academicPeriodId): string
    {
        if ($academicPeriodId === null || $academicPeriodId <= 0) {
            return '-';
        }

        $name = AcademicPeriod::query()
            ->whereKey($academicPeriodId)
            ->value('name');

        return is_string($name) && trim($name) !== '' ? trim($name) : '-';
    }

    /**
     * Check whether student questionnaire responses already exist for the given
     * (Periode Akademik, Tk. Pendidikan) pair across normalized EDOM response tables.
     */
    public function isPeriodLockedByResponses(int $academicPeriodId, int $educationLevelId): bool
    {
        if ($academicPeriodId <= 0 || $educationLevelId <= 0) {
            return false;
        }

        $degreeCode = RefUniversityEducationLevel::query()
            ->whereKey($educationLevelId)
            ->value('degree_code');

        $degreeCode = is_string($degreeCode) ? trim($degreeCode) : null;

        if (Schema::hasTable('lecture_class_questionnaire_answers')) {
            $hasLectureAnswers = LectureClassQuestionnaireAnswer::query()
                ->where(static function (Builder $query) use ($academicPeriodId, $educationLevelId, $degreeCode): void {
                    $query->whereHas('question', static function (Builder $q) use ($academicPeriodId, $educationLevelId): void {
                        $q->where('ref_academic_period_id', $academicPeriodId)
                            ->where('education_level_id', $educationLevelId);
                    });

                    if ($degreeCode !== null && $degreeCode !== '') {
                        $query->orWhereHas('lectureClass', static function (Builder $c) use ($academicPeriodId, $degreeCode): void {
                            $c->withoutUnitScope()
                                ->where('ref_academic_period_id', $academicPeriodId)
                                ->whereHas('studyProgram', static function (Builder $sp) use ($degreeCode): void {
                                    $sp->withoutUnitScope()->where('degree_level', $degreeCode);
                                });
                        });
                    }
                })
                ->exists();

            if ($hasLectureAnswers) {
                return true;
            }
        }

        if ($degreeCode !== null && $degreeCode !== '' && Schema::hasTable('academic_evaluation_responses')) {
            $hasEvalResponses = EvaluationResponse::query()
                ->where('academic_period_id', $academicPeriodId)
                ->whereHas('student', static function (Builder $s) use ($degreeCode): void {
                    $s->withoutUnitScope()
                        ->whereHas('studyProgram', static function (Builder $sp) use ($degreeCode): void {
                            $sp->withoutUnitScope()->where('degree_level', $degreeCode);
                        });
                })
                ->exists();

            if ($hasEvalResponses) {
                return true;
            }
        }

        return false;
    }

    /**
     * Copy all questionnaire questions from (sourcePeriod, sourceLevel) into (targetPeriod, targetLevel).
     *
     * @throws ValidationException
     */
    public function copyQuestions(
        int $sourcePeriodId,
        int $sourceLevelId,
        int $targetPeriodId,
        int $targetLevelId,
    ): int {
        if ($sourcePeriodId === $targetPeriodId && $sourceLevelId === $targetLevelId) {
            throw ValidationException::withMessages([
                'target_period_id' => __('questionnaire.validation.copy_same_target'),
            ]);
        }

        if ($this->isPeriodLockedByResponses($targetPeriodId, $targetLevelId)) {
            throw ValidationException::withMessages([
                'target_period_id' => __('questionnaire.validation.copy_target_locked', [
                    'period' => $this->getPeriodName($targetPeriodId),
                ]),
            ]);
        }

        $sourceQuestions = QuestionnaireQuestion::query()
            ->where('ref_academic_period_id', $sourcePeriodId)
            ->where('education_level_id', $sourceLevelId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($sourceQuestions->isEmpty()) {
            throw ValidationException::withMessages([
                'target_period_id' => __('questionnaire.validation.copy_source_empty_questions'),
            ]);
        }

        return DB::transaction(function () use ($sourceQuestions, $targetPeriodId, $targetLevelId): int {
            QuestionnaireQuestion::query()
                ->where('ref_academic_period_id', $targetPeriodId)
                ->where('education_level_id', $targetLevelId)
                ->delete();

            $copied = 0;

            foreach ($sourceQuestions as $question) {
                QuestionnaireQuestion::query()->create([
                    'ref_academic_period_id' => $targetPeriodId,
                    'education_level_id' => $targetLevelId,
                    'edom_category_id' => $question->edom_category_id,
                    'category' => $question->category,
                    'sort_order' => (int) $question->sort_order,
                    'question_text' => (string) $question->question_text,
                    'is_essay' => (bool) $question->is_essay,
                    'question_type' => (bool) $question->is_essay
                        ? QuestionnaireQuestion::TYPE_OPEN
                        : QuestionnaireQuestion::TYPE_SCALE,
                    'is_active' => (bool) $question->is_active,
                ]);
                $copied++;
            }

            return $copied;
        });
    }

    /**
     * Copy all questionnaire answer options from (sourcePeriod, sourceLevel) into (targetPeriod, targetLevel).
     *
     * @throws ValidationException
     */
    public function copyAnswers(
        int $sourcePeriodId,
        int $sourceLevelId,
        int $targetPeriodId,
        int $targetLevelId,
    ): int {
        if ($sourcePeriodId === $targetPeriodId && $sourceLevelId === $targetLevelId) {
            throw ValidationException::withMessages([
                'target_period_id' => __('questionnaire.validation.copy_same_target'),
            ]);
        }

        if ($this->isPeriodLockedByResponses($targetPeriodId, $targetLevelId)) {
            throw ValidationException::withMessages([
                'target_period_id' => __('questionnaire.validation.copy_target_locked', [
                    'period' => $this->getPeriodName($targetPeriodId),
                ]),
            ]);
        }

        $sourceAnswers = QuestionnaireAnswer::query()
            ->where('ref_academic_period_id', $sourcePeriodId)
            ->where('education_level_id', $sourceLevelId)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($sourceAnswers->isEmpty()) {
            throw ValidationException::withMessages([
                'target_period_id' => __('questionnaire.validation.copy_source_empty_answers'),
            ]);
        }

        return DB::transaction(function () use ($sourceAnswers, $targetPeriodId, $targetLevelId): int {
            QuestionnaireAnswer::query()
                ->where('ref_academic_period_id', $targetPeriodId)
                ->where('education_level_id', $targetLevelId)
                ->delete();

            $copied = 0;

            foreach ($sourceAnswers as $answer) {
                QuestionnaireAnswer::query()->create([
                    'ref_academic_period_id' => $targetPeriodId,
                    'education_level_id' => $targetLevelId,
                    'sort_order' => (int) $answer->sort_order,
                    'label' => (string) $answer->label,
                    'score' => (int) $answer->score,
                ]);
                $copied++;
            }

            return $copied;
        });
    }

    /**
     * Compute next sequential sort_order for a question under the given (period, level).
     */
    public function nextQuestionSortOrder(?int $academicPeriodId, ?int $educationLevelId): int
    {
        if ($academicPeriodId === null || $educationLevelId === null) {
            return 1;
        }

        return ((int) QuestionnaireQuestion::query()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->where('education_level_id', $educationLevelId)
            ->max('sort_order')) + 1;
    }

    /**
     * Compute next sequential sort_order for an answer option under the given (period, level).
     */
    public function nextAnswerSortOrder(?int $academicPeriodId, ?int $educationLevelId): int
    {
        if ($academicPeriodId === null || $educationLevelId === null) {
            return 1;
        }

        return ((int) QuestionnaireAnswer::query()
            ->where('ref_academic_period_id', $academicPeriodId)
            ->where('education_level_id', $educationLevelId)
            ->max('sort_order')) + 1;
    }

    /**
     * Compute next sequential sort_order for EDOM categories.
     */
    public function nextCategorySortOrder(): int
    {
        return ((int) EdomCategory::query()->max('sort_order')) + 1;
    }
}
