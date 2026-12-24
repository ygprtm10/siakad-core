<?php

namespace App\Services\Academic;

use App\Enums\CourseType;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassCompositionHistory;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassStudentScore;
use App\Models\Academic\LectureClassStudentScoreLog;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Reference\RefGradeComponent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Kelas Kuliah > Nilai Perkuliahan
 * grading workflows: dynamic evaluation component initialization, hierarchical grade
 * scale resolution, weighted grade calculation, manual matrix saving, composition
 * updates, lock toggling with audit logs, and logic-free Blade ViewModels.
 */
class LectureClassGradingService
{
    /**
     * Per-request cache of resolved grade scales keyed by "prodi:year:period".
     *
     * @var array<string, list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>>
     */
    private array $scaleCache = [];

    public function __construct(
        private readonly LectureClassBatchService $batchService,
        private readonly CurriculumGradeScaleService $gradeScaleService,
        private readonly CurriculumAcademicProvisionService $academicProvisionService,
    ) {}

    /**
     * Clear the in-memory grade scale cache (e.g. after updating scales).
     */
    public function clearScaleCache(): void
    {
        $this->scaleCache = [];
    }

    /**
     * Ensure the lecture class has initialized evaluation components, returning them
     * ordered by sort_order ascending with gradeElement eager-loaded.
     *
     * Lookup order when empty:
     * 1. Course evaluation components (course_evaluation_components)
     * 2. Matching EvaluationTemplate for (study_program_id, curriculum_year, course_type_id)
     * 3. Institutional 4-item default from CourseEvaluationService (20/30/40/10)
     *
     * @return Collection<int, LectureClassEvaluationComponent>
     */
    public function ensureClassEvaluationComponents(LectureClass $class): Collection
    {
        $existing = $class->evaluationComponents()
            ->with('gradeElement')
            ->get();

        if ($existing->isNotEmpty()) {
            return $existing;
        }

        $class->loadMissing(['course.evaluationComponents.children']);
        $resolved = $this->batchService->resolveClassEvaluationComposition($class);

        if ($resolved === []) {
            $resolved = $this->resolveInstitutionalFallbackComponents();
        }

        if ($resolved === []) {
            return collect();
        }

        DB::transaction(function () use ($class, $resolved): void {
            if ($class->evaluationComponents()->exists()) {
                return;
            }

            $sortOrder = 1;

            foreach ($resolved as $item) {
                LectureClassEvaluationComponent::query()->create([
                    'lecture_class_id' => $class->getKey(),
                    'grade_element_id' => (int) $item['grade_element_id'],
                    'evaluation_type_code' => $item['evaluation_type_code'],
                    'weight' => round((float) $item['weight'], 2),
                    'is_passing_requirement' => (bool) ($item['is_passing_requirement'] ?? false),
                    'sort_order' => $sortOrder++,
                ]);
            }

            $createdComponents = $class->evaluationComponents()->with('gradeElement')->get();
            $this->recordCompositionHistory(
                class: $class,
                actionLabel: __('academic.class_data.class_grades.composition_history.actions.added'),
                oldData: null,
                newData: $this->snapshotCompositionData($createdComponents),
                userId: auth()->id(),
            );
        });

        return $class->evaluationComponents()
            ->with('gradeElement')
            ->get();
    }

    /**
     * Resolve effective grading scales for a LectureClass via StudyProgramCurriculum
     * -> CurriculumGradeScaleService, falling back cleanly to level-level provisions
     * (CurriculumAcademicProvisionService) and university default A-E scales.
     *
     * @return list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>
     */
    public function resolveClassGradeScales(LectureClass $class): array
    {
        $programId = (int) $class->study_program_id;
        $curriculumYear = trim((string) ($class->curriculum_year ?: '2026'));
        $periodId = $class->ref_academic_period_id !== null ? (int) $class->ref_academic_period_id : null;
        $cacheKey = sprintf('%d:%s:%s', $programId, $curriculumYear, $periodId !== null ? (string) $periodId : 'null');

        if (array_key_exists($cacheKey, $this->scaleCache)) {
            return $this->scaleCache[$cacheKey];
        }

        if (Schema::hasTable('study_program_curricula')) {
            $curriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->with('studyProgram')
                ->where('study_program_id', $programId)
                ->where('curriculum_year', $curriculumYear)
                ->first();

            if ($curriculum instanceof StudyProgramCurriculum) {
                $resolved = $this->gradeScaleService->resolveScales($curriculum, $periodId);

                return $this->scaleCache[$cacheKey] = $resolved['items'];
            }
        }

        $class->loadMissing('studyProgram');
        $degreeCode = (string) ($class->studyProgram?->degree_level ?? '');
        $educationLevel = $this->academicProvisionService->resolveEducationLevelByDegreeCode($degreeCode);

        if ($educationLevel !== null) {
            $resolved = $this->academicProvisionService->resolveLevelGradeScales(
                curriculumYear: $curriculumYear,
                educationLevelId: (int) $educationLevel->getKey(),
                periodId: $periodId,
            );

            return $this->scaleCache[$cacheKey] = $resolved['items'];
        }

        return $this->scaleCache[$cacheKey] = $this->gradeScaleService->getUniversityDefaultScales();
    }

    /**
     * Resolve the single default grade scale row (where is_default === true) for a LectureClass,
     * or null when no grade is configured as default in Skala Nilai.
     *
     * @return array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }|null
     */
    public function resolveDefaultGradeScale(LectureClass $class): ?array
    {
        foreach ($this->resolveClassGradeScales($class) as $scale) {
            if ((bool) ($scale['is_default'] ?? false)) {
                return $scale;
            }
        }

        return null;
    }

    /**
     * Determine whether a lecture class belongs to a Thesis (Skripsi) course type.
     */
    public function isThesisCourse(LectureClass $class): bool
    {
        $class->loadMissing('course.courseType');
        $course = $class->course;

        if ($course === null) {
            return false;
        }

        if ($course->course_type === CourseType::FinalProject) {
            return true;
        }

        $courseType = $course->courseType;

        if ($courseType === null) {
            return false;
        }

        $name = mb_strtolower(trim((string) $courseType->name));
        $code = mb_strtolower(trim((string) $courseType->code));

        return str_contains($name, 'skripsi')
            || str_contains($name, 'thesis')
            || in_array($code, ['s', 'skripsi', 'thesis'], true);
    }

