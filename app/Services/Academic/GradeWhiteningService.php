<?php

namespace App\Services\Academic;

use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassStudentScore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Data Kelas > Pemutihan Nilai
 * (set-pemutihannilai) bulk grade whitening workflows and status filtering.
 */
class GradeWhiteningService
{
    public const STATUS_UNLOCKED = 'unlocked';

    public const STATUS_LOCKED = 'locked';

    public const STATUS_HAS_DEFAULT = 'has_default';

    public const STATUS_NO_DEFAULT = 'no_default';

    public function __construct(
        private readonly LectureClassGradingService $gradingService,
        private readonly LectureClassBatchService $batchService,
    ) {}

    /**
     * Status filter options for Pemutihan Nilai (Status Kelas).
     *
     * @return array<string, string>
     */
    public static function statusFilterOptions(): array
    {
        return [
            self::STATUS_UNLOCKED => __('academic.class_data.grade_whitening.status_filters.unlocked'),
            self::STATUS_LOCKED => __('academic.class_data.grade_whitening.status_filters.locked'),
            self::STATUS_HAS_DEFAULT => __('academic.class_data.grade_whitening.status_filters.has_default'),
            self::STATUS_NO_DEFAULT => __('academic.class_data.grade_whitening.status_filters.no_default'),
        ];
    }

    /**
     * Apply default final grades (Set Nilai / Pemutihan Nilai Akhir Mahasiswa) across
     * selected lecture classes. Skips Thesis (Skripsi) courses and classes without a
     * configured default grade in Skala Nilai, automatically locks processed classes,
     * and records an audit log per processed class.
     *
     * @param  Collection<int, LectureClass>  $classes
     * @return array{
     *     processed: int,
     *     affected_students: int,
     *     skipped_thesis: int,
     *     skipped_no_default: int
     * }
     */
    public function applyDefaultFinalGrades(Collection $classes, bool $overwriteAll, ?int $userId): array
    {
        $classIds = $classes
            ->map(static fn (mixed $item): int => $item instanceof LectureClass ? (int) $item->getKey() : (int) $item)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($classIds === []) {
            return [
                'processed' => 0,
                'affected_students' => 0,
                'skipped_thesis' => 0,
                'skipped_no_default' => 0,
            ];
        }

        return DB::transaction(function () use ($classIds, $overwriteAll, $userId): array {
            $records = LectureClass::query()
                ->whereKey($classIds)
                ->with(['course.courseType', 'studyProgram', 'enrollments'])
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            $processed = 0;
            $affectedStudents = 0;
            $skippedThesis = 0;
            $skippedNoDefault = 0;

            foreach ($records as $class) {
                $this->batchService->authorizeUpdate($class);

                if ($this->gradingService->isThesisCourse($class)) {
                    $skippedThesis++;

                    continue;
                }

                $defaultScale = $this->gradingService->resolveDefaultGradeScale($class);

                if ($defaultScale === null) {
                    $skippedNoDefault++;

                    continue;
                }

                $affectedForClass = 0;
                $defaultGrade = (string) $defaultScale['grade'];
                $defaultPoint = round((float) $defaultScale['grade_point'], 2);
                $defaultMinScore = round((float) $defaultScale['min_score'], 2);
                $defaultPassed = $defaultPoint >= 1.00;

                foreach ($class->enrollments as $enrollment) {
                    $isEmptyGrade = $enrollment->final_score === null && blank($enrollment->grade_letter);

                    if (! $overwriteAll && ! $isEmptyGrade) {
                        continue;
                    }

                    $enrollment->update([
                        'final_score' => $defaultMinScore,
                        'grade_letter' => $defaultGrade,
                        'grade_point' => $defaultPoint,
                        'is_passed' => $defaultPassed,
                        'is_default_grade' => true,
                    ]);

                    $affectedForClass++;
                    $affectedStudents++;
                }

                $class->update([
                    'is_grade_locked' => true,
                    'grade_locked_at' => now(),
                    'grades_recalculated_at' => now(),
                ]);

                $actionType = $overwriteAll
                    ? LectureClassGradeLog::ACTION_WHITEN_ALL_FINAL
                    : LectureClassGradeLog::ACTION_WHITEN_FINAL;

                LectureClassGradeLog::query()->create([
                    'lecture_class_id' => $class->getKey(),
                    'user_id' => $userId,
                    'action_type' => $actionType,
                    'description' => $overwriteAll
                        ? __('academic.class_data.class_grades.log_descriptions.whiten_all_final', [
                            'grade' => $defaultGrade,
                            'count' => $affectedForClass,
                        ])
                        : __('academic.class_data.class_grades.log_descriptions.whiten_final', [
                            'grade' => $defaultGrade,
                            'count' => $affectedForClass,
                        ]),
                    'affected_count' => $affectedForClass,
                    'metadata' => [
                        'overwrite_all' => $overwriteAll,
                        'default_grade' => $defaultGrade,
                        'default_grade_point' => $defaultPoint,
                        'default_min_score' => $defaultMinScore,
                    ],
                ]);

                $processed++;
            }

            return [
                'processed' => $processed,
                'affected_students' => $affectedStudents,
                'skipped_thesis' => $skippedThesis,
                'skipped_no_default' => $skippedNoDefault,
            ];
        });
    }

