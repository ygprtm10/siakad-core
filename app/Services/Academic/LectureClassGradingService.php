<?php

namespace App\Services\Academic;

use App\Enums\CourseType;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassEnrollment;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassGradeLog;
use App\Models\Academic\LectureClassStudentScore;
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

        DB::transaction(static function () use ($class, $resolved): void {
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

            // Snapshot existing student scores keyed by [enrollment_id][grade_element_id] before replacing
            $existingComponents = $lockedClass->evaluationComponents()->get()->keyBy('id');
            $enrollments = $lockedClass->enrollments()->with('scores')->lockForUpdate()->get();
            $preservedScores = [];

            foreach ($enrollments as $enrollment) {
                foreach ($enrollment->scores as $scoreRow) {
                    $comp = $existingComponents->get($scoreRow->lecture_class_evaluation_component_id);
                    if ($comp instanceof LectureClassEvaluationComponent && $scoreRow->score !== null) {
                        $preservedScores[(int) $enrollment->getKey()][(int) $comp->grade_element_id] = [
                            'score' => (float) $scoreRow->score,
                            'is_whitened' => (bool) $scoreRow->is_whitened,
                        ];
                    }
                }
            }

            LectureClassEvaluationComponent::query()
                ->where('lecture_class_id', $lockedClass->getKey())
                ->delete();

            $newComponents = collect();
            $sortOrder = 1;
            $newByElementId = [];

            foreach ($normalizedRows as $item) {
                $created = LectureClassEvaluationComponent::query()->create([
                    'lecture_class_id' => $lockedClass->getKey(),
                    'grade_element_id' => $item['grade_element_id'],
                    'evaluation_type_code' => $item['evaluation_type_code'],
                    'weight' => $item['weight'],
                    'is_passing_requirement' => $item['is_passing_requirement'],
                    'sort_order' => $sortOrder++,
                ]);

                $newComponents->push($created);

                if (! isset($newByElementId[$item['grade_element_id']])) {
                    $newByElementId[$item['grade_element_id']] = (int) $created->getKey();
                }
            }

            $scales = $this->resolveClassGradeScales($lockedClass);

            foreach ($enrollments as $enrollment) {
                $enrollmentId = (int) $enrollment->getKey();
                $savedForEnrollment = $preservedScores[$enrollmentId] ?? [];

                foreach ($savedForEnrollment as $elementId => $scoreData) {
                    if (isset($newByElementId[$elementId])) {
                        LectureClassStudentScore::query()->create([
                            'lecture_class_enrollment_id' => $enrollmentId,
                            'lecture_class_evaluation_component_id' => $newByElementId[$elementId],
                            'score' => $scoreData['score'],
                            'is_whitened' => $scoreData['is_whitened'],
                        ]);
                    }
                }

                $this->recalculateEnrollmentGrade($enrollment, $newComponents, $scales);
            }

            $lockedClass->update(['grades_recalculated_at' => now()]);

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