    /**
     * Recalculate final_score, grade_letter, grade_point, and is_passed for a single
     * enrollment from its component scores and class grade scales.
     *
     * @param  Collection<int, LectureClassEvaluationComponent>  $components
     * @param  list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>  $scales
     */
    public function recalculateEnrollmentGrade(
        LectureClassEnrollment $enrollment,
        Collection $components,
        array $scales,
    ): void {
        if ((bool) ($enrollment->is_krs_edited ?? false)) {
            return;
        }

        $scoresByComponentId = $enrollment->scores()
            ->get()
            ->keyBy('lecture_class_evaluation_component_id');

        $hasAnyScore = false;
        $weightedSum = 0.0;
        $allPassingRequirementsMet = true;

        foreach ($components as $component) {
            /** @var LectureClassStudentScore|null $scoreRow */
            $scoreRow = $scoresByComponentId->get((int) $component->getKey());
            $scoreValue = ($scoreRow instanceof LectureClassStudentScore && $scoreRow->score !== null)
                ? (float) $scoreRow->score
                : null;

            if ($scoreValue !== null) {
                $hasAnyScore = true;
                $weightedSum += ($scoreValue * (float) $component->weight) / 100.0;
            } elseif ($component->is_passing_requirement) {
                $allPassingRequirementsMet = false;
            }
        }

        if (! $hasAnyScore) {
            if (! $enrollment->is_default_grade) {
                $enrollment->update([
                    'final_score' => null,
                    'grade_letter' => null,
                    'grade_point' => null,
                    'is_passed' => null,
                ]);
            }

            return;
        }

        $finalScore = round(min(100.0, max(0.0, $weightedSum)), 2);
        $matchedScale = $this->matchScaleForScore($finalScore, $scales);

        $gradeLetter = $matchedScale !== null ? (string) $matchedScale['grade'] : null;
        $gradePoint = $matchedScale !== null ? round((float) $matchedScale['grade_point'], 2) : null;
        $isPassed = $allPassingRequirementsMet
            && $gradePoint !== null
            && $gradePoint >= 1.00;

        $enrollment->update([
            'final_score' => $finalScore,
            'grade_letter' => $gradeLetter,
            'grade_point' => $gradePoint,
            'is_passed' => $isPassed,
            'is_default_grade' => false,
        ]);
    }

    /**
     * Build logic-free ViewModel payload for ManageLectureClassGrades Blade view,
     * including summary strip, dynamic component columns, student matrix rows,
     * missing component notes, active grade scales, and recent grade history logs.
     *
     * @return array<string, mixed>
     */
    public function buildGradeMatrixViewData(LectureClass $class): array
    {
        $class->loadMissing([
            'academicPeriod',
            'studyProgram',
            'course.courseType',
            'lectureSystem',
        ]);

        $components = $this->ensureClassEvaluationComponents($class);
        $scales = $this->resolveClassGradeScales($class);
        $defaultScale = $this->resolveDefaultGradeScale($class);

        $enrollments = $class->enrollments()
            ->with('scores')
            ->get();

        $componentViewItems = [];
        foreach ($components as $component) {
            $elementName = mb_strtoupper(trim((string) ($component->gradeElement?->name ?? 'KOMPONEN')));
            $weight = round((float) $component->weight, 2);
            $weightDisplay = CourseEvaluationService::formatPercentage($weight);

            $componentViewItems[] = [
                'id' => (int) $component->getKey(),
                'grade_element_id' => (int) $component->grade_element_id,
                'name' => $elementName,
                'weight' => $weight,
                'weight_display' => $weightDisplay,
                'header_label' => sprintf('%s (%s)', $elementName, $weightDisplay),
                'evaluation_type_code' => $component->evaluation_type_code,
                'evaluation_type_label' => CourseEvaluationService::resolveEvaluationTypeLabel($component->evaluation_type_code),
                'is_passing_requirement' => (bool) $component->is_passing_requirement,
            ];
        }

        $rows = [];
        $index = 1;

        foreach ($enrollments as $enrollment) {
            $scoresByComp = $enrollment->scores->keyBy('lecture_class_evaluation_component_id');
            $cellData = [];
            $missingNames = [];

            foreach ($componentViewItems as $compItem) {
                $compId = $compItem['id'];
                /** @var LectureClassStudentScore|null $scoreRow */
                $scoreRow = $scoresByComp->get($compId);
                $hasScore = $scoreRow instanceof LectureClassStudentScore && $scoreRow->score !== null;

                if (! $hasScore) {
                    $missingNames[] = $compItem['name'];
                }

                $cellData[$compId] = [
                    'raw' => $hasScore ? number_format((float) $scoreRow->score, 2, '.', '') : '',
                    'display' => $hasScore ? number_format((float) $scoreRow->score, 2, ',', '.') : '',
                    'is_whitened' => $scoreRow instanceof LectureClassStudentScore && (bool) $scoreRow->is_whitened,
                ];
            }

            $missingNote = $missingNames !== []
                ? __('academic.class_data.class_grades.notes.missing_components', [
                    'components' => implode(', ', $missingNames),
                ])
                : null;

            $rows[] = [
                'no' => $index++,
                'enrollment_id' => (int) $enrollment->getKey(),
                'nim' => (string) $enrollment->student_nim,
                'name' => (string) $enrollment->student_name,
                'attendance_pct' => (float) $enrollment->attendance_pct,
                'attendance_pct_formatted' => number_format((float) $enrollment->attendance_pct, 2, '.', ''),
                'scores_by_component' => $cellData,
                'final_score' => $enrollment->final_score !== null ? (float) $enrollment->final_score : null,
                'final_score_formatted' => $enrollment->final_score !== null
                    ? number_format((float) $enrollment->final_score, 2, ',', '.')
                    : '',
                'grade_letter' => filled($enrollment->grade_letter) ? (string) $enrollment->grade_letter : '',
                'grade_point_formatted' => $enrollment->grade_point !== null
                    ? number_format((float) $enrollment->grade_point, 2, ',', '.')
                    : '',
                'is_passed' => $enrollment->is_passed,
                'is_default_grade' => (bool) $enrollment->is_default_grade,
                'is_krs_edited' => (bool) ($enrollment->is_krs_edited ?? false),
                'missing_components_note' => $missingNote,
                'custom_notes' => filled($enrollment->notes) ? (string) $enrollment->notes : null,
            ];
        }

        $course = $class->course;
        $courseSummary = $course !== null
            ? sprintf(
                '%s - %s - %s SKS',
                $course->code,
                $course->name,
                LectureClassService::formatSksNumber($class->effective_credits),
            )
            : '-';

        $enrolledCount = $enrollments->isNotEmpty()
            ? $enrollments->count()
            : (int) ($class->enrolled_count ?? 0);

        $formattedScales = array_map(
            fn (array $item): array => [
                'grade' => (string) $item['grade'],
                'grade_point_display' => $this->gradeScaleService->formatIndonesianDecimal($item['grade_point']),
                'min_score_display' => $this->gradeScaleService->formatIndonesianDecimal($item['min_score']),
                'max_score_display' => $this->gradeScaleService->formatIndonesianDecimal($item['max_score']),
                'description' => filled($item['description']) ? (string) $item['description'] : '-',
                'is_default' => (bool) $item['is_default'],
            ],
            $scales,
        );

        return [
            'summary' => [
                'study_program' => (string) ($class->studyProgram?->formatted_name ?? '-'),
                'course' => $courseSummary,
                'curriculum' => (string) ($class->curriculum_year ?: '-'),
                'capacity' => (string) ((int) ($class->capacity ?? 0)),
                'period' => (string) ($class->academicPeriod?->name ?? '-'),
                'class_name' => (string) ($class->name ?: '-'),
                'lecture_system' => (string) ($class->lectureSystem?->name ?? '-'),
                'enrolled_count' => (string) $enrolledCount,
                'is_grade_locked' => (bool) $class->is_grade_locked,
                'is_grade_published' => (bool) $class->is_grade_published,
                'is_thesis' => $this->isThesisCourse($class),
                'default_grade_label' => $defaultScale !== null
                    ? sprintf(
                        '%s (%s)',
                        $defaultScale['grade'],
                        $this->gradeScaleService->formatIndonesianDecimal($defaultScale['grade_point']),
                    )
                    : '-',
            ],
            'components' => $componentViewItems,
            'rows' => $rows,
            'scales' => $formattedScales,
            'logs' => $this->buildGradeLogsViewData($class),
        ];
    }

