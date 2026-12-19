<?php

namespace App\Services\Academic;

use App\Models\Academic\CurriculumGraduationPredicate;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Kurikulum Prodi > Predikat Kelulusan operations:
 * ordered retrieval, logic-free ViewModels, transactional validation/saving (including descending
 * IPK Bawah ordering by order_number), and cross-program/year copy with Step 2 preview data.
 */
class CurriculumGraduationPredicateService
{
    /**
     * Return all graduation predicates configured for the given curriculum ordered by order_number ascending.
     *
     * @return Collection<int, CurriculumGraduationPredicate>
     */
    public function getPredicates(StudyProgramCurriculum $curriculum): Collection
    {
        if (! Schema::hasTable('curriculum_graduation_predicates')) {
            return collect();
        }

        return $curriculum->graduationPredicates()
            ->orderBy('order_number')
            ->orderBy('id')
            ->get();
    }

    /**
     * Format a curriculum's graduation predicates into logic-free row arrays for zero-@php Blade rendering.
     *
     * @return list<array{
     *     id: int,
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string,
     *     min_gpa: float,
     *     max_gpa: float,
     *     gpa_range: string,
     *     max_study_semesters: int|null,
     *     study_duration_label: string,
     *     additional_requirements: list<string>
     * }>
     */
    public function formatForView(StudyProgramCurriculum $curriculum): array
    {
        return $this->formatCollectionForView($this->getPredicates($curriculum));
    }

