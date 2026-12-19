<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CurriculumCourseEquivalency;
use App\Models\Academic\StudyProgramCurriculum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Kurikulum Prodi > Ekivalensi Mata Kuliah
 * operations: source curriculum year discovery, source course lookup, mapped row ViewModels,
 * 3-tier automatic Rekomendasi course matching, and transactional 1-to-many / many-to-many
 * equivalency persistence.
 */
class CurriculumEquivalencyService
{
    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
    ) {}

    /**
     * Build associative source curriculum year options (['2022' => '2022', ...]) excluding
     * the current curriculum's year. Prioritizes years where a StudyProgramCurriculum already
     * exists for the same study_program_id (descending), followed by other distinct curriculum
     * years from ref_curriculum_years, academic_courses, and other study program curricula.
     *
     * @return array<string, string>
     */
    public function getSourceCurriculumYearOptions(StudyProgramCurriculum $curriculum): array
    {
        $currentYear = trim((string) $curriculum->curriculum_year);
        $prioritizedYears = [];
        $otherYears = [];

        if (Schema::hasTable('study_program_curricula')) {
            $prioritizedYears = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $curriculum->study_program_id)
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->where('curriculum_year', '!=', $currentYear)
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '' && $year !== $currentYear)
                ->unique()
                ->values()
                ->all();

            usort($prioritizedYears, static fn (string $a, string $b): int => strnatcmp($b, $a));

            $allCurriculumYears = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->where('curriculum_year', '!=', $currentYear)
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '' && $year !== $currentYear)
                ->all();

            $otherYears = array_merge($otherYears, $allCurriculumYears);
        }

        if (Schema::hasTable('ref_curriculum_years')) {
            $yearColumn = null;

            foreach (['year', 'curriculum_year', 'code', 'name'] as $candidateColumn) {
                if (Schema::hasColumn('ref_curriculum_years', $candidateColumn)) {
                    $yearColumn = $candidateColumn;
                    break;
                }
            }

            if ($yearColumn !== null) {
                $refYears = DB::table('ref_curriculum_years')
                    ->whereNotNull($yearColumn)
                    ->distinct()
                    ->pluck($yearColumn)
                    ->map(static fn (mixed $year): string => trim((string) $year))
                    ->filter(static fn (string $year): bool => $year !== '' && $year !== $currentYear)
                    ->all();

                $otherYears = array_merge($otherYears, $refYears);
            }
        }

        if (Schema::hasTable('academic_courses') && Schema::hasColumn('academic_courses', 'curriculum_year')) {
            $courseYears = Course::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->where('curriculum_year', '!=', $currentYear)
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '' && $year !== $currentYear)
                ->all();

            $otherYears = array_merge($otherYears, $courseYears);
        }

        $otherYears = array_values(array_diff(array_unique($otherYears), $prioritizedYears));
        usort($otherYears, static fn (string $a, string $b): int => strnatcmp($b, $a));

        $orderedYears = array_merge($prioritizedYears, $otherYears);

        if ($orderedYears === []) {
            $baselineYears = array_map(
                static fn (int|string $year): string => trim((string) $year),
                array_keys($this->studyProgramSettingService->buildCurriculumYearOptions()),
            );

            $orderedYears = array_values(array_filter(
                array_unique($baselineYears),
                static fn (string $year): bool => $year !== '' && $year !== $currentYear,
            ));

            usort($orderedYears, static fn (string $a, string $b): int => strnatcmp($b, $a));
        }

        $options = [];

        foreach ($orderedYears as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Resolve candidate source Course models for a target curriculum and source curriculum year.
     * Uses mapped courses from the matching StudyProgramCurriculum ($study_program_id, $sourceYear)
     * when present and non-empty; otherwise falls back to Course rows in $sourceYear belonging
     * to the same study program or flagged as MKU (is_mku = true), ordered by code ascending.
     *
     * @return Collection<int, Course>
     */
    public function getSourceCourses(StudyProgramCurriculum $curriculum, string $sourceYear): Collection
    {
        $normalizedSourceYear = trim($sourceYear);
        $currentYear = trim((string) $curriculum->curriculum_year);

        if (
            $normalizedSourceYear === ''
            || $normalizedSourceYear === $currentYear
            || ! Schema::hasTable('academic_courses')
        ) {
            return collect();
        }

        if (
            Schema::hasTable('study_program_curricula')
            && Schema::hasTable('study_program_curriculum_courses')
        ) {
            $sourceCurriculum = StudyProgramCurriculum::query()
                ->withoutUnitScope()
                ->where('study_program_id', $curriculum->study_program_id)
                ->where('curriculum_year', $normalizedSourceYear)
                ->first();

            if ($sourceCurriculum instanceof StudyProgramCurriculum) {
                $mappedCourseIds = $sourceCurriculum->curriculumCourses()
                    ->pluck('course_id')
                    ->map(static fn (mixed $id): int => (int) $id)
                    ->unique()
                    ->values()
                    ->all();

                if ($mappedCourseIds !== []) {
                    return Course::query()
                        ->withoutUnitScope()
                        ->whereIn('id', $mappedCourseIds)
                        ->orderBy('code')
                        ->orderBy('id')
                        ->get();
                }
            }
        }

        return Course::query()
            ->withoutUnitScope()
            ->where('curriculum_year', $normalizedSourceYear)
            ->where(static function (Builder $query) use ($curriculum): void {
                $query->where('study_program_id', $curriculum->study_program_id)
                    ->orWhere('is_mku', true);
            })
            ->orderBy('code')
            ->orderBy('id')
            ->get();
    }

    /**
     * Format a Course model into the standard select option label: "{code} - {name} ({credits} SKS)".
     */
    public function formatCourseOptionLabel(Course $course): string
    {
        return sprintf(
            '%s - %s (%s SKS)',
            trim((string) $course->code),
            trim((string) $course->name),
            $course->formatted_credits,
        );
    }

    /**
     * Build associative source course select options [course_id => "{code} - {name} ({credits} SKS)"]
     * ordered by course code ascending.
     *
     * @return array<int, string>
     */
    public function getSourceCourseOptions(StudyProgramCurriculum $curriculum, string $sourceYear): array
    {
        $courses = $this->getSourceCourses($curriculum, $sourceYear);
        $options = [];

        foreach ($courses as $course) {
            $options[(int) $course->getKey()] = $this->formatCourseOptionLabel($course);
        }

        return $options;
    }

    /**
     * Build source course select options while also preserving any already-saved source courses
     * for ($curriculum, $sourceYear) so historical mappings never lose their visible option label.
     *
     * @return array<int, string>
     */
    public function getSourceCourseOptionsWithExisting(StudyProgramCurriculum $curriculum, string $sourceYear): array
    {
        $options = $this->getSourceCourseOptions($curriculum, $sourceYear);
        $normalizedSourceYear = trim($sourceYear);

        if (
            $normalizedSourceYear === ''
            || ! Schema::hasTable('curriculum_course_equivalencies')
            || ! Schema::hasTable('academic_courses')
        ) {
            return $options;
        }

        $savedSourceIds = CurriculumCourseEquivalency::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('source_curriculum_year', $normalizedSourceYear)
            ->pluck('source_course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->filter(static fn (int $id): bool => $id > 0 && ! array_key_exists($id, $options))
            ->values()
            ->all();

        if ($savedSourceIds !== []) {
            Course::query()
                ->withoutUnitScope()
                ->whereIn('id', $savedSourceIds)
                ->orderBy('code')
                ->orderBy('id')
                ->get()
                ->each(function (Course $course) use (&$options): void {
                    $options[(int) $course->getKey()] = $this->formatCourseOptionLabel($course);
                });
        }

        return $options;
    }

    /**
     * Load view-ready rows for a curriculum tab (Aktif / Nonaktif) along with existing
     * equivalent source courses from $sourceYear, precomputing rowspan and split first/extra
     * rows so Blade templates remain 100% logic-free (zero @php).
     *
     * @return list<array{
     *     target_course_id: int,
     *     semester: int,
     *     code: string,
     *     name: string,
     *     credits: string,
     *     equivalents: list<array{id: int, code: string, name: string, credits: string}>,
     *     rowspan: int,
     *     first_equivalent: array{id: int, code: string, name: string, credits: string}|null,
     *     extra_equivalents: list<array{id: int, code: string, name: string, credits: string}>
     * }>
     */
    public function getMappedRows(StudyProgramCurriculum $curriculum, string $sourceYear, bool $isActive): array
    {
        if (
            ! Schema::hasTable('study_program_curriculum_courses')
            || ! Schema::hasTable('academic_courses')
        ) {
            return [];
        }

        $curriculumCourses = $curriculum->curriculumCourses()
            ->select('study_program_curriculum_courses.*')
            ->join('academic_courses', 'academic_courses.id', '=', 'study_program_curriculum_courses.course_id')
            ->with('course')
            ->where('study_program_curriculum_courses.is_active', $isActive)
            ->orderBy('study_program_curriculum_courses.semester')
            ->orderBy('academic_courses.code')
            ->orderBy('study_program_curriculum_courses.id')
            ->get();

        $normalizedSourceYear = trim($sourceYear);
        $equivalenciesByTarget = collect();

        if ($normalizedSourceYear !== '' && Schema::hasTable('curriculum_course_equivalencies')) {
            $equivalenciesByTarget = CurriculumCourseEquivalency::query()
                ->with('sourceCourse')
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('source_curriculum_year', $normalizedSourceYear)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('target_course_id');
        }

        $rows = [];

        foreach ($curriculumCourses as $item) {
            $course = $item->course;

            if (! $course instanceof Course) {
                continue;
            }

            $targetCourseId = (int) $course->getKey();
            $mappedEquivalencies = $equivalenciesByTarget->get($targetCourseId, collect());

            $equivalents = [];

            foreach ($mappedEquivalencies as $equivalency) {
                $sourceCourse = $equivalency->sourceCourse;

                if (! $sourceCourse instanceof Course) {
                    continue;
                }

                $equivalents[] = [
                    'id' => (int) $sourceCourse->getKey(),
                    'code' => trim((string) $sourceCourse->code),
                    'name' => trim((string) $sourceCourse->name),
                    'credits' => $sourceCourse->formatted_credits,
                ];
            }

            $rows[] = [
                'target_course_id' => $targetCourseId,
                'semester' => (int) $item->semester,
                'code' => trim((string) $course->code),
                'name' => trim((string) $course->name),
                'credits' => $course->formatted_credits,
                'equivalents' => $equivalents,
                'rowspan' => max(1, count($equivalents)),
                'first_equivalent' => $equivalents[0] ?? null,
                'extra_equivalents' => array_slice($equivalents, 1),
            ];
        }

        return $rows;
    }

    /**
     * Build Livewire-ready edit mapping slots [target_course_id => [0 => string, ...]]
     * across both active and inactive courses of the curriculum for $sourceYear, ensuring
     * every target course always has at least one slot.
     *
     * @return array<int, list<string>>
     */
    public function buildEditMappings(StudyProgramCurriculum $curriculum, string $sourceYear): array
    {
        $mappings = [];

        if (! Schema::hasTable('study_program_curriculum_courses')) {
            return $mappings;
        }

        $targetCourseIds = $curriculum->curriculumCourses()
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $normalizedSourceYear = trim($sourceYear);
        $existingByTarget = collect();

        if ($normalizedSourceYear !== '' && Schema::hasTable('curriculum_course_equivalencies')) {
            $existingByTarget = CurriculumCourseEquivalency::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->where('source_curriculum_year', $normalizedSourceYear)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->groupBy('target_course_id');
        }

        foreach ($targetCourseIds as $targetCourseId) {
            $existingSlots = $existingByTarget
                ->get($targetCourseId, collect())
                ->pluck('source_course_id')
                ->map(static fn (mixed $id): string => (string) (int) $id)
                ->filter(static fn (string $id): bool => $id !== '0' && $id !== '')
                ->values()
                ->all();

            $mappings[$targetCourseId] = $existingSlots !== [] ? $existingSlots : [''];
        }

        return $mappings;
    }

    /**
     * Build logic-free Edit Mode display rows by combining mapped target course metadata
     * with live in-memory edit mapping slots for zero-@php Blade rendering.
     *
     * @param  list<array<string, mixed>>  $mappedRows
     * @param  array<int|string, array<int|string, mixed>>  $editMappings
     * @return list<array<string, mixed>>
     */
    public function buildEditViewRows(array $mappedRows, array $editMappings): array
    {
        $editRows = [];

        foreach ($mappedRows as $row) {
            $targetCourseId = (int) $row['target_course_id'];
            $rawSlots = $editMappings[$targetCourseId] ?? $editMappings[(string) $targetCourseId] ?? [''];

            if (! is_array($rawSlots) || $rawSlots === []) {
                $rawSlots = [''];
            }

            $slots = [];

            foreach (array_values($rawSlots) as $index => $value) {
                $slots[] = [
                    'index' => $index,
                    'is_first' => $index === 0,
                    'value' => $value !== null ? (string) $value : '',
                ];
            }

            $editRows[] = [
                'target_course_id' => $targetCourseId,
                'semester' => (int) $row['semester'],
                'code' => (string) $row['code'],
                'name' => (string) $row['name'],
                'credits' => (string) $row['credits'],
                'rowspan' => max(1, count($slots)),
                'first_slot' => $slots[0],
                'extra_slots' => array_slice($slots, 1),
            ];
        }

        return $editRows;
    }

    /**
     * Check whether any equivalency mappings are already saved for ($curriculum, $sourceYear).
     */
    public function hasExistingMappings(StudyProgramCurriculum $curriculum, string $sourceYear): bool
    {
        $normalizedSourceYear = trim($sourceYear);

        if ($normalizedSourceYear === '' || ! Schema::hasTable('curriculum_course_equivalencies')) {
            return false;
        }

        return CurriculumCourseEquivalency::query()
            ->where('study_program_curriculum_id', $curriculum->getKey())
            ->where('source_curriculum_year', $normalizedSourceYear)
            ->exists();
    }

    /**
     * Count active and inactive curriculum courses for the Aktif / Nonaktif tab badges.
     *
     * @return array{active: int, inactive: int}
     */
    public function getTabCounts(StudyProgramCurriculum $curriculum): array
    {
        if (! Schema::hasTable('study_program_curriculum_courses')) {
            return ['active' => 0, 'inactive' => 0];
        }

        return [
            'active' => $curriculum->activeCourses()->count(),
            'inactive' => $curriculum->inactiveCourses()->count(),
        ];
    }

    /**
     * Normalize a course name for case-, punctuation-, and whitespace-insensitive comparison.
     */
    public function normalizeCourseName(string $name): string
    {
        $lowercased = mb_strtolower(trim($name));
        $cleaned = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $lowercased) ?? $lowercased;

        return trim(preg_replace('/\s+/u', ' ', $cleaned) ?? $cleaned);
    }

    /**
     * Run the 3-tier automatic Rekomendasi matching engine for unmapped target courses
     * in $curriculum against candidate courses from $sourceYear:
     * 1. Exact course code match (trimmed, case-insensitive).
     * 2. Exact normalized course name match (tie-break by matching credits).
     * 3. High similarity course name match (similar_text >= 80%, tie-break by matching credits).
     *
     * Preserves all manually selected mappings and fills only unmapped rows.
     *
     * @param  array<int|string, array<int|string, mixed>>  $currentMappingsByTargetCourseId
     * @return array{mappings: array<int, list<int|null>>, matched_count: int}
     */
    public function recommendEquivalencies(
        StudyProgramCurriculum $curriculum,
        string $sourceYear,
        array $currentMappingsByTargetCourseId,
    ): array {
        $updatedMappings = [];

        foreach ($currentMappingsByTargetCourseId as $targetKey => $slots) {
            $targetId = (int) $targetKey;

            if ($targetId <= 0) {
                continue;
            }

            $normalizedSlots = [];

            if (is_array($slots)) {
                foreach (array_values($slots) as $slotValue) {
                    $parsed = (int) $slotValue;
                    $normalizedSlots[] = $parsed > 0 ? $parsed : null;
                }
            }

            $updatedMappings[$targetId] = $normalizedSlots !== [] ? $normalizedSlots : [null];
        }

        $sourceCourses = $this->getSourceCourses($curriculum, $sourceYear);

        if ($sourceCourses->isEmpty() || ! Schema::hasTable('study_program_curriculum_courses')) {
            return [
                'mappings' => $updatedMappings,
                'matched_count' => 0,
            ];
        }

        $candidates = [];

        foreach ($sourceCourses as $sourceCourse) {
            $candidates[] = [
                'id' => (int) $sourceCourse->getKey(),
                'code_key' => mb_strtolower(trim((string) $sourceCourse->code)),
                'name_key' => $this->normalizeCourseName((string) $sourceCourse->name),
                'credits' => (float) ($sourceCourse->credits > 0 ? $sourceCourse->credits : $sourceCourse->total_credits),
            ];
        }

        $targetItems = $curriculum->curriculumCourses()
            ->with('course')
            ->orderBy('semester')
            ->orderBy('id')
            ->get();

        $matchedCount = 0;

        foreach ($targetItems as $targetItem) {
            $targetCourse = $targetItem->course;

            if (! $targetCourse instanceof Course) {
                continue;
            }

            $targetCourseId = (int) $targetCourse->getKey();
            $existingSlots = $updatedMappings[$targetCourseId] ?? [null];

            $hasSelection = false;

            foreach ($existingSlots as $slotValue) {
                if ($slotValue !== null && (int) $slotValue > 0) {
                    $hasSelection = true;
                    break;
                }
            }

            if ($hasSelection) {
                $updatedMappings[$targetCourseId] = $existingSlots;
                continue;
            }

            $recommendedSourceId = $this->findBestMatchingCandidateId($targetCourse, $candidates);

            if ($recommendedSourceId !== null) {
                $updatedMappings[$targetCourseId] = [$recommendedSourceId];
                $matchedCount++;
            } else {
                $updatedMappings[$targetCourseId] = $existingSlots !== [] ? $existingSlots : [null];
            }
        }

        return [
            'mappings' => $updatedMappings,
            'matched_count' => $matchedCount,
        ];
    }

    /**
     * Resolve the top matching source course ID for a target course using the 3-tier
     * priority rules (exact code -> exact normalized name -> similar_text >= 80%).
     *
     * @param  list<array{id: int, code_key: string, name_key: string, credits: float}>  $candidates
     */
    public function findBestMatchingCandidateId(Course $targetCourse, array $candidates): ?int
    {
        $targetCodeKey = mb_strtolower(trim((string) $targetCourse->code));
        $targetNameKey = $this->normalizeCourseName((string) $targetCourse->name);
        $targetCredits = (float) ($targetCourse->credits > 0 ? $targetCourse->credits : $targetCourse->total_credits);

        // Priority 1: Exact code match (trimmed, case-insensitive)
        if ($targetCodeKey !== '') {
            foreach ($candidates as $candidate) {
                if ($candidate['code_key'] !== '' && $candidate['code_key'] === $targetCodeKey) {
                    return $candidate['id'];
                }
            }
        }

        // Priority 2: Exact normalized name match (tie-break by matching credits)
        if ($targetNameKey !== '') {
            $exactNameMatches = [];

            foreach ($candidates as $candidate) {
                if ($candidate['name_key'] !== '' && $candidate['name_key'] === $targetNameKey) {
                    $exactNameMatches[] = $candidate;
                }
            }

            if ($exactNameMatches !== []) {
                usort($exactNameMatches, static function (array $a, array $b) use ($targetCredits): int {
                    $aDiff = abs($a['credits'] - $targetCredits);
                    $bDiff = abs($b['credits'] - $targetCredits);

                    return $aDiff <=> $bDiff;
                });

                return $exactNameMatches[0]['id'];
            }
        }

        // Priority 3: High similarity name match (similar_text >= 80%, tie-break by matching credits)
        if ($targetNameKey !== '') {
            $bestId = null;
            $bestScore = 0.0;
            $bestCreditDiff = PHP_FLOAT_MAX;

            foreach ($candidates as $candidate) {
                if ($candidate['name_key'] === '') {
                    continue;
                }

                $percent = 0.0;
                similar_text($targetNameKey, $candidate['name_key'], $percent);

                if ($percent < 80.0) {
                    continue;
                }

                $creditDiff = abs($candidate['credits'] - $targetCredits);
                $isHigherScore = $percent > ($bestScore + 0.0001);
                $isTiedScoreBetterCredits = abs($percent - $bestScore) <= 0.0001 && $creditDiff < $bestCreditDiff;

                if ($bestId === null || $isHigherScore || $isTiedScoreBetterCredits) {
                    $bestId = $candidate['id'];
                    $bestScore = $percent;
                    $bestCreditDiff = $creditDiff;
                }
            }

            if ($bestId !== null) {
                return $bestId;
            }
        }

        return null;
    }

    /**
     * Atomically persist deduplicated 1-to-many / many-to-many course equivalency mappings
     * for ($curriculum, $sourceYear) preserving sort_order (1, 2, ...).
     *
     * @param  array<int|string, array<int|string, mixed>>  $mappingsByTargetCourseId
     */
    public function saveEquivalencies(
        StudyProgramCurriculum $curriculum,
        string $sourceYear,
        array $mappingsByTargetCourseId,
    ): int {
        $normalizedSourceYear = trim($sourceYear);
        $currentYear = trim((string) $curriculum->curriculum_year);

        if ($normalizedSourceYear === '' || $normalizedSourceYear === $currentYear) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.study_program_curricula.equivalencies.validation.invalid_source_year'),
            );
        }

        $targetCourseIds = $curriculum->curriculumCourses()
            ->pluck('course_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $submittedSourceIds = [];

        foreach ($targetCourseIds as $targetCourseId) {
            $rawSlots = $mappingsByTargetCourseId[$targetCourseId]
                ?? $mappingsByTargetCourseId[(string) $targetCourseId]
                ?? [];

            if (! is_array($rawSlots)) {
                continue;
            }

            foreach ($rawSlots as $slotValue) {
                $sourceCourseId = (int) $slotValue;

                if ($sourceCourseId > 0) {
                    $submittedSourceIds[] = $sourceCourseId;
                }
            }
        }

        $validSourceCourseLookup = [];

        if ($submittedSourceIds !== []) {
            $validIds = Course::query()
                ->withoutUnitScope()
                ->whereIn('id', array_values(array_unique($submittedSourceIds)))
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $validSourceCourseLookup = array_fill_keys($validIds, true);
        }

        return DB::transaction(function () use (
            $curriculum,
            $normalizedSourceYear,
            $targetCourseIds,
            $mappingsByTargetCourseId,
            $validSourceCourseLookup,
        ): int {
            if ($targetCourseIds !== []) {
                CurriculumCourseEquivalency::query()
                    ->where('study_program_curriculum_id', $curriculum->getKey())
                    ->where('source_curriculum_year', $normalizedSourceYear)
                    ->whereIn('target_course_id', $targetCourseIds)
                    ->delete();
            }

            $savedCount = 0;

            foreach ($targetCourseIds as $targetCourseId) {
                $rawSlots = $mappingsByTargetCourseId[$targetCourseId]
                    ?? $mappingsByTargetCourseId[(string) $targetCourseId]
                    ?? [];

                if (! is_array($rawSlots)) {
                    continue;
                }

                $uniqueSourceIds = [];

                foreach ($rawSlots as $slotValue) {
                    $sourceCourseId = (int) $slotValue;

                    if (
                        $sourceCourseId > 0
                        && isset($validSourceCourseLookup[$sourceCourseId])
                        && ! in_array($sourceCourseId, $uniqueSourceIds, true)
                    ) {
                        $uniqueSourceIds[] = $sourceCourseId;
                    }
                }

                $sortOrder = 1;

                foreach ($uniqueSourceIds as $sourceCourseId) {
                    CurriculumCourseEquivalency::query()->create([
                        'study_program_curriculum_id' => $curriculum->getKey(),
                        'source_curriculum_year' => $normalizedSourceYear,
                        'target_course_id' => $targetCourseId,
                        'source_course_id' => $sourceCourseId,
                        'sort_order' => $sortOrder,
                    ]);

                    $sortOrder++;
                    $savedCount++;
                }
            }

            return $savedCount;
        });
    }
}