    /**
     * Save manually edited inline component scores for a lecture class inside a transaction,
     * recalculate final grades, and log the manual input action.
     *
     * @param  array<int|string, array<int|string, mixed>>  $matrix  Keyed by [enrollment_id][component_id] => score
     */
    public function saveStudentScores(LectureClass $class, array $matrix, ?int $userId): int
    {
        return DB::transaction(function () use ($class, $matrix, $userId): int {
            /** @var LectureClass $lockedClass */
            $lockedClass = LectureClass::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->findOrFail($class->getKey());

            $this->batchService->authorizeUpdate($lockedClass);

            if ($lockedClass->is_grade_locked) {
                throw new InvalidArgumentException(
                    __('academic.class_data.class_grades.notifications.class_locked'),
                );
            }

            $components = $this->ensureClassEvaluationComponents($lockedClass);
            $validComponentIds = $components
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $scales = $this->resolveClassGradeScales($lockedClass);

            $enrollments = $lockedClass->enrollments()
                ->with('scores')
                ->lockForUpdate()
                ->get();

            $updatedStudents = 0;

            foreach ($enrollments as $enrollment) {
                $enrollmentId = (int) $enrollment->getKey();

                if (! array_key_exists($enrollmentId, $matrix) && ! array_key_exists((string) $enrollmentId, $matrix)) {
                    continue;
                }

                $submittedCells = $matrix[$enrollmentId] ?? $matrix[(string) $enrollmentId] ?? [];
                if (! is_array($submittedCells)) {
                    continue;
                }

                $existingByComponent = $enrollment->scores->keyBy('lecture_class_evaluation_component_id');
                $enrollmentChanged = false;

                foreach ($validComponentIds as $componentId) {
                    $rawInput = $submittedCells[$componentId] ?? $submittedCells[(string) $componentId] ?? null;
                    $normalized = $this->normalizeScoreInput($rawInput);

                    /** @var LectureClassStudentScore|null $existing */
                    $existing = $existingByComponent->get($componentId);
                    $existingScore = ($existing instanceof LectureClassStudentScore && $existing->score !== null)
                        ? round((float) $existing->score, 2)
                        : null;

                    if ($normalized === $existingScore) {
                        continue;
                    }

                    $enrollmentChanged = true;

                    if ($normalized === null) {
                        if ($existing instanceof LectureClassStudentScore) {
                            $existing->update([
                                'score' => null,
                                'is_whitened' => false,
                            ]);
                        }
                    } else {
                        LectureClassStudentScore::query()->updateOrCreate(
                            [
                                'lecture_class_enrollment_id' => $enrollmentId,
                                'lecture_class_evaluation_component_id' => $componentId,
                            ],
                            [
                                'score' => $normalized,
                                'is_whitened' => false,
                            ],
                        );
                    }

                    $this->recordStudentScoreLog(
                        classId: (int) $lockedClass->getKey(),
                        enrollmentId: $enrollmentId,
                        componentId: $componentId,
                        previousScore: $existingScore,
                        newScore: $normalized,
                        userId: $userId,
                    );
                }

                if ($enrollmentChanged) {
                    if ($enrollment->is_default_grade) {
                        $enrollment->is_default_grade = false;
                        $enrollment->save();
                    }

                    $this->recalculateEnrollmentGrade($enrollment, $components, $scales);
                    $updatedStudents++;
                }
            }

            if ($updatedStudents > 0) {
                $lockedClass->update(['grades_recalculated_at' => now()]);

                LectureClassGradeLog::query()->create([
                    'lecture_class_id' => $lockedClass->getKey(),
                    'user_id' => $userId,
                    'action_type' => LectureClassGradeLog::ACTION_MANUAL_INPUT,
                    'description' => __('academic.class_data.class_grades.log_descriptions.manual_input', [
                        'count' => $updatedStudents,
                    ]),
                    'affected_count' => $updatedStudents,
                    'metadata' => ['updated_students' => $updatedStudents],
                ]);
            }

            return $updatedStudents;
        });
    }

