<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CurriculumMandatoryElectiveGroup;
use App\Models\Reference\RefRequiredElectiveGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum >
 * Set Grup MK Wajib Pilihan (SEVIMA set_grupmk) operations: filter option builders,
 * curriculum-scoped course selectors, and transactional mapping CRUD with uniqueness validation.
 */
class MandatoryElectiveCourseGroupService
{
    public function __construct(
        private readonly CurriculumYearService $curriculumYearService,
    ) {}

    /**
     * Build descending curriculum year select options from ref_curriculum_years.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        return $this->curriculumYearService->getCurriculumYearOptions();
    }

    /**
     * Resolve the default active curriculum year for the filter and Create modal.
     */
    public function resolveDefaultCurriculumYear(): ?string
    {
        return $this->curriculumYearService->resolveDefaultCurriculumYear();
    }

    /**
     * Build Grup Mata Kuliah (ref_required_elective_groups) select options ordered by name.
     *
     * @return array<int, string>
     */
    public function getCourseGroupOptions(): array
    {
        if (! Schema::hasTable('ref_required_elective_groups')) {
            return [];
        }

        return RefRequiredElectiveGroup::query()
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build searchable catalog course select options filtered by curriculum_year,
     * formatted as "{code} - {name} ({credits} SKS)".
     *
     * @return array<int, string>
     */
    public function getCourseOptionsForCurriculumYear(?string $curriculumYear): array
    {
        $year = trim((string) ($curriculumYear ?? ''));

        if ($year === '' || ! Schema::hasTable('academic_courses')) {
            return [];
        }

        $sksUnit = __('academic.curriculum_management.mandatory_elective_groups.credits_unit');

        return Course::query()
            ->where('curriculum_year', $year)
            ->orderBy('code')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'credits', 'total_credits'])
            ->mapWithKeys(static fn (Course $course): array => [
                (int) $course->getKey() => sprintf(
                    '%s - %s (%s %s)',
                    trim((string) $course->code),
                    trim((string) $course->name),
                    $course->formatted_credits,
                    $sksUnit,
                ),
            ])
            ->all();
    }

    /**
     * Check whether a (curriculum_year, course_group_id, course_id) mapping already exists.
     */
    public function isDuplicateMapping(
        string $curriculumYear,
        int $courseGroupId,
        int $courseId,
        ?int $ignoreId = null,
    ): bool {
        return CurriculumMandatoryElectiveGroup::query()
            ->where('curriculum_year', trim($curriculumYear))
            ->where('course_group_id', $courseGroupId)
            ->where('course_id', $courseId)
            ->when(
                $ignoreId !== null,
                static fn ($query) => $query->whereKeyNot($ignoreId),
            )
            ->exists();
    }

    /**
     * Create a new curriculum mandatory elective course group mapping transactionally.
     *
     * @param  array{curriculum_year: string, course_group_id: int|string, course_id: int|string}  $data
     */
    public function createMapping(array $data): CurriculumMandatoryElectiveGroup
    {
        $year = trim((string) ($data['curriculum_year'] ?? ''));
        $groupId = (int) ($data['course_group_id'] ?? 0);
        $courseId = (int) ($data['course_id'] ?? 0);

        return DB::transaction(function () use ($year, $groupId, $courseId): CurriculumMandatoryElectiveGroup {
            if ($this->isDuplicateMapping($year, $groupId, $courseId)) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.mandatory_elective_groups.validation.duplicate_mapping'),
                );
            }

            return CurriculumMandatoryElectiveGroup::query()->create([
                'curriculum_year' => $year,
                'course_group_id' => $groupId,
                'course_id' => $courseId,
            ]);
        });
    }

    /**
     * Update an existing curriculum mandatory elective course group mapping transactionally.
     *
     * @param  array{curriculum_year: string, course_group_id: int|string, course_id: int|string}  $data
     */
    public function updateMapping(
        CurriculumMandatoryElectiveGroup $mapping,
        array $data,
    ): CurriculumMandatoryElectiveGroup {
        $year = trim((string) ($data['curriculum_year'] ?? ''));
        $groupId = (int) ($data['course_group_id'] ?? 0);
        $courseId = (int) ($data['course_id'] ?? 0);

        return DB::transaction(function () use ($mapping, $year, $groupId, $courseId): CurriculumMandatoryElectiveGroup {
            if ($this->isDuplicateMapping($year, $groupId, $courseId, (int) $mapping->getKey())) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.mandatory_elective_groups.validation.duplicate_mapping'),
                );
            }

            $mapping->update([
                'curriculum_year' => $year,
                'course_group_id' => $groupId,
                'course_id' => $courseId,
            ]);

            return $mapping->refresh();
        });
    }

    /**
     * Delete a curriculum mandatory elective course group mapping transactionally.
     */
    public function deleteMapping(CurriculumMandatoryElectiveGroup $mapping): void
    {
        DB::transaction(static function () use ($mapping): void {
            $mapping->delete();
        });
    }
}
