<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Course;
use App\Models\Reference\RefCourseGroup;
use App\Models\Reference\RefCourseType;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum > Mata Kuliah
 * operations: dynamic curriculum year options, hierarchical Prodi Pengampu filtering,
 * transactional cross-year course copying, and bulk course type updates.
 */
class CourseCatalogService
{
    public function __construct(
        private readonly StudyProgramSettingService $studyProgramSettingService,
    ) {}

    /**
     * Build dynamic descending curriculum year options combining existing course years
     * and baseline curriculum years (including 2026 and 2017).
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        $years = array_keys($this->studyProgramSettingService->buildCurriculumYearOptions());
        $years = array_map(static fn (int|string $year): string => (string) $year, $years);

        if (Schema::hasTable('academic_courses') && Schema::hasColumn('academic_courses', 'curriculum_year')) {
            $courseYears = Course::query()
                ->withoutUnitScope()
                ->whereNotNull('curriculum_year')
                ->where('curriculum_year', '!=', '')
                ->distinct()
                ->pluck('curriculum_year')
                ->map(static fn (mixed $year): string => trim((string) $year))
                ->filter(static fn (string $year): bool => $year !== '')
                ->all();

            $years = array_merge($years, $courseYears);
        }

        $uniqueYears = array_values(array_unique($years));
        usort($uniqueYears, static fn (string $a, string $b): int => strnatcmp($b, $a));

        $options = [];

        foreach ($uniqueYears as $year) {
            $options[$year] = $year;
        }

        return $options;
    }

    /**
     * Build dynamic Jenis Mata Kuliah options ordered alphabetically by name.
     *
     * @return array<int, string>
     */
    public function getCourseTypeOptions(): array
    {
        if (! Schema::hasTable('ref_course_types')) {
            return [];
        }

        return RefCourseType::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build dynamic Kelompok Mata Kuliah options ordered alphabetically by name.
     *
     * @return array<int, string>
     */
    public function getCourseGroupOptions(): array
    {
        if (! Schema::hasTable('ref_course_groups')) {
            return [];
        }

        return RefCourseGroup::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build hierarchical Prodi Pengampu select options (University -> Faculty -> Study Program).
     *
     * @return array<string, string>
     */
    public function getProdiFilterOptions(): array
    {
        return $this->studyProgramSettingService->buildUnitFilterOptions();
    }

    /**
     * Resolve the default Prodi Pengampu filter key (root University node).
     */
    public function resolveDefaultProdiFilterKey(): ?string
    {
        $options = $this->getProdiFilterOptions();
        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : null;
    }

    /**
     * Resolve matching study program IDs for a composite Prodi Pengampu filter key.
     * Returns null when the filter represents the root University (all accessible study programs).
     *
     * @return list<int>|null
     */
    public function resolveStudyProgramIdsForUnitFilter(?string $unitFilterKey): ?array
    {
        [$unitType, $unitId] = $this->studyProgramSettingService->parseUnitKey($unitFilterKey);

        if ($unitType === null || $unitId === null || $unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return null;
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return [$unitId];
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $unitId)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return null;
    }

    /**
     * Scope a Course query to the selected hierarchical University / Faculty / Study Program node.
     *
     * @param  Builder<Course>  $query
     * @return Builder<Course>
     */
    public function applyProdiFilter(Builder $query, ?string $unitFilterKey): Builder
    {
        $studyProgramIds = $this->resolveStudyProgramIdsForUnitFilter($unitFilterKey);

        if ($studyProgramIds === null) {
            return $query;
        }

        if ($studyProgramIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('study_program_id', $studyProgramIds);
    }

    /**
     * Copy courses from one curriculum year to another inside a transaction, respecting
     * the active Prodi Pengampu filter scope and skipping existing duplicates cleanly.
     *
     * @return array{copied: int, skipped: int, total: int}
     */
    public function copyCoursesToCurriculumYear(
        string $sourceYear,
        string $targetYear,
        ?string $activeUnitFilterKey = null,
    ): array {
        $sourceYear = trim($sourceYear);
        $targetYear = trim($targetYear);

        if ($sourceYear === '' || $targetYear === '' || $sourceYear === $targetYear) {
            throw new InvalidArgumentException(__('academic.curriculum_management.courses.validation.different_years'));
        }

        return DB::transaction(function () use ($sourceYear, $targetYear, $activeUnitFilterKey): array {
            $sourceQuery = Course::query()
                ->where('curriculum_year', $sourceYear);

            $this->applyProdiFilter($sourceQuery, $activeUnitFilterKey);

            $sourceCourses = $sourceQuery
                ->orderBy('study_program_id')
                ->orderBy('code')
                ->get();

            if ($sourceCourses->isEmpty()) {
                return [
                    'copied' => 0,
                    'skipped' => 0,
                    'total' => 0,
                ];
            }

            $targetExistingKeys = Course::query()
                ->withoutUnitScope()
                ->where('curriculum_year', $targetYear)
                ->get(['study_program_id', 'code'])
                ->mapWithKeys(static fn (Course $course): array => [
                    self::buildDuplicateKey((int) $course->study_program_id, (string) $course->code) => true,
                ])
                ->all();

            $copied = 0;
            $skipped = 0;

            foreach ($sourceCourses as $sourceCourse) {
                $duplicateKey = self::buildDuplicateKey(
                    (int) $sourceCourse->study_program_id,
                    (string) $sourceCourse->code,
                );

                if (isset($targetExistingKeys[$duplicateKey])) {
                    $skipped++;

                    continue;
                }

                Course::query()->create([
                    'study_program_id' => $sourceCourse->study_program_id,
                    'curriculum_year' => $targetYear,
                    'code' => trim((string) $sourceCourse->code),
                    'name' => $sourceCourse->name,
                    'theory_credits' => $sourceCourse->theory_credits,
                    'practice_credits' => $sourceCourse->practice_credits,
                    'total_credits' => $sourceCourse->total_credits,
                    'credits' => $sourceCourse->credits,
                    'course_type' => $sourceCourse->course_type,
                    'course_type_id' => $sourceCourse->course_type_id,
                    'course_group_id' => $sourceCourse->course_group_id,
                    'coordinator_id' => $sourceCourse->coordinator_id,
                    'is_active' => $sourceCourse->is_active,
                    'has_cpl' => false,
                    'has_cpmk' => false,
                    'feeder_id' => null,
                    'feeder_synced_at' => null,
                ]);

                $targetExistingKeys[$duplicateKey] = true;
                $copied++;
            }

            return [
                'copied' => $copied,
                'skipped' => $skipped,
                'total' => $sourceCourses->count(),
            ];
        });
    }

    /**
     * Transactionally update the Jenis Mata Kuliah (course_type_id) for selected courses.
     *
     * @param  Collection<int, Course>  $courses
     */
    public function bulkUpdateCourseType(Collection $courses, int $courseTypeId): int
    {
        if ($courses->isEmpty()) {
            return 0;
        }

        $courseType = RefCourseType::query()->findOrFail($courseTypeId);

        return DB::transaction(static function () use ($courses, $courseType): int {
            $updated = 0;

            foreach ($courses as $course) {
                if (! $course instanceof Course) {
                    continue;
                }

                $course->update([
                    'course_type_id' => $courseType->getKey(),
                ]);

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Build a normalized duplicate detection key for (study_program_id, code).
     */
    private static function buildDuplicateKey(int $studyProgramId, string $code): string
    {
        return sprintf('%d:%s', $studyProgramId, mb_strtolower(trim($code)));
    }
}