    /**
     * Validate 100% total weight, replace class evaluation components inside a DB transaction
     * (preserving existing component scores matched by grade_element_id), recalculate all
     * enrolled students, and log 'composition_update'.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function updateComposition(LectureClass $class, array $rows, ?int $userId): void
    {
        $normalizedRows = [];
        $totalWeight = 0.0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $gradeElementId = isset($row['grade_element_id']) && is_numeric($row['grade_element_id'])
                ? (int) $row['grade_element_id']
                : 0;

            if ($gradeElementId <= 0) {
                continue;
            }

            $weight = round((float) ($row['weight'] ?? 0), 2);
            if ($weight < 0 || $weight > 100) {
                throw new InvalidArgumentException(
                    __('academic.class_data.class_grades.validation.invalid_weight'),
                );
            }

            $totalWeight = round($totalWeight + $weight, 2);

            $normalizedRows[] = [
                'grade_element_id' => $gradeElementId,
                'evaluation_type_code' => filled($row['evaluation_type_code'] ?? null)
                    ? trim((string) $row['evaluation_type_code'])
                    : null,
                'weight' => $weight,
                'is_passing_requirement' => filter_var($row['is_passing_requirement'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        if ($normalizedRows === []) {
            throw new InvalidArgumentException(
                __('academic.class_data.class_grades.validation.composition_empty'),
            );
        }

        if (abs($totalWeight - 100.0) > 0.01) {
            throw new InvalidArgumentException(
                __('academic.class_data.class_grades.validation.composition_total_must_be_100', [
                    'total' => CourseEvaluationService::formatPercentage($totalWeight),
                ]),
            );
        }

        DB::transaction(function () use ($class, $normalizedRows, $userId): void {
            /** @var LectureClass $lockedClass */
            $lockedClass = LectureClass::query()
                ->withoutUnitScope()
                ->lockForUpdate()
                ->findOrFail($class->getKey());

            $this->batchService->authorizeUpdate($lockedClass);

            if ($lockedClass->is_grade_locked) {
                throw new InvalidArgumentException(
                    __('academic.class_data.class_grades.notifications.class_locked'),
                );
            }

            // Snapshot existing components and student scores before updating in place
            $existingComponentsList = $lockedClass->evaluationComponents()->with('gradeElement')->get();
            $oldSnapshot = $existingComponentsList->isNotEmpty()
                ? $this->snapshotCompositionData($existingComponentsList)
                : null;

            $existingByElementPool = [];
            foreach ($existingComponentsList as $existingComp) {
                $existingByElementPool[(int) $existingComp->grade_element_id][] = $existingComp;
            }

            $enrollments = $lockedClass->enrollments()->with('scores')->lockForUpdate()->get();
            $preservedScores = [];
            $existingComponentsById = $existingComponentsList->keyBy('id');

            foreach ($enrollments as $enrollment) {
                foreach ($enrollment->scores as $scoreRow) {
                    $comp = $existingComponentsById->get($scoreRow->lecture_class_evaluation_component_id);
                    if ($comp instanceof LectureClassEvaluationComponent && $scoreRow->score !== null) {
                        $preservedScores[(int) $enrollment->getKey()][(int) $comp->grade_element_id] = [
                            'score' => (float) $scoreRow->score,
                            'is_whitened' => (bool) $scoreRow->is_whitened,
                        ];
                    }
                }
            }

            $newComponents = collect();
            $keptIds = [];
            $sortOrder = 1;
            $newByElementId = [];

            foreach ($normalizedRows as $item) {
                $elementId = (int) $item['grade_element_id'];
                $reused = ! empty($existingByElementPool[$elementId])
                    ? array_shift($existingByElementPool[$elementId])
                    : null;

                if ($reused instanceof LectureClassEvaluationComponent) {
                    $reused->update([
                        'evaluation_type_code' => $item['evaluation_type_code'],
                        'weight' => $item['weight'],
                        'is_passing_requirement' => $item['is_passing_requirement'],
                        'sort_order' => $sortOrder++,
                    ]);
                    $savedComponent = $reused->fresh(['gradeElement']);
                } else {
                    $savedComponent = LectureClassEvaluationComponent::query()->create([
                        'lecture_class_id' => $lockedClass->getKey(),
                        'grade_element_id' => $elementId,
                        'evaluation_type_code' => $item['evaluation_type_code'],
                        'weight' => $item['weight'],
                        'is_passing_requirement' => $item['is_passing_requirement'],
                        'sort_order' => $sortOrder++,
                    ]);
                    $savedComponent->load('gradeElement');
                }

                $keptIds[] = (int) $savedComponent->getKey();
                $newComponents->push($savedComponent);

                if (! isset($newByElementId[$elementId])) {
                    $newByElementId[$elementId] = (int) $savedComponent->getKey();
                }
            }

            LectureClassEvaluationComponent::query()
                ->where('lecture_class_id', $lockedClass->getKey())
                ->when($keptIds !== [], static fn ($query) => $query->whereNotIn('id', $keptIds))
                ->delete();

            $scales = $this->resolveClassGradeScales($lockedClass);

            foreach ($enrollments as $enrollment) {
                $enrollmentId = (int) $enrollment->getKey();
                $savedForEnrollment = $preservedScores[$enrollmentId] ?? [];

                foreach ($savedForEnrollment as $elementId => $scoreData) {
                    if (isset($newByElementId[$elementId])) {
                        LectureClassStudentScore::query()->updateOrCreate(
                            [
                                'lecture_class_enrollment_id' => $enrollmentId,
                                'lecture_class_evaluation_component_id' => $newByElementId[$elementId],
                            ],
                            [
                                'score' => $scoreData['score'],
                                'is_whitened' => $scoreData['is_whitened'],
                            ],
                        );
                    }
                }

                $this->recalculateEnrollmentGrade($enrollment, $newComponents, $scales);
            }