    /**
     * Format an Eloquent Collection of CurriculumGraduationPredicate records into View Mode row arrays.
     *
     * @param  Collection<int, CurriculumGraduationPredicate>  $predicates
     * @return list<array{
     *     id: int,
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string,
     *     min_gpa: float,
     *     max_gpa: float,
     *     gpa_range: string,
     *     max_study_semesters: int|null,
     *     study_duration_label: string,
     *     additional_requirements: list<string>
     * }>
     */
    public function formatCollectionForView(Collection $predicates): array
    {
        return $predicates
            ->values()
            ->map(function (CurriculumGraduationPredicate $predicate): array {
                $requirements = [];

                if ($predicate->no_retake_course) {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.no_retake_course');
                }

                if ($predicate->no_leave_or_inactive) {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.no_leave_or_inactive');
                }

                if ($predicate->is_new_student_only) {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.fields.is_new_student_only');
                }

                $minCourseGrade = trim((string) ($predicate->min_course_grade ?? ''));
                if ($minCourseGrade !== '') {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.min_course_grade_item', [
                        'grade' => $minCourseGrade,
                    ]);
                }

                $minThesisGrade = trim((string) ($predicate->min_thesis_grade ?? ''));
                if ($minThesisGrade !== '') {
                    $requirements[] = __('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.min_thesis_grade_item', [
                        'grade' => $minThesisGrade,
                    ]);
                }

                $maxStudySemesters = $predicate->max_study_semesters !== null
                    ? (int) $predicate->max_study_semesters
                    : null;

                return [
                    'id' => (int) $predicate->getKey(),
                    'order_number' => (int) $predicate->order_number,
                    'code' => (string) $predicate->code,
                    'name_id' => (string) $predicate->name_id,
                    'name_en' => filled($predicate->name_en) ? (string) $predicate->name_en : '',
                    'min_gpa' => round((float) $predicate->min_gpa, 2),
                    'max_gpa' => round((float) $predicate->max_gpa, 2),
                    'gpa_range' => sprintf(
                        '%s - %s',
                        $this->formatIndonesianDecimal($predicate->min_gpa),
                        $this->formatIndonesianDecimal($predicate->max_gpa),
                    ),
                    'max_study_semesters' => $maxStudySemesters,
                    'study_duration_label' => $maxStudySemesters !== null
                        ? __('academic.curriculum_management.study_program_curricula.graduation_predicates.labels.semester_duration', [
                            'count' => $maxStudySemesters,
                        ])
                        : '-',
                    'additional_requirements' => $requirements,
                ];
            })
            ->all();
    }

    /**
     * Prepare Repeater-ready Edit Mode rows hydrated with dot-decimal numbers so HTML numeric inputs
     * never discard values, or a single blank starter row (order_number = 1) when none exist yet.
     *
     * @return list<array{
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string|null,
     *     min_gpa: string|null,
     *     max_gpa: string|null,
     *     max_study_semesters: int|null,
     *     no_retake_course: bool,
     *     no_leave_or_inactive: bool,
     *     is_new_student_only: bool,
     *     min_course_grade: string|null,
     *     min_thesis_grade: string|null
     * }>
     */
    public function formatForEdit(StudyProgramCurriculum $curriculum): array
    {
        $existing = $this->getPredicates($curriculum);

        if ($existing->isEmpty()) {
            return [
                [
                    'order_number' => 1,
                    'code' => '',
                    'name_id' => '',
                    'name_en' => null,
                    'min_gpa' => null,
                    'max_gpa' => null,
                    'max_study_semesters' => null,
                    'no_retake_course' => false,
                    'no_leave_or_inactive' => false,
                    'is_new_student_only' => false,
                    'min_course_grade' => null,
                    'min_thesis_grade' => null,
                ],
            ];
        }

        return $existing
            ->values()
            ->map(static fn (CurriculumGraduationPredicate $predicate): array => [
                'order_number' => (int) $predicate->order_number,
                'code' => (string) $predicate->code,
                'name_id' => (string) $predicate->name_id,
                'name_en' => filled($predicate->name_en) ? (string) $predicate->name_en : null,
                'min_gpa' => number_format((float) $predicate->min_gpa, 2, '.', ''),
                'max_gpa' => number_format((float) $predicate->max_gpa, 2, '.', ''),
                'max_study_semesters' => $predicate->max_study_semesters !== null
                    ? (int) $predicate->max_study_semesters
                    : null,
                'no_retake_course' => (bool) $predicate->no_retake_course,
                'no_leave_or_inactive' => (bool) $predicate->no_leave_or_inactive,
                'is_new_student_only' => (bool) $predicate->is_new_student_only,
                'min_course_grade' => filled($predicate->min_course_grade)
                    ? (string) $predicate->min_course_grade
                    : null,
                'min_thesis_grade' => filled($predicate->min_thesis_grade)
                    ? (string) $predicate->min_thesis_grade
                    : null,
            ])
            ->all();
    }

    /**
     * Validate, normalize, and atomically replace graduation predicate rows for a curriculum.
     * Clears existing rows cleanly when $rows is empty.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function savePredicates(StudyProgramCurriculum $curriculum, array $rows): void
    {
        $normalizedRows = $this->validateAndNormalizeRows($rows);

        DB::transaction(static function () use ($curriculum, $normalizedRows): void {
            CurriculumGraduationPredicate::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->delete();

            foreach ($normalizedRows as $row) {
                CurriculumGraduationPredicate::query()->create([
                    'study_program_curriculum_id' => $curriculum->getKey(),
                    'order_number' => $row['order_number'],
                    'code' => $row['code'],
                    'name_id' => $row['name_id'],
                    'name_en' => $row['name_en'],
                    'min_gpa' => $row['min_gpa'],
                    'max_gpa' => $row['max_gpa'],
                    'max_study_semesters' => $row['max_study_semesters'],
                    'no_retake_course' => $row['no_retake_course'],
                    'no_leave_or_inactive' => $row['no_leave_or_inactive'],
                    'is_new_student_only' => $row['is_new_student_only'],
                    'min_course_grade' => $row['min_course_grade'],
                    'min_thesis_grade' => $row['min_thesis_grade'],
                ]);
            }
        });
    }

    /**
     * Copy graduation predicates from a source (study program, curriculum year) to a different
     * target tuple inside a transaction, creating the target StudyProgramCurriculum header when needed.
     *
     * @return array{copied: int, empty_source: bool, target_curriculum_id?: int}
     */
    public function copyPredicates(
        int $sourceStudyProgramId,
        string $sourceYear,
        int $targetStudyProgramId,
        string $targetYear,
    ): array {
        $normalizedSourceYear = trim($sourceYear);
        $normalizedTargetYear = trim($targetYear);

        if (
            $sourceStudyProgramId === $targetStudyProgramId
            && $normalizedSourceYear === $normalizedTargetYear
        ) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.different_source_target'),
            );
        }

        $sourceCurriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $sourceStudyProgramId)
            ->where('curriculum_year', $normalizedSourceYear)
            ->first();

        if (! $sourceCurriculum instanceof StudyProgramCurriculum) {
            return [
                'copied' => 0,
                'empty_source' => true,
            ];
        }

        $sourcePredicates = $this->getPredicates($sourceCurriculum);

        if ($sourcePredicates->isEmpty()) {
            return [
                'copied' => 0,
                'empty_source' => true,
            ];
        }

        $payloadRows = $sourcePredicates
            ->values()
            ->map(static fn (CurriculumGraduationPredicate $predicate): array => [
                'order_number' => (int) $predicate->order_number,
                'code' => (string) $predicate->code,
                'name_id' => (string) $predicate->name_id,
                'name_en' => filled($predicate->name_en) ? (string) $predicate->name_en : null,
                'min_gpa' => round((float) $predicate->min_gpa, 2),
                'max_gpa' => round((float) $predicate->max_gpa, 2),
                'max_study_semesters' => $predicate->max_study_semesters !== null
                    ? (int) $predicate->max_study_semesters
                    : null,
                'no_retake_course' => (bool) $predicate->no_retake_course,
                'no_leave_or_inactive' => (bool) $predicate->no_leave_or_inactive,
                'is_new_student_only' => (bool) $predicate->is_new_student_only,
                'min_course_grade' => filled($predicate->min_course_grade)
                    ? (string) $predicate->min_course_grade
                    : null,
                'min_thesis_grade' => filled($predicate->min_thesis_grade)
                    ? (string) $predicate->min_thesis_grade
                    : null,
            ])
            ->all();

        return DB::transaction(function () use (
            $targetStudyProgramId,
            $normalizedTargetYear,
            $payloadRows,
        ): array {
            $targetCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->firstOrCreate([
                    'study_program_id' => $targetStudyProgramId,
                    'curriculum_year' => $normalizedTargetYear,
                ]);

            $this->savePredicates($targetCurriculum, $payloadRows);

            return [
                'copied' => count($payloadRows),
                'empty_source' => false,
                'target_curriculum_id' => (int) $targetCurriculum->getKey(),
            ];
        });
    }

    /**
     * Determine whether the given (study_program_id, curriculum_year) tuple has at least one
     * graduation predicate available to copy.
     */
    public function hasPredicatesForTuple(int $studyProgramId, string $curriculumYear): bool
    {
        if (! Schema::hasTable('curriculum_graduation_predicates')) {
            return false;
        }

        $curriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $studyProgramId)
            ->where('curriculum_year', trim($curriculumYear))
            ->first();

        if (! $curriculum instanceof StudyProgramCurriculum) {
            return false;
        }

        return $curriculum->graduationPredicates()->exists();
    }

    /**
     * Build logic-free preview ViewModel payload for Step 2 of the Salin Predikat Kelulusan modal.
     *
     * @return array{
     *     source_summary: array{program: string, year: string},
     *     target_summary: array{program: string, year: string},
     *     rows: list<array<string, mixed>>,
     *     count: int
     * }
     */
    public function buildCopyPreviewData(
        int $sourceStudyProgramId,
        string $sourceYear,
        int $targetStudyProgramId,
        string $targetYear,
    ): array {
        $normalizedSourceYear = trim($sourceYear);
        $normalizedTargetYear = trim($targetYear);

        $sourceCurriculum = StudyProgramCurriculum::query()
            ->withoutUnitScope()
            ->where('study_program_id', $sourceStudyProgramId)
            ->where('curriculum_year', $normalizedSourceYear)
            ->first();

        $rows = $sourceCurriculum instanceof StudyProgramCurriculum
            ? $this->formatForView($sourceCurriculum)
            : [];

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->whereIn('id', array_values(array_unique([$sourceStudyProgramId, $targetStudyProgramId])))
            ->get()
            ->keyBy('id');

        $sourceProgram = $programs->get($sourceStudyProgramId);
        $targetProgram = $programs->get($targetStudyProgramId);

        return [
            'source_summary' => [
                'program' => $sourceProgram instanceof StudyProgram ? $sourceProgram->formatted_name : '-',
                'year' => $normalizedSourceYear !== '' ? $normalizedSourceYear : '-',
            ],
            'target_summary' => [
                'program' => $targetProgram instanceof StudyProgram ? $targetProgram->formatted_name : '-',
                'year' => $normalizedTargetYear !== '' ? $normalizedTargetYear : '-',
            ],
            'rows' => $rows,
            'count' => count($rows),
        ];
    }

    /**
     * Format a decimal number using Indonesian decimal formatting (e.g. 3,51 or 4,00).
     */
    public function formatIndonesianDecimal(float|int|string|null $value): string
    {
        return number_format((float) ($value ?? 0), 2, ',', '.');
    }

    /**
     * Normalize numeric input supporting both dot decimals (e.g. "3.51") and Indonesian
     * comma decimals (e.g. "3,51"), returning null when empty or non-numeric.
     */
    public function normalizeDecimalInput(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        if (str_contains($trimmed, ',') && ! str_contains($trimmed, '.')) {
            $trimmed = str_replace(',', '.', $trimmed);
        } elseif (str_contains($trimmed, ',') && str_contains($trimmed, '.')) {
            $trimmed = str_replace('.', '', $trimmed);
            $trimmed = str_replace(',', '.', $trimmed);
        }

        return is_numeric($trimmed) ? $trimmed : null;
    }

    /**
     * Validate and normalize submitted graduation predicate rows, enforcing unique order numbers,
     * unique case-insensitive codes, valid GPA bounds (0.00 <= min_gpa <= max_gpa <= 4.00),
     * positive study semester cap when filled, and descending min_gpa ordered by order_number asc.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     * @return list<array{
     *     order_number: int,
     *     code: string,
     *     name_id: string,
     *     name_en: string|null,
     *     min_gpa: float,
     *     max_gpa: float,
     *     max_study_semesters: int|null,
     *     no_retake_course: bool,
     *     no_leave_or_inactive: bool,
     *     is_new_student_only: bool,
     *     min_course_grade: string|null,
     *     min_thesis_grade: string|null
     * }>
     */
    public function validateAndNormalizeRows(array $rows): array
    {
        $items = array_values($rows);

        if ($items === []) {
            return [];
        }

        $seenOrderNumbers = [];
        $seenCodes = [];
        $normalized = [];

        foreach ($items as $row) {
            $rawOrder = $row['order_number'] ?? null;
            $orderString = is_int($rawOrder) || is_float($rawOrder)
                ? (string) $rawOrder
                : trim((string) ($rawOrder ?? ''));

            if ($orderString === '' || ! ctype_digit($orderString) || (int) $orderString < 1) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.order_number_required'),
                );
            }

            $orderNumber = (int) $orderString;

            if (array_key_exists($orderNumber, $seenOrderNumbers)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.duplicate_order_number', [
                        'number' => $orderNumber,
                    ]),
                );
            }
            $seenOrderNumbers[$orderNumber] = true;

            $code = trim((string) ($row['code'] ?? ''));
            if ($code === '' || mb_strlen($code) > 20) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.code_required'),
                );
            }

            $codeKey = mb_strtolower($code);
            if (array_key_exists($codeKey, $seenCodes)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.duplicate_code', [
                        'code' => $code,
                    ]),
                );
            }
            $seenCodes[$codeKey] = true;

            $nameId = trim((string) ($row['name_id'] ?? ''));
            if ($nameId === '' || mb_strlen($nameId) > 150) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.name_id_required', [
                        'code' => $code,
                    ]),
                );
            }

            $nameEnRaw = trim((string) ($row['name_en'] ?? ''));
            $nameEn = $nameEnRaw !== '' ? mb_substr($nameEnRaw, 0, 150) : null;

            $rawMinGpa = $this->normalizeDecimalInput($row['min_gpa'] ?? null);
            $rawMaxGpa = $this->normalizeDecimalInput($row['max_gpa'] ?? null);

            if ($rawMinGpa === null || $rawMaxGpa === null) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_gpa_numeric', [
                        'code' => $code,
                    ]),
                );
            }

            $minGpa = round((float) $rawMinGpa, 2);
            $maxGpa = round((float) $rawMaxGpa, 2);

            if ($minGpa < 0.0 || $maxGpa > 4.0 || $minGpa > $maxGpa) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_gpa_range', [
                        'code' => $code,
                    ]),
                );
            }

            $maxStudySemesters = null;
            $rawSemesters = $row['max_study_semesters'] ?? null;
            $semesterString = is_int($rawSemesters) || is_float($rawSemesters)
                ? (string) $rawSemesters
                : trim((string) ($rawSemesters ?? ''));

            if ($semesterString !== '') {
                if (! ctype_digit($semesterString) || (int) $semesterString < 1) {
                    throw new InvalidArgumentException(
                        __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.invalid_study_semesters', [
                            'code' => $code,
                        ]),
                    );
                }

                $maxStudySemesters = (int) $semesterString;
            }

            $minCourseGradeRaw = trim((string) ($row['min_course_grade'] ?? ''));
            $minThesisGradeRaw = trim((string) ($row['min_thesis_grade'] ?? ''));

            $normalized[] = [
                'order_number' => $orderNumber,
                'code' => $code,
                'name_id' => $nameId,
                'name_en' => $nameEn,
                'min_gpa' => $minGpa,
                'max_gpa' => $maxGpa,
                'max_study_semesters' => $maxStudySemesters,
                'no_retake_course' => (bool) ($row['no_retake_course'] ?? false),
                'no_leave_or_inactive' => (bool) ($row['no_leave_or_inactive'] ?? false),
                'is_new_student_only' => (bool) ($row['is_new_student_only'] ?? false),
                'min_course_grade' => $minCourseGradeRaw !== '' ? mb_substr($minCourseGradeRaw, 0, 10) : null,
                'min_thesis_grade' => $minThesisGradeRaw !== '' ? mb_substr($minThesisGradeRaw, 0, 10) : null,
            ];
        }

        usort(
            $normalized,
            static fn (array $left, array $right): int => $left['order_number'] <=> $right['order_number'],
        );

        $previousMinGpa = null;

        foreach ($normalized as $row) {
            if ($previousMinGpa !== null && $row['min_gpa'] > $previousMinGpa) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.study_program_curricula.graduation_predicates.validation.descending_min_gpa'),
                );
            }

            $previousMinGpa = $row['min_gpa'];
        }

        return $normalized;
    }
}
