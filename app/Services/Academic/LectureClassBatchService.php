<?php

namespace App\Services\Academic;

use App\Models\Academic\EvaluationTemplate;
use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassBatchLog;
use App\Models\Academic\LectureClassCompositionHistory;
use App\Models\Academic\LectureClassEvaluationComponent;
use App\Models\Academic\LectureClassSession;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Throwable;

class LectureClassBatchService
{
    public function __construct(public readonly LectureClassService $classes) {}

    public function programOptions(): array
    {
        return StudyProgram::query()->where('is_active', true)->orderBy('code')
            ->get()->pluck('formatted_name', 'id')->all();
    }

    public function activeCourses(int $studyProgramId, string $curriculumYear): Collection
    {
        $curriculum = StudyProgramCurriculum::query()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', $curriculumYear)->first();

        return $curriculum?->activeCourses()->with('course')->whereHas('course', fn ($query) => $query->withoutUnitScope()->where('is_active', true))
            ->orderBy('semester')->orderBy('course_id')->get()->keyBy('course_id') ?? collect();
    }

    public function matchingClasses(int $academicPeriodId, int $studyProgramId, ?string $curriculumYear): Builder
    {
        return LectureClass::query()->where('ref_academic_period_id', $academicPeriodId)
            ->where('study_program_id', $studyProgramId)
            ->when(filled($curriculumYear), fn ($query) => $query->where('curriculum_year', $curriculumYear));
    }

    public function resolveMasterPeriodDates(int $academicPeriodId): array
    {
        $dates = $this->classes->resolveDefaultPeriodDates($academicPeriodId);
        $result = [];
        foreach (['start', 'end'] as $key) {
            $date = $dates[$key.'_date'];
            $result[$key.'_date'] = $date;
            $result[$key.'_label'] = $date ? Carbon::parse($date)->translatedFormat('j F Y') : '—';
        }

        return $result;
    }

    public function generateClassesFromCurriculum(int $academicPeriodId, int $studyProgramId, string $curriculumYear, array $selectedRows): array
    {
        return DB::transaction(function () use ($academicPeriodId, $studyProgramId, $curriculumYear, $selectedRows) {
            StudyProgram::query()->where('is_active', true)->lockForUpdate()->findOrFail($studyProgramId);
            $courses = $this->activeCourses($studyProgramId, $curriculumYear);
            $dates = $this->resolveMasterPeriodDates($academicPeriodId);
            $systems = $this->classes->getLectureSystemOptions();
            $created = $skipped = 0;

            foreach ($selectedRows as $row) {
                if (! ($row['selected'] ?? true)) {
                    continue;
                }

                if (Validator::make($row, [
                    'course_id' => 'required|integer',
                    'lecture_system_id' => 'required|integer',
                    'class_count' => 'required|integer|min:1|max:65535',
                    'capacity' => 'required|integer|min:1|max:65535',
                ])->fails() || ! isset($courses[$row['course_id']], $systems[$row['lecture_system_id']])) {
                    $skipped++;
                    continue;
                }

                $course = $courses[$row['course_id']];
                $existing = $this->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
                    ->where('course_id', $course->course_id)->lockForUpdate()->pluck('name')
                    ->map(fn ($name) => strtoupper(trim($name)))->flip();

                $suffix = 'A';
                for ($i = 0; $i < $row['class_count']; $i++) {
                    do {
                        $name = ($course->semester ?: '').$suffix;
                        $suffix = str_increment($suffix);
                    } while ($existing->has($name));

                    LectureClass::create([
                        'ref_academic_period_id' => $academicPeriodId,
                        'study_program_id' => $studyProgramId,
                        'curriculum_year' => $curriculumYear,
                        'course_id' => $course->course_id,
                        'name' => $name,
                        'lecture_system_id' => $row['lecture_system_id'],
                        'capacity' => $row['capacity'],
                        'start_date' => $dates['start_date'],
                        'end_date' => $dates['end_date'],
                        'meeting_count' => 16,
                        'class_type' => LectureClass::CLASS_TYPE_CASE_METHOD,
                        'is_grade_locked' => false,
                    ]);
                    $existing->put(strtoupper($name), true);
                    $created++;
                }
            }

            return compact('created', 'skipped');
        });
    }