            $lockedClass->update(['grades_recalculated_at' => now()]);

            $newSnapshot = $this->snapshotCompositionData($newComponents);
            $this->recordCompositionHistory(
                class: $lockedClass,
                actionLabel: $oldSnapshot === null
                    ? __('academic.class_data.class_grades.composition_history.actions.added')
                    : __('academic.class_data.class_grades.composition_history.actions.updated'),
                oldData: $oldSnapshot,
                newData: $newSnapshot,
                userId: $userId,
            );

            LectureClassGradeLog::query()->create([
                'lecture_class_id' => $lockedClass->getKey(),
                'user_id' => $userId,
                'action_type' => LectureClassGradeLog::ACTION_COMPOSITION_UPDATE,
                'description' => __('academic.class_data.class_grades.log_descriptions.composition_update', [
                    'components' => count($normalizedRows),
                ]),
                'affected_count' => $enrollments->count(),
                'metadata' => [
                    'component_count' => count($normalizedRows),
                    'weights' => array_map(static fn (array $r): array => [
                        'grade_element_id' => $r['grade_element_id'],
                        'weight' => $r['weight'],
                    ], $normalizedRows),
                ],
            ]);
        });
    }

    /**
     * Toggle grade lock status via LectureClassBatchService and record an audit log entry.
     */
    public function toggleGradeLock(LectureClass $class, bool $locked, ?int $userId): void
    {
        DB::transaction(function () use ($class, $locked, $userId): void {
            $this->batchService->lockGrades(collect([$class]), $locked);

            LectureClassGradeLog::query()->create([
                'lecture_class_id' => $class->getKey(),
                'user_id' => $userId,
                'action_type' => $locked
                    ? LectureClassGradeLog::ACTION_LOCK
                    : LectureClassGradeLog::ACTION_UNLOCK,
                'description' => $locked
                    ? __('academic.class_data.class_grades.log_descriptions.lock')
                    : __('academic.class_data.class_grades.log_descriptions.unlock'),
                'affected_count' => $class->enrollments()->count(),
                'metadata' => ['is_grade_locked' => $locked],
            ]);
        });
    }

    /**
     * Toggle grade publish status via LectureClassBatchService and record an audit log entry.
     */
    public function toggleGradePublish(LectureClass $class, bool $published, ?int $userId): void
    {
        DB::transaction(function () use ($class, $published, $userId): void {
            $this->batchService->publishGrades(collect([$class]), $published);

            LectureClassGradeLog::query()->create([
                'lecture_class_id' => $class->getKey(),
                'user_id' => $userId,
                'action_type' => $published
                    ? LectureClassGradeLog::ACTION_PUBLISH
                    : LectureClassGradeLog::ACTION_UNPUBLISH,
                'description' => $published
                    ? __('academic.class_data.class_grades.log_descriptions.publish')
                    : __('academic.class_data.class_grades.log_descriptions.unpublish'),
                'affected_count' => $class->enrollments()->count(),
                'metadata' => ['is_grade_published' => $published],
            ]);
        });
    }

    /**
     * Build newest-first ViewModel rows for the Riwayat Nilai modal.
     *
     * @return list<array{
     *     time: string,
     *     user_name: string,
     *     action_type: string,
     *     action_label: string,
     *     action_color: string,
     *     description: string,
     *     affected_count: int
     * }>
     */
    public function buildGradeLogsViewData(LectureClass $class): array
    {
        if (! Schema::hasTable('lecture_class_grade_logs')) {
            return [];
        }

        return $class->gradeLogs()
            ->with('user:id,name')
            ->limit(100)
            ->get()
            ->map(static function (LectureClassGradeLog $log): array {
                $actionType = (string) $log->action_type;

                $actionLabel = __('academic.class_data.class_grades.log_actions.'.$actionType);
                if ($actionLabel === 'academic.class_data.class_grades.log_actions.'.$actionType) {
                    $actionLabel = $actionType;
                }

                $actionColor = match ($actionType) {
                    LectureClassGradeLog::ACTION_LOCK => 'warning',
                    LectureClassGradeLog::ACTION_UNLOCK => 'gray',
                    LectureClassGradeLog::ACTION_WHITEN_FINAL,
                    LectureClassGradeLog::ACTION_WHITEN_ALL_FINAL,
                    LectureClassGradeLog::ACTION_WHITEN_COMPONENTS => 'info',
                    LectureClassGradeLog::ACTION_COMPOSITION_UPDATE => 'primary',
                    default => 'success',
                };

                return [
                    'time' => $log->created_at?->locale(app()->getLocale())->translatedFormat('d M Y, H:i') ?? '-',
                    'user_name' => (string) ($log->user?->name ?? __('academic.class_data.class_grades.labels.system_user')),
                    'action_type' => $actionType,
                    'action_label' => $actionLabel,
                    'action_color' => $actionColor,
                    'description' => (string) $log->description,
                    'affected_count' => (int) $log->affected_count,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Build Repeater-ready rows for the Komposisi Nilai modal.
     *
     * @return list<array{
     *     grade_element_id: int,
     *     evaluation_type_code: string|null,
     *     weight: string,
     *     is_passing_requirement: bool
     * }>
     */
    public function buildCompositionFormRows(LectureClass $class): array
    {
        return $this->ensureClassEvaluationComponents($class)
            ->values()
            ->map(static fn (LectureClassEvaluationComponent $component): array => [
                'grade_element_id' => (int) $component->grade_element_id,
                'evaluation_type_code' => $component->evaluation_type_code,
                'weight' => number_format((float) $component->weight, 2, '.', ''),
                'is_passing_requirement' => (bool) $component->is_passing_requirement,
            ])
            ->all();
    }

    /**
     * Record a per-component student score audit log row safely.
     */
    public function recordStudentScoreLog(
        int $classId,
        int $enrollmentId,
        int $componentId,
        ?float $previousScore,
        ?float $newScore,
        ?int $userId,
        string $source = LectureClassStudentScoreLog::SOURCE_SIAKAD,
    ): void {
        if (! Schema::hasTable('lecture_class_student_score_logs')) {
            return;
        }

        LectureClassStudentScoreLog::query()->create([
            'lecture_class_id' => $classId,
            'lecture_class_enrollment_id' => $enrollmentId,
            'lecture_class_evaluation_component_id' => $componentId,
            'previous_score' => $previousScore,
            'new_score' => $newScore,
            'source' => $source,
            'changed_by' => $userId,
            'changed_at' => now(),
        ]);
    }

    /**
     * Convert a collection of LectureClassEvaluationComponent rows into a compact JSON snapshot
     * array of ['name' => string, 'weight' => string] pairs.
     *
     * @param  Collection<int, LectureClassEvaluationComponent>  $components
     * @return list<array{name: string, weight: string}>
     */
    public function snapshotCompositionData(Collection $components): array
    {
        return $components
            ->values()
            ->map(static fn (LectureClassEvaluationComponent $component): array => [
                'name' => mb_strtoupper(trim((string) ($component->gradeElement?->name ?? 'KOMPONEN'))),
                'weight' => number_format((float) $component->weight, 2, '.', ''),
            ])
            ->all();
    }

    /**
     * Record a composition change history row safely.
     *
     * @param  list<array{name: string, weight: string}>|null  $oldData
     * @param  list<array{name: string, weight: string}>|null  $newData
     */
    public function recordCompositionHistory(
        LectureClass $class,
        string $actionLabel,
        ?array $oldData,
        ?array $newData,
        ?int $userId = null,
    ): void {
        if (! Schema::hasTable('lecture_class_composition_histories')) {
            return;
        }

        LectureClassCompositionHistory::query()->create([
            'lecture_class_id' => $class->getKey(),
            'action_label' => $actionLabel,
            'user_id' => $userId,
            'old_data' => $oldData,
            'new_data' => $newData,
            'recorded_at' => now(),
        ]);
    }

    /**
     * Build per-student grade change summary rows for the dedicated Riwayat Nilai page.
     *
     * @return list<array{
     *     enrollment_id: int,
     *     nim: string,
     *     name: string,
     *     component_changes: list<string>,
     *     final_grade_label: string,
     *     changed_by_name: string,
     *     changed_at_formatted: string,
     *     source: string
     * }>
     */
    public function buildGradeHistoryRows(LectureClass $class): array
    {
        $components = $this->ensureClassEvaluationComponents($class);
        $componentOrderById = [];
        $componentNameById = [];

        foreach ($components->values() as $idx => $component) {
            $cid = (int) $component->getKey();
            $componentOrderById[$cid] = $idx;
            $componentNameById[$cid] = mb_strtoupper(trim((string) ($component->gradeElement?->name ?? 'KOMPONEN')));
        }

        $hasLogsTable = Schema::hasTable('lecture_class_student_score_logs');
        $enrollments = $class->enrollments()
            ->with(array_filter([
                'scores',
                $hasLogsTable ? 'scoreLogs.changedByUser:id,name' : null,
            ]))
            ->get();

        $rows = [];

        foreach ($enrollments as $enrollment) {
            $logs = $hasLogsTable ? $enrollment->scoreLogs : collect();
            $latestLog = $logs->first();
            $latestByComponent = [];

            foreach ($logs as $log) {
                $cid = (int) $log->lecture_class_evaluation_component_id;
                if (! array_key_exists($cid, $latestByComponent) && $log->new_score !== null) {
                    $latestByComponent[$cid] = (float) $log->new_score;
                }
            }

            if ($latestByComponent === []) {
                foreach ($enrollment->scores as $scoreRow) {
                    if ($scoreRow->score !== null) {
                        $latestByComponent[(int) $scoreRow->lecture_class_evaluation_component_id] = (float) $scoreRow->score;
                    }
                }
            }

            uksort(
                $latestByComponent,
                static fn (int $a, int $b): int => ($componentOrderById[$a] ?? 999) <=> ($componentOrderById[$b] ?? 999),
            );

            $componentChanges = [];
            foreach ($latestByComponent as $cid => $val) {
                $compName = $componentNameById[$cid] ?? 'KOMPONEN';
                $componentChanges[] = sprintf('%s: %s', $compName, number_format($val, 2, ',', '.'));
            }

            $finalGradeLabel = '-';
            if ($enrollment->final_score !== null) {
                $formattedScore = number_format((float) $enrollment->final_score, 2, ',', '.');
                $finalGradeLabel = filled($enrollment->grade_letter)
                    ? sprintf('%s (%s)', $formattedScore, (string) $enrollment->grade_letter)
                    : $formattedScore;
            } elseif (filled($enrollment->grade_letter)) {
                $finalGradeLabel = (string) $enrollment->grade_letter;
            }

            $rows[] = [
                'enrollment_id' => (int) $enrollment->getKey(),
                'nim' => (string) $enrollment->student_nim,
                'name' => (string) $enrollment->student_name,
                'component_changes' => $componentChanges,
                'final_grade_label' => $finalGradeLabel,
                'changed_by_name' => $latestLog instanceof LectureClassStudentScoreLog
                    ? (string) ($latestLog->changedByUser?->name ?? __('academic.class_data.class_grades.labels.system_user'))
                    : '-',
                'changed_at_formatted' => $latestLog instanceof LectureClassStudentScoreLog && $latestLog->changed_at !== null
                    ? $latestLog->changed_at->copy()->locale(app()->getLocale())->translatedFormat('j F Y, H:i:s')
                    : '-',
                'source' => $latestLog instanceof LectureClassStudentScoreLog
                    ? (string) ($latestLog->source ?: LectureClassStudentScoreLog::SOURCE_SIAKAD)
                    : ($componentChanges !== [] ? LectureClassStudentScoreLog::SOURCE_SIAKAD : '-'),
            ];
        }

        return $rows;
    }

    /**
     * Build per-component score change history for a single enrolled student
     * powering the "Riwayat Nilai per Komponen" modal on Riwayat Nilai.
     *
     * @return array{
     *     student: array{
     *         nim: string,
     *         name: string,
     *         class_name: string,
     *         final_grade_label: string
     *     },
     *     components: list<array{
     *         id: int,
     *         name: string,
     *         weight_display: string,
     *         header_label: string,
     *         entries: list<array{
     *             time: string,
     *             score_display: string,
     *             changed_by_name: string,
     *             source: string,
     *             is_latest: bool
     *         }>
     *     }>
     * }
     */
    public function buildStudentComponentHistory(LectureClass $class, LectureClassEnrollment $enrollment): array
    {
        $components = $this->ensureClassEvaluationComponents($class);
        $hasLogsTable = Schema::hasTable('lecture_class_student_score_logs');

        $logsByComponent = $hasLogsTable
            ? LectureClassStudentScoreLog::query()
                ->where('lecture_class_id', $class->getKey())
                ->where('lecture_class_enrollment_id', $enrollment->getKey())
                ->with('changedByUser:id,name')
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->get()
                ->groupBy('lecture_class_evaluation_component_id')
            : collect();

        $finalGradeLabel = '-';
        if ($enrollment->final_score !== null) {
            $formattedScore = number_format((float) $enrollment->final_score, 2, ',', '.');
            $finalGradeLabel = filled($enrollment->grade_letter)
                ? sprintf('%s (%s)', $formattedScore, (string) $enrollment->grade_letter)
                : $formattedScore;
        } elseif (filled($enrollment->grade_letter)) {
            $finalGradeLabel = (string) $enrollment->grade_letter;
        }

        $componentGroups = [];

        foreach ($components as $component) {
            $cid = (int) $component->getKey();
            $name = mb_strtoupper(trim((string) ($component->gradeElement?->name ?? 'KOMPONEN')));
            $weightVal = round((float) $component->weight, 2);
            $weightShort = LectureClassService::formatSksNumber($weightVal).'%';

            /** @var Collection<int, LectureClassStudentScoreLog> $compLogs */
            $compLogs = $logsByComponent->get($cid, collect())->values();
            $entries = [];

            foreach ($compLogs as $index => $log) {
                $entries[] = [
                    'time' => $log->changed_at?->copy()->locale(app()->getLocale())->translatedFormat('j F Y, H:i:s') ?? '-',
                    'score_display' => $log->new_score !== null
                        ? number_format((float) $log->new_score, 2, ',', '.')
                        : '-',
                    'changed_by_name' => (string) ($log->changedByUser?->name ?? __('academic.class_data.class_grades.labels.system_user')),
                    'source' => (string) ($log->source ?: LectureClassStudentScoreLog::SOURCE_SIAKAD),
                    'is_latest' => $index === 0,
                ];
            }

            $componentGroups[] = [
                'id' => $cid,
                'name' => $name,
                'weight_display' => $weightShort,
                'header_label' => __('academic.class_data.class_grades.history_page.component_weight_header', [
                    'name' => $name,
                    'weight' => $weightShort,
                ]),
                'entries' => $entries,
            ];
        }

        return [
            'student' => [
                'nim' => (string) $enrollment->student_nim,
                'name' => (string) $enrollment->student_name,
                'class_name' => (string) $class->name,
                'final_grade_label' => $finalGradeLabel,
            ],
            'components' => $componentGroups,
        ];
    }

    /**
     * Build logic-free ViewModel payload for the dedicated Komposisi Nilai Kelas page,
     * containing Section 1 (Komponen Evaluasi) and Section 2 (Pelaporan Metode Evaluasi
     * grouped into the 6 PDDIKTI Neo Feeder categories).
     *
     * @return array{
     *     components: list<array{
     *         no: int,
     *         method_name: string,
     *         evaluation_type_label: string,
     *         weight: float,
     *         weight_display: string,
     *         is_passing_requirement: bool,
     *         passing_label: string
     *     }>,
     *     total_weight: float,
     *     total_weight_display: string,
     *     is_total_100: bool,
     *     report_summary: list<array{
     *         code: string,
     *         basis_no: int,
     *         basis_label: string,
     *         show_basis_cell: bool,
     *         basis_rowspan: int,
     *         component_label: string,
     *         weight: float,
     *         weight_display: string
     *     }>
     * }
     */
    public function buildClassCompositionViewData(LectureClass $class): array
    {
        $components = $this->ensureClassEvaluationComponents($class);
        $rows = [];
        $totalWeight = 0.0;
        $sumsByCode = [];

        foreach (CourseEvaluationService::neoFeederEvaluationTypes() as $type) {
            $sumsByCode[$type['code']] = 0.0;
        }

        $no = 1;
        foreach ($components as $component) {
            $weight = round((float) $component->weight, 2);
            $totalWeight = round($totalWeight + $weight, 2);
            $typeCode = (string) ($component->evaluation_type_code ?? '');

            if (array_key_exists($typeCode, $sumsByCode)) {
                $sumsByCode[$typeCode] = round($sumsByCode[$typeCode] + $weight, 2);
            }

            $rows[] = [
                'no' => $no++,
                'method_name' => mb_strtoupper(trim((string) ($component->gradeElement?->name ?? 'KOMPONEN'))),
                'evaluation_type_label' => CourseEvaluationService::resolveEvaluationTypeLabel($component->evaluation_type_code),
                'weight' => $weight,
                'weight_display' => CourseEvaluationService::formatPercentage($weight),
                'is_passing_requirement' => (bool) $component->is_passing_requirement,
                'passing_label' => $component->is_passing_requirement
                    ? __('academic.class_data.class_grades.composition_page.passing_required')
                    : '-',
            ];
        }

        $reportSummary = [];
        foreach (CourseEvaluationService::neoFeederEvaluationTypes() as $type) {
            $w = $sumsByCode[$type['code']] ?? 0.0;
            $reportSummary[] = [
                'code' => $type['code'],
                'basis_no' => $type['basis_no'],
                'basis_label' => $type['basis_label'],
                'show_basis_cell' => $type['show_basis_cell'],
                'basis_rowspan' => $type['basis_rowspan'],
                'component_label' => $type['component_label'],
                'weight' => $w,
                'weight_display' => $w > 0 ? CourseEvaluationService::formatPercentage($w) : '-',
            ];
        }

        return [
            'components' => $rows,
            'total_weight' => $totalWeight,
            'total_weight_display' => CourseEvaluationService::formatPercentage($totalWeight),
            'is_total_100' => abs($totalWeight - 100.0) <= 0.01,
            'report_summary' => $reportSummary,
        ];
    }

    /**
     * Build logic-free rows for Histori Komposisi Nilai Kelas (latest 10 by default, or all
     * when $showAll === true).
     *
     * @return list<array{
     *     id: int,
     *     time: string,
     *     action_label: string,
     *     user_name: string,
     *     old_items: list<array{name: string, weight: string}>,
     *     new_items: list<array{name: string, weight: string}>
     * }>
     */
    public function buildCompositionHistoryRows(LectureClass $class, bool $showAll = false): array
    {
        if (! Schema::hasTable('lecture_class_composition_histories')) {
            return [];
        }

        $query = $class->compositionHistories()
            ->with('user:id,name');

        if (! $showAll) {
            $query->limit(10);
        }

        $normalizeItems = static function (mixed $raw): array {
            if (! is_array($raw) || $raw === []) {
                return [];
            }

            $items = [];
            foreach ($raw as $entry) {
                if (! is_array($entry)) {
                    continue;
                }

                $name = trim((string) ($entry['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $weight = is_numeric($entry['weight'] ?? null)
                    ? number_format((float) $entry['weight'], 2, '.', '')
                    : trim((string) ($entry['weight'] ?? '0.00'));

                $items[] = [
                    'name' => $name,
                    'weight' => $weight,
                ];
            }

            return $items;
        };

        return $query
            ->get()
            ->map(static fn (LectureClassCompositionHistory $history): array => [
                'id' => (int) $history->getKey(),
                'time' => $history->recorded_at?->copy()->locale(app()->getLocale())->translatedFormat('j F Y, H:i:s') ?? '-',
                'action_label' => (string) $history->action_label,
                'user_name' => (string) ($history->user?->name ?? __('academic.class_data.class_grades.labels.system_user')),
                'old_items' => $normalizeItems($history->old_data),
                'new_items' => $normalizeItems($history->new_data),
            ])
            ->values()
            ->all();
    }

    /**
     * Match a numeric final score against ordered grade scale rows.
     *
     * @param  list<array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }>  $scales
     * @return array{
     *     grade: string,
     *     grade_point: float,
     *     min_score: float,
     *     max_score: float,
     *     description: string|null,
     *     is_default: bool,
     *     sort_order: int
     * }|null
     */
    public function matchScaleForScore(float $score, array $scales): ?array
    {
        if ($scales === []) {
            return null;
        }

        foreach ($scales as $scale) {
            if ($score >= (float) $scale['min_score'] && $score <= (float) $scale['max_score']) {
                return $scale;
            }
        }

        // Handle boundary rounding gaps (e.g. 79.995 between 79.99 and 80.00) cleanly
        $sorted = $scales;
        usort($sorted, static fn (array $a, array $b): int => (float) $b['min_score'] <=> (float) $a['min_score']);

        foreach ($sorted as $scale) {
            if ($score >= (float) $scale['min_score']) {
                return $scale;
            }
        }

        return $sorted[count($sorted) - 1] ?? null;
    }

    /**
     * Resolve the 4-item institutional default template (TUGAS INDIVIDU 20%, UTS 30%,
     * UAS 40%, KEHADIRAN 10%) backed by ref_grade_components records.
     *
     * @return list<array{
     *     grade_element_id: int,
     *     evaluation_type_code: string|null,
     *     weight: float,
     *     is_passing_requirement: bool
     * }>
     */
    public function resolveInstitutionalFallbackComponents(): array
    {
        if (! Schema::hasTable('ref_grade_components')) {
            return [];
        }

        $elementsByName = RefGradeComponent::query()
            ->get(['id', 'name'])
            ->mapWithKeys(static fn (RefGradeComponent $element): array => [
                mb_strtoupper(trim((string) $element->name)) => (int) $element->getKey(),
            ])
            ->all();

        $defaults = [
            [
                'code' => 'TGS',
                'name' => 'TUGAS INDIVIDU',
                'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_ASSIGNMENT,
                'weight' => 20.00,
                'is_passing_requirement' => false,
            ],
            [
                'code' => 'UTS',
                'name' => 'UTS',
                'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_MIDTERM,
                'weight' => 30.00,
                'is_passing_requirement' => false,
            ],
            [
                'code' => 'UAS',
                'name' => 'UAS',
                'evaluation_type_code' => CourseEvaluationService::TYPE_COGNITIVE_FINAL,
                'weight' => 40.00,
                'is_passing_requirement' => false,
            ],
            [
                'code' => 'KHD',
                'name' => 'KEHADIRAN',
                'evaluation_type_code' => CourseEvaluationService::TYPE_PARTICIPATORY,
                'weight' => 10.00,
                'is_passing_requirement' => false,
            ],
        ];

        $result = [];

        foreach ($defaults as $entry) {
            $elementId = $elementsByName[$entry['name']] ?? null;

            if ($elementId === null) {
                $element = RefGradeComponent::query()->firstOrCreate(
                    ['code' => $entry['code']],
                    ['name' => $entry['name']],
                );
                $elementId = (int) $element->getKey();
            }

            $result[] = [
                'grade_element_id' => $elementId,
                'evaluation_type_code' => $entry['evaluation_type_code'],
                'weight' => $entry['weight'],
                'is_passing_requirement' => $entry['is_passing_requirement'],
            ];
        }

        return $result;
    }

    /**
     * Normalize and validate a single submitted score value into null or float [0.00, 100.00].
     */
    private function normalizeScoreInput(mixed $raw): ?float
    {
        if ($raw === null) {
            return null;
        }

        if (is_string($raw)) {
            $trimmed = trim(str_replace(',', '.', $raw));
            if ($trimmed === '') {
                return null;
            }
            $raw = $trimmed;
        }

        if (! is_numeric($raw)) {
            throw new InvalidArgumentException(
                __('academic.class_data.class_grades.validation.score_range'),
            );
        }

        $value = round((float) $raw, 2);

        if ($value < 0.0 || $value > 100.0) {
            throw new InvalidArgumentException(
                __('academic.class_data.class_grades.validation.score_range'),
            );
        }

        return $value;
    }
}