    /**
     * Fill all empty evaluation component scores with 100.00 (Set Nilai Komponen /
     * Pemutihan Nilai Mahasiswa Per Komponen), recalculate final grades, automatically
     * lock processed classes, and log each class operation.
     *
     * @param  Collection<int, LectureClass>  $classes
     * @return array{
     *     processed: int,
     *     affected_cells: int,
     *     skipped_thesis: int
     * }
     */
    public function applyDefaultComponentScores(Collection $classes, ?int $userId): array
    {
        $classIds = $classes
            ->map(static fn (mixed $item): int => $item instanceof LectureClass ? (int) $item->getKey() : (int) $item)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($classIds === []) {
            return [
                'processed' => 0,
                'affected_cells' => 0,
                'skipped_thesis' => 0,
            ];
        }

        return DB::transaction(function () use ($classIds, $userId): array {
            $records = LectureClass::query()
                ->whereKey($classIds)
                ->with(['course.courseType', 'studyProgram', 'enrollments.scores'])
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            $processed = 0;
            $affectedCells = 0;
            $skippedThesis = 0;

            foreach ($records as $class) {
                $this->batchService->authorizeUpdate($class);

                if ($this->gradingService->isThesisCourse($class)) {
                    $skippedThesis++;

                    continue;
                }

                $components = $this->gradingService->ensureClassEvaluationComponents($class);
                $scales = $this->gradingService->resolveClassGradeScales($class);
                $affectedCellsForClass = 0;

                foreach ($class->enrollments as $enrollment) {
                    $scoresByComponent = $enrollment->scores->keyBy('lecture_class_evaluation_component_id');

                    foreach ($components as $component) {
                        $componentId = (int) $component->getKey();
                        /** @var LectureClassStudentScore|null $existing */
                        $existing = $scoresByComponent->get($componentId);

                        if ($existing instanceof LectureClassStudentScore && $existing->score !== null) {
                            continue;
                        }

                        LectureClassStudentScore::query()->updateOrCreate(
                            [
                                'lecture_class_enrollment_id' => $enrollment->getKey(),
                                'lecture_class_evaluation_component_id' => $componentId,
                            ],
                            [
                                'score' => 100.00,
                                'is_whitened' => true,
                            ],
                        );

                        $this->gradingService->recordStudentScoreLog(
                            classId: (int) $class->getKey(),
                            enrollmentId: (int) $enrollment->getKey(),
                            componentId: $componentId,
                            previousScore: null,
                            newScore: 100.00,
                            userId: $userId,
                        );

                        $affectedCellsForClass++;
                        $affectedCells++;
                    }

                    $this->gradingService->recalculateEnrollmentGrade($enrollment, $components, $scales);
                }

                $class->update([
                    'is_grade_locked' => true,
                    'grade_locked_at' => now(),
                    'grades_recalculated_at' => now(),
                ]);

                LectureClassGradeLog::query()->create([
                    'lecture_class_id' => $class->getKey(),
                    'user_id' => $userId,
                    'action_type' => LectureClassGradeLog::ACTION_WHITEN_COMPONENTS,
                    'description' => __('academic.class_data.class_grades.log_descriptions.whiten_components', [
                        'count' => $affectedCellsForClass,
                    ]),
                    'affected_count' => $affectedCellsForClass,
                    'metadata' => [
                        'filled_score' => 100.00,
                        'affected_cells' => $affectedCellsForClass,
                    ],
                ]);

                $processed++;
            }

            return [
                'processed' => $processed,
                'affected_cells' => $affectedCells,
                'skipped_thesis' => $skippedThesis,
            ];
        });
    }

    /**
     * Apply the Status Kelas filter on the Pemutihan Nilai table query.
     *
     * @param  Builder<LectureClass>  $query
     * @return Builder<LectureClass>
     */
    public function applyStatusFilter(Builder $query, ?string $status): Builder
    {
        $normalized = trim((string) ($status ?? ''));

        if ($normalized === '') {
            return $query;
        }

        if ($normalized === self::STATUS_LOCKED) {
            return $query->where('lecture_classes.is_grade_locked', true);
        }

        if ($normalized === self::STATUS_UNLOCKED) {
            return $query->where('lecture_classes.is_grade_locked', false);
        }

        if ($normalized === self::STATUS_HAS_DEFAULT || $normalized === self::STATUS_NO_DEFAULT) {
            $wantDefault = $normalized === self::STATUS_HAS_DEFAULT;
            $candidateClasses = (clone $query)
                ->with('studyProgram')
                ->get(['lecture_classes.id', 'lecture_classes.study_program_id', 'lecture_classes.curriculum_year', 'lecture_classes.ref_academic_period_id']);

            $matchingIds = [];

            foreach ($candidateClasses as $candidate) {
                $hasDefault = $this->gradingService->resolveDefaultGradeScale($candidate) !== null;

                if ($hasDefault === $wantDefault) {
                    $matchingIds[] = (int) $candidate->getKey();
                }
            }

            if ($matchingIds === []) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereIn('lecture_classes.id', $matchingIds);
        }

        return $query;
    }
}