    public function bulkSetStudentClass(Collection $classes, ?int $studentClassId): int
    {
        return DB::transaction(function () use ($classes, $studentClassId) {
            $records = LectureClass::query()->whereKey($classes->pluck('id')->all())->lockForUpdate()->get();
            foreach ($records as $class) {
                $this->authorizeUpdate($class);
                $class->update(['student_class_id' => $studentClassId]);
            }

            return $records->count();
        });
    }

    /**
     * Bulk update capacity for selected lecture classes inside a transaction.
     */
    public function bulkSetCapacity(Collection $classes, int $capacity): int
    {
        if ($capacity < 1) {
            throw new InvalidArgumentException(__('class_batch.capacity_error'));
        }

        return DB::transaction(function () use ($classes, $capacity): int {
            $records = LectureClass::query()
                ->whereKey($classes->pluck('id')->all())
                ->lockForUpdate()
                ->get();

            foreach ($records as $class) {
                $this->authorizeUpdate($class);
                $class->update(['capacity' => $capacity]);
            }

            return $records->count();
        });
    }

    /**
     * Resolve accessible leaf study program IDs for a composite unit filter key.
     *
     * @return list<int>
     */
    public function resolveLeafStudyProgramIdsForUnitKey(string $unitKey): array
    {
        $resolved = $this->classes->resolveStudyProgramIdsForUnitFilter($unitKey);

        if ($resolved === null) {
            return StudyProgram::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        if ($resolved === []) {
            return [];
        }

        return StudyProgram::query()
            ->where('is_active', true)
            ->whereIn('id', $resolved)
            ->orderBy('code')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Copy all lecture classes from a source period & hierarchical unit to a target period,
     * cloning weekly schedules, all 3 Sebaran pivots, and optionally teaching lecturers.
     *
     * @return array{copied: int, skipped_existing: int, source_total: int}
     */
    public function copyClassesToPeriod(
        int $sourcePeriodId,
        string $sourceUnitKey,
        int $targetPeriodId,
        bool $copyLecturers,
    ): array {
        if ($sourcePeriodId === $targetPeriodId) {
            throw new InvalidArgumentException(__('class_batch.copy_same_period'));
        }

        $targetDates = $this->resolveMasterPeriodDates($targetPeriodId);
        if (blank($targetDates['start_date']) || blank($targetDates['end_date'])) {
            throw new InvalidArgumentException(__('class_batch.copy_missing_target_dates'));
        }

        $programIds = $this->resolveLeafStudyProgramIdsForUnitKey($sourceUnitKey);
        if ($programIds === []) {
            return [
                'copied' => 0,
                'skipped_existing' => 0,
                'source_total' => 0,
            ];
        }

        return DB::transaction(function () use ($sourcePeriodId, $programIds, $targetPeriodId, $copyLecturers, $targetDates): array {
            $sourceClasses = LectureClass::query()
                ->where('ref_academic_period_id', $sourcePeriodId)
                ->whereIn('study_program_id', $programIds)
                ->with([
                    'weeklySchedules',
                    'lecturers',
                    'distributedStudyPrograms',
                    'distributedLectureSystems',
                    'distributedStudentClasses',
                ])
                ->orderBy('id')
                ->get();

            $copied = 0;
            $skippedExisting = 0;

            foreach ($sourceClasses as $source) {
                $exists = LectureClass::query()
                    ->where('ref_academic_period_id', $targetPeriodId)
                    ->where('study_program_id', $source->study_program_id)
                    ->where('curriculum_year', $source->curriculum_year)
                    ->where('course_id', $source->course_id)
                    ->where('name', $source->name)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    $skippedExisting++;
                    continue;
                }

                $cloned = LectureClass::query()->create([
                    'ref_academic_period_id' => $targetPeriodId,
                    'study_program_id' => $source->study_program_id,
                    'curriculum_year' => $source->curriculum_year,
                    'course_id' => $source->course_id,
                    'name' => $source->name,
                    'lecture_system_id' => $source->lecture_system_id,
                    'student_class_id' => $source->student_class_id,
                    'capacity' => $source->capacity,
                    'enrolled_count' => 0,
                    'class_type' => $source->class_type,
                    'start_date' => $targetDates['start_date'],
                    'end_date' => $targetDates['end_date'],
                    'meeting_count' => $source->meeting_count,
                    'is_impactful_campus' => (bool) $source->is_impactful_campus,
                    'teaching_method' => $copyLecturers
                        ? (string) $source->teaching_method
                        : LectureClass::TEACHING_METHOD_SINGLE,
                    'is_biweekly_schedule' => (bool) $source->is_biweekly_schedule,
                    'is_grade_locked' => false,
                    'is_grade_published' => false,
                    'grade_locked_at' => null,
                    'grade_published_at' => null,
                    'grades_recalculated_at' => null,
                ]);

                foreach ($source->weeklySchedules as $schedule) {
                    $cloned->weeklySchedules()->create([
                        'day_of_week' => $schedule->day_of_week,
                        'start_time' => $schedule->start_time,
                        'end_time' => $schedule->end_time,
                        'meeting_type_id' => $schedule->meeting_type_id,
                        'learning_method' => $schedule->learning_method,
                        'room_id' => $schedule->room_id,
                        'sort_order' => $schedule->sort_order,
                    ]);
                }

                $cloned->distributedStudyPrograms()->sync($source->distributedStudyPrograms->pluck('id')->all());
                $cloned->distributedLectureSystems()->sync($source->distributedLectureSystems->pluck('id')->all());
                $cloned->distributedStudentClasses()->sync($source->distributedStudentClasses->pluck('id')->all());

                if ($copyLecturers) {
                    foreach ($source->lecturers as $lecturer) {
                        $cloned->lecturers()->create([
                            'employee_id' => $lecturer->employee_id,
                            'is_primary' => (bool) $lecturer->is_primary,
                            'sks_load' => $lecturer->sks_load,
                            'sort_order' => $lecturer->sort_order,
                        ]);
                    }
                }

                $copied++;
            }

            return [
                'copied' => $copied,
                'skipped_existing' => $skippedExisting,
                'source_total' => $sourceClasses->count(),
            ];
        });
    }

    /**
     * Generate or update 'scheduled' dated LectureClassSession rows from weekly schedules
     * without touching any started, completed, or rescheduled sessions.
     *
     * @return array{
     *     processed_classes: int,
     *     created_sessions: int,
     *     updated_sessions: int,
     *     skipped_no_dates: int,
     *     skipped_no_schedule: int
     * }
     */
    public function generateSchedules(
        int $academicPeriodId,
        string $unitKey,
        ?int $lectureSystemId,
        bool $syncLecturers,
    ): array {
        $programIds = $this->resolveLeafStudyProgramIdsForUnitKey($unitKey);
        if ($programIds === []) {
            return [
                'processed_classes' => 0,
                'created_sessions' => 0,
                'updated_sessions' => 0,
                'skipped_no_dates' => 0,
                'skipped_no_schedule' => 0,
            ];
        }

        $periodDates = $this->resolveMasterPeriodDates($academicPeriodId);

        return DB::transaction(function () use ($academicPeriodId, $programIds, $lectureSystemId, $syncLecturers, $periodDates): array {
            $classes = LectureClass::query()
                ->where('ref_academic_period_id', $academicPeriodId)
                ->whereIn('study_program_id', $programIds)
                ->when($lectureSystemId !== null, static fn (Builder $query): Builder => $query->where('lecture_system_id', $lectureSystemId))
                ->with(['academicPeriod', 'weeklySchedules', 'lecturers', 'sessions'])
                ->lockForUpdate()
                ->orderBy('id')
                ->get();

            $processedClasses = 0;
            $createdSessions = 0;
            $updatedSessions = 0;
            $skippedNoDates = 0;
            $skippedNoSchedule = 0;

            foreach ($classes as $class) {
                $this->authorizeUpdate($class);

                $startDateRaw = $class->start_date?->toDateString()
                    ?? $periodDates['start_date'];

                if (blank($startDateRaw)) {
                    $skippedNoDates++;
                    continue;
                }

                if ($class->weeklySchedules->isEmpty()) {
                    $skippedNoSchedule++;
                    continue;
                }

                $target = max(1, (int) ($class->meeting_count ?: 16));
                $stepDays = $class->is_biweekly_schedule ? 14 : 7;
                $startDate = Carbon::parse($startDateRaw)->startOfDay();
                $slotCount = max(1, $class->weeklySchedules->count());
                $wavesNeeded = (int) ceil($target / $slotCount) + 1;

                $candidates = [];
                foreach ($class->weeklySchedules as $slot) {
                    $slotDay = (int) $slot->day_of_week;
                    if ($slotDay < 1 || $slotDay > 7) {
                        continue;
                    }
                    $offsetDays = ($slotDay - $startDate->dayOfWeekIso + 7) % 7;
                    $firstDate = $startDate->copy()->addDays($offsetDays);

                    for ($wave = 0; $wave < $wavesNeeded; $wave++) {
                        $sessionDate = $firstDate->copy()->addDays($wave * $stepDays);
                        $candidates[] = [
                            'date' => $sessionDate->toDateString(),
                            'start_time' => substr((string) $slot->start_time, 0, 5),
                            'end_time' => substr((string) $slot->end_time, 0, 5),
                            'meeting_type_id' => $slot->meeting_type_id,
                            'learning_method' => (string) ($slot->learning_method ?: LectureClass::LEARNING_METHOD_OFFLINE),
                            'room_id' => $slot->room_id,
                            'sort_order' => (int) $slot->sort_order,
                        ];
                    }
                }

                if ($candidates === []) {
                    $skippedNoSchedule++;
                    continue;
                }

                usort($candidates, static fn (array $a, array $b): int => [$a['date'], $a['start_time'], $a['sort_order']]
                    <=> [$b['date'], $b['start_time'], $b['sort_order']]);

                $planned = array_slice($candidates, 0, $target);
                $existingByNumber = $class->sessions
                    ->where('group_number', 1)
                    ->keyBy('session_number');

                $lecturerIds = $class->lecturers->pluck('employee_id')->unique()->values()->all();

                foreach ($planned as $index => $entry) {
                    $sessionNumber = $index + 1;
                    /** @var LectureClassSession|null $existing */
                    $existing = $existingByNumber->get($sessionNumber);

                    if ($existing instanceof LectureClassSession) {
                        if (in_array((string) $existing->status, LectureClassSession::PROTECTED_STATUSES, true)) {
                            continue;
                        }

                        $existing->update([
                            'session_date' => $entry['date'],
                            'start_time' => $entry['start_time'],
                            'end_time' => $entry['end_time'],
                            'meeting_type_id' => $entry['meeting_type_id'],
                            'learning_method' => $entry['learning_method'],
                            'room_id' => $entry['room_id'],
                        ]);

                        if ($syncLecturers) {
                            $existing->lecturers()->sync($lecturerIds);
                        }

                        $updatedSessions++;
                        continue;
                    }

                    $created = $class->sessions()->create([
                        'session_number' => $sessionNumber,
                        'group_number' => 1,
                        'session_date' => $entry['date'],
                        'start_time' => $entry['start_time'],
                        'end_time' => $entry['end_time'],
                        'meeting_type_id' => $entry['meeting_type_id'],
                        'learning_method' => $entry['learning_method'],
                        'room_id' => $entry['room_id'],
                        'status' => LectureClassSession::STATUS_SCHEDULED,
                    ]);

                    if ($syncLecturers) {
                        $created->lecturers()->sync($lecturerIds);
                    }

                    $createdSessions++;
                }

                $processedClasses++;
            }

            return [
                'processed_classes' => $processedClasses,
                'created_sessions' => $createdSessions,
                'updated_sessions' => $updatedSessions,
                'skipped_no_dates' => $skippedNoDates,
                'skipped_no_schedule' => $skippedNoSchedule,
            ];
        });
    }

    /**
     * Bulk lock or unlock grades for selected lecture classes.
     */
    public function lockGrades(Collection $classes, bool $locked): int
    {
        return DB::transaction(function () use ($classes, $locked): int {
            $records = LectureClass::query()
                ->whereKey($classes->pluck('id')->all())
                ->lockForUpdate()
                ->get();

            $timestamp = $locked ? now() : null;
            $actor = auth()->user();
            $lockedBy = $locked && $actor !== null ? (int) $actor->getKey() : null;
            $lockedByName = $locked && $actor !== null ? (string) $actor->name : null;

            foreach ($records as $class) {
                $this->authorizeUpdate($class);
                $class->update([
                    'is_grade_locked' => $locked,
                    'grade_locked_at' => $timestamp,
                    'grade_locked_by' => $lockedBy,
                    'grade_locked_by_name' => $lockedByName,
                ]);
            }

            return $records->count();
        });
    }

    /**
     * Bulk publish or hide grades for selected lecture classes.
     */
    public function publishGrades(Collection $classes, bool $published): int
    {
        return DB::transaction(function () use ($classes, $published): int {
            $records = LectureClass::query()
                ->whereKey($classes->pluck('id')->all())
                ->lockForUpdate()
                ->get();

            $timestamp = $published ? now() : null;

            foreach ($records as $class) {
                $this->authorizeUpdate($class);
                $class->update([
                    'is_grade_published' => $published,
                    'grade_published_at' => $timestamp,
                ]);
            }

            return $records->count();
        });
    }

    /**
     * Bulk recalculate grades for eligible selected classes, skipping Block courses
     * and classes with locked grades. Updates grades_recalculated_at cleanly until
     * lecture_classes are linked to a dedicated student grade table.
     *
     * @return array{processed: int, skipped_block: int, skipped_locked: int, has_student_grades: bool}
     */
    public function recalculateGrades(Collection $classes): array
    {
        return DB::transaction(function () use ($classes): array {
            $records = LectureClass::query()
                ->whereKey($classes->pluck('id')->all())
                ->with(['course.courseType'])
                ->lockForUpdate()
                ->get();

            $processed = 0;
            $skippedBlock = 0;
            $skippedLocked = 0;

            foreach ($records as $class) {
                $this->authorizeUpdate($class);

                if ($class->is_grade_locked) {
                    $skippedLocked++;
                    continue;
                }

                if ($this->isBlockCourseType($class->course?->courseType)) {
                    $skippedBlock++;
                    continue;
                }

                $class->update([
                    'grades_recalculated_at' => now(),
                ]);

                $processed++;
            }

            return [
                'processed' => $processed,
                'skipped_block' => $skippedBlock,
                'skipped_locked' => $skippedLocked,
                'has_student_grades' => false,
            ];
        });
    }

    /**
     * Reset class-level evaluation components from each course's evaluation components
     * or matching EvaluationTemplate, skipping locked classes and classes without templates.
     *
     * @return array{reset: int, skipped_locked: int, skipped_no_template: int}
     */
    public function resetGradeComposition(Collection $classes): array
    {
        return DB::transaction(function () use ($classes): array {
            $records = LectureClass::query()
                ->whereKey($classes->pluck('id')->all())
                ->with(['course.evaluationComponents.children'])
                ->lockForUpdate()
                ->get();

            $reset = 0;
            $skippedLocked = 0;
            $skippedNoTemplate = 0;

            foreach ($records as $class) {
                $this->authorizeUpdate($class);

                if ($class->is_grade_locked) {
                    $skippedLocked++;
                    continue;
                }

                $components = $this->resolveClassEvaluationComposition($class);

                if ($components === []) {
                    $skippedNoTemplate++;
                    continue;
                }

                $existingBefore = $class->evaluationComponents()->with('gradeElement')->get();
                $oldData = $existingBefore->isNotEmpty()
                    ? $existingBefore->values()->map(static fn (LectureClassEvaluationComponent $c): array => [
                        'name' => mb_strtoupper(trim((string) ($c->gradeElement?->name ?? 'KOMPONEN'))),
                        'weight' => number_format((float) $c->weight, 2, '.', ''),
                    ])->all()
                    : null;

                LectureClassEvaluationComponent::query()
                    ->where('lecture_class_id', $class->getKey())
                    ->delete();

                $sortOrder = 1;
                foreach ($components as $item) {
                    LectureClassEvaluationComponent::query()->create([
                        'lecture_class_id' => $class->getKey(),
                        'grade_element_id' => $item['grade_element_id'],
                        'evaluation_type_code' => $item['evaluation_type_code'],
                        'weight' => $item['weight'],
                        'is_passing_requirement' => $item['is_passing_requirement'],
                        'sort_order' => $sortOrder++,
                    ]);
                }

                if (Schema::hasTable('lecture_class_composition_histories')) {
                    $newAfter = $class->evaluationComponents()->with('gradeElement')->get();
                    $newData = $newAfter->values()->map(static fn (LectureClassEvaluationComponent $c): array => [
                        'name' => mb_strtoupper(trim((string) ($c->gradeElement?->name ?? 'KOMPONEN'))),
                        'weight' => number_format((float) $c->weight, 2, '.', ''),
                    ])->all();

                    LectureClassCompositionHistory::query()->create([
                        'lecture_class_id' => $class->getKey(),
                        'action_label' => __('academic.class_data.class_grades.composition_history.actions.reset'),
                        'user_id' => auth()->id(),
                        'old_data' => $oldData,
                        'new_data' => $newData,
                        'recorded_at' => now(),
                    ]);
                }

                $reset++;
            }

            return [
                'reset' => $reset,
                'skipped_locked' => $skippedLocked,
                'skipped_no_template' => $skippedNoTemplate,
            ];
        });
    }

    /**
     * Check whether a course type represents a Block (Blok) course.
     */
    public function isBlockCourseType(?RefCourseType $courseType): bool
    {
        if (! $courseType instanceof RefCourseType) {
            return false;
        }

        $name = mb_strtolower(trim((string) $courseType->name));
        $code = mb_strtolower(trim((string) $courseType->code));

        return str_contains($name, 'blok')
            || str_contains($name, 'block')
            || in_array($code, ['blok', 'block'], true);
    }

    /**
     * Resolve flattened leaf evaluation component rows from the course or matching template.
     *
     * @return list<array{
     *     grade_element_id: int,
     *     evaluation_type_code: string|null,
     *     weight: float,
     *     is_passing_requirement: bool
     * }>
     */
    public function resolveClassEvaluationComposition(LectureClass $class): array
    {
        $course = $class->course;
        if ($course === null) {
            return [];
        }

        // 1. Prefer course-level evaluation components (child weights are already effective course percentages).
        $courseParents = $course->relationLoaded('evaluationComponents')
            ? $course->evaluationComponents
            : $course->evaluationComponents()->with('children')->get();

        $fromCourse = [];
        foreach ($courseParents as $parent) {
            $children = $parent->children ?? collect();
            if ($children->isNotEmpty()) {
                foreach ($children as $child) {
                    if ($child->grade_element_id === null) {
                        continue;
                    }
                    $fromCourse[] = [
                        'grade_element_id' => (int) $child->grade_element_id,
                        'evaluation_type_code' => filled($child->evaluation_type_code)
                            ? (string) $child->evaluation_type_code
                            : ($parent->evaluation_type_code ? (string) $parent->evaluation_type_code : null),
                        'weight' => round((float) $child->weight, 2),
                        'is_passing_requirement' => (bool) $child->is_passing_requirement,
                    ];
                }
                continue;
            }

            if ($parent->grade_element_id === null) {
                continue;
            }

            $fromCourse[] = [
                'grade_element_id' => (int) $parent->grade_element_id,
                'evaluation_type_code' => filled($parent->evaluation_type_code)
                    ? (string) $parent->evaluation_type_code
                    : null,
                'weight' => round((float) $parent->weight, 2),
                'is_passing_requirement' => (bool) $parent->is_passing_requirement,
            ];
        }

        if ($fromCourse !== []) {
            return $fromCourse;
        }

        // 2. Fallback to matching EvaluationTemplate for (study_program_id, curriculum_year, course_type_id).
        if (
            $course->course_type_id === null
            || ! Schema::hasTable('evaluation_templates')
            || ! Schema::hasTable('evaluation_template_components')
        ) {
            return [];
        }

        $template = EvaluationTemplate::query()
            ->withoutUnitScope()
            ->where('study_program_id', $class->study_program_id)
            ->where('curriculum_year', trim((string) $class->curriculum_year))
            ->where('course_type_id', $course->course_type_id)
            ->with('topLevelComponents.children')
            ->first();

        if (! $template instanceof EvaluationTemplate || $template->topLevelComponents->isEmpty()) {
            return [];
        }

        $fromTemplate = [];
        foreach ($template->topLevelComponents as $parent) {
            $parentWeight = round((float) $parent->weight, 2);
            $children = $parent->children;

            if ($children->isNotEmpty()) {
                $childCount = $children->count();
                $effectiveSum = 0.0;

                foreach ($children->values() as $index => $child) {
                    $effectiveWeight = round(($parentWeight * (float) $child->weight) / 100.0, 2);
                    if ($index === $childCount - 1) {
                        $residual = round($parentWeight - ($effectiveSum + $effectiveWeight), 2);
                        if (abs($residual) <= 0.05) {
                            $effectiveWeight = round($effectiveWeight + $residual, 2);
                        }
                    }
                    $effectiveSum = round($effectiveSum + $effectiveWeight, 2);

                    $fromTemplate[] = [
                        'grade_element_id' => (int) $child->grade_element_id,
                        'evaluation_type_code' => filled($child->evaluation_type_code)
                            ? (string) $child->evaluation_type_code
                            : null,
                        'weight' => $effectiveWeight,
                        'is_passing_requirement' => (bool) $child->is_passing_requirement,
                    ];
                }
                continue;
            }

            $fromTemplate[] = [
                'grade_element_id' => (int) $parent->grade_element_id,
                'evaluation_type_code' => filled($parent->evaluation_type_code)
                    ? (string) $parent->evaluation_type_code
                    : null,
                'weight' => $parentWeight,
                'is_passing_requirement' => (bool) $parent->is_passing_requirement,
            ];
        }

        return $fromTemplate;
    }

    public function authorizeUpdate(LectureClass $class): void
    {
        if (auth()->check()) {
            Gate::authorize('update', $class);
        }
    }

    public function previewDateSync(int $academicPeriodId, int $studyProgramId, ?string $curriculumYear, string $startDate, string $endDate): array
    {
        Validator::validate(['start' => $startDate, 'end' => $endDate], [
            'start' => 'required|date_format:Y-m-d',
            'end' => 'required|date_format:Y-m-d|after_or_equal:start',
        ]);

        $query = $this->matchingClasses($academicPeriodId, $studyProgramId, $curriculumYear)
            ->with('course')->orderBy('id');
        if (DB::transactionLevel() > 0) {
            $query->lockForUpdate();
        }

        $classes = $query->get();
        $blocked = LectureClassSession::query()->whereIn('lecture_class_id', $classes->modelKeys())
            ->whereIn('status', LectureClassSession::PROTECTED_STATUSES)
            ->when(DB::transactionLevel() > 0, fn ($sessions) => $sessions->lockForUpdate())
            ->pluck('lecture_class_id')->flip();

        $rows = [];
        foreach ($classes as $class) {
            $skip = $blocked->has($class->id);
            $rows[] = [
                'id' => $class->id,
                'course_label' => $class->course_display_label,
                'class_name' => $class->name,
                'current_dates' => ($class->start_date?->toDateString() ?? '—').' → '.($class->end_date?->toDateString() ?? '—'),
                'new_dates' => $skip ? '—' : "$startDate → $endDate",
                'status_badge' => $skip ? 'skipped' : 'eligible',
                'reason' => $skip ? __('class_batch.blocked') : '',
            ];
        }

        return [
            'total' => count($rows), 'eligible' => count($rows) - $blocked->count(),
            'skipped' => $blocked->count(), 'rows' => $rows,
        ];
    }

    public function startLog(string $type, int $academicPeriodId, int $studyProgramId, ?string $curriculumYear, ?int $userId): LectureClassBatchLog
    {
        return LectureClassBatchLog::create([
            'type' => $type, 'ref_academic_period_id' => $academicPeriodId,
            'study_program_id' => $studyProgramId, 'curriculum_year' => $curriculumYear,
            'user_id' => $userId, 'status' => 'running', 'notes' => __('class_batch.running'),
        ]);
    }

    public function finishLog(LectureClassBatchLog $log, int $started, int $success, int $skipped, int $failed, string $notes, array $details, bool $aborted = false): LectureClassBatchLog
    {
        $log->update([
            'total_count' => $success + $skipped + $failed,
            'success_count' => $success, 'skipped_count' => $skipped, 'failed_count' => $failed,
            'duration_ms' => (int) round((hrtime(true) - $started) / 1e6),
            'status' => $aborted || ($failed && ! $success) ? 'failed' : 'completed',
            'notes' => $notes, 'error_details' => $details,
        ]);

        return $log;
    }

    public function executeDateSync(int $academicPeriodId, int $studyProgramId, ?string $curriculumYear, string $startDate, string $endDate, ?int $userId): LectureClassBatchLog
    {
        $started = hrtime(true);
        $log = $this->startLog(LectureClassBatchLog::SYNC_DATES, $academicPeriodId, $studyProgramId, $curriculumYear, $userId);
        $preview = null;
        $details = [];

        try {
            return DB::transaction(function () use ($academicPeriodId, $studyProgramId, $curriculumYear, $startDate, $endDate, $started, $log, &$preview, &$details) {
                $preview = $this->previewDateSync($academicPeriodId, $studyProgramId, $curriculumYear, $startDate, $endDate);
                $eligible = [];
                foreach ($preview['rows'] as $row) {
                    if ($row['status_badge'] === 'skipped') {
                        $details[] = $row['course_label'].' / '.$row['class_name'].' — '.$row['reason'];
                    } else {
                        $eligible[] = $row['id'];
                    }
                }

                foreach (LectureClass::query()->whereKey($eligible)->get() as $class) {
                    $this->authorizeUpdate($class);
                    $class->update(['start_date' => $startDate, 'end_date' => $endDate]);
                }

                return $this->finishLog($log, $started, count($eligible), count($details), 0, "$startDate → $endDate", $details);
            });
        } catch (Throwable $exception) {
            report($exception);
            $message = __('class_batch.sync_failed');

            return $this->finishLog($log, $started, 0, $preview['skipped'] ?? 0, $preview['eligible'] ?? 0, $message, [...$details, $message], true);
        }
    }
}
