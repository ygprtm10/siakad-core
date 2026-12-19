<?php

namespace App\Services\Academic;

use App\Models\Academic\Course;
use App\Models\Academic\CurriculumLevelCreditLimit;
use App\Models\Academic\CurriculumLevelEvaluationRule;
use App\Models\Academic\CurriculumLevelGradeScale;
use App\Models\Academic\CurriculumLevelGraduationPredicate;
use App\Models\Academic\CurriculumMandatoryElectiveGroup;
use App\Models\Academic\EvaluationTemplate;
use App\Models\Academic\StudyProgramCpl;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\UniversityCpl;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefCurriculumYear;
use App\Settings\CampusSettings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating SIM Akademik Perkuliahan > Manajemen Kurikulum > Tahun Kurikulum
 * (ms-thnkurikulum) and CPL Umum ({record}/cpl-umum) operations: curriculum year lookups,
 * safe deletion guards, summary strip ViewModels, and University/Faculty-level General CPL CRUD.
 */
class CurriculumYearService
{
    public const CPL_LEVEL_UNIVERSITY = 'university';

    public function __construct(
        private readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Build descending curriculum year select options from ref_curriculum_years.
     *
     * @return array<string, string>
     */
    public function getCurriculumYearOptions(): array
    {
        if (! Schema::hasTable('ref_curriculum_years')) {
            return [];
        }

        return RefCurriculumYear::query()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(static fn (mixed $year): string => trim((string) $year))
            ->filter(static fn (string $year): bool => $year !== '')
            ->mapWithKeys(static fn (string $year): array => [$year => $year])
            ->all();
    }

    /**
     * Resolve the default active curriculum year ('2026' if present, otherwise the latest year).
     */
    public function resolveDefaultCurriculumYear(): ?string
    {
        $options = $this->getCurriculumYearOptions();

        if ($options === []) {
            return '2026';
        }

        if (array_key_exists('2026', $options)) {
            return '2026';
        }

        $firstKey = array_key_first($options);

        return is_string($firstKey) ? $firstKey : null;
    }

    /**
     * Build descending Academic Period select options for Mulai Berlaku.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        if (! Schema::hasTable('ref_academic_periods')) {
            return [];
        }

        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve the configured University display name from UniversityProfile or CampusSettings.
     */
    public function resolveUniversityName(): string
    {
        $university = $this->universityProfileSyncService->resolveOrCreateProfile();
        $campusSettings = app(CampusSettings::class);

        return trim((string) (
            $university->name
            ?: $campusSettings->institution_name
            ?: __('academic.curriculum_management.outcome_management.cpl.map_modal.default_university')
        ));
    }

    /**
     * Build Tingkat CPL select options: University root level plus all active faculties.
     *
     * @return array<string, string>
     */
    public function getCplLevelOptions(): array
    {
        $options = [
            self::CPL_LEVEL_UNIVERSITY => $this->resolveUniversityName(),
        ];

        if (Schema::hasTable('ref_faculties')) {
            $faculties = Faculty::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id');

            foreach ($faculties as $id => $name) {
                $options[(string) $id] = (string) $name;
            }
        }

        return $options;
    }

    /**
     * Convert a nullable faculty_id into the Tingkat CPL select value.
     */
    public function resolveLevelKey(?int $facultyId): string
    {
        return $facultyId === null ? self::CPL_LEVEL_UNIVERSITY : (string) $facultyId;
    }

    /**
     * Parse the Tingkat CPL select value back into a nullable faculty_id.
     */
    public function parseLevelKeyToFacultyId(string|int|null $levelKey): ?int
    {
        $normalized = trim((string) ($levelKey ?? ''));

        if ($normalized === '' || $normalized === self::CPL_LEVEL_UNIVERSITY) {
            return null;
        }

        if (! ctype_digit($normalized)) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.curriculum_years.general_cpls.validation.invalid_level'),
            );
        }

        $facultyId = (int) $normalized;

        if (! Faculty::query()->whereKey($facultyId)->exists()) {
            throw new InvalidArgumentException(
                __('academic.curriculum_management.curriculum_years.general_cpls.validation.invalid_level'),
            );
        }

        return $facultyId;
    }

    /**
     * Check whether a curriculum year is already referenced by courses, study program curricula,
     * evaluation templates, study program CPLs, or mandatory elective course group mappings.
     */
    public function isYearReferenced(RefCurriculumYear $record): bool
    {
        $year = trim((string) $record->year);

        if ($year === '') {
            return false;
        }

        if (
            Schema::hasTable('academic_courses')
            && Schema::hasColumn('academic_courses', 'curriculum_year')
            && Course::query()->withoutUnitScope()->where('curriculum_year', $year)->exists()
        ) {
            return true;
        }

        if (
            Schema::hasTable('study_program_curricula')
            && StudyProgramCurriculum::query()->withoutUnitScope()->where('curriculum_year', $year)->exists()
        ) {
            return true;
        }

        if (
            Schema::hasTable('evaluation_templates')
            && EvaluationTemplate::query()->withoutUnitScope()->where('curriculum_year', $year)->exists()
        ) {
            return true;
        }

        if (
            Schema::hasTable('curriculum_mandatory_elective_groups')
            && CurriculumMandatoryElectiveGroup::query()->where('curriculum_year', $year)->exists()
        ) {
            return true;
        }

        if (
            Schema::hasTable('study_program_cpls')
            && StudyProgramCpl::query()->where('curriculum_year', $year)->exists()
        ) {
            return true;
        }

        return false;
    }

    /**
     * Safely delete a RefCurriculumYear record after checking downstream curriculum references.
     *
     * @return array{deleted: bool, message: string}
     */
    public function deleteCurriculumYearSafely(RefCurriculumYear $record): array
    {
        if ($this->isYearReferenced($record)) {
            return [
                'deleted' => false,
                'message' => __('academic.curriculum_management.curriculum_years.notifications.delete_blocked_referenced', [
                    'year' => $record->year,
                ]),
            ];
        }

        try {
            DB::transaction(static function () use ($record): void {
                UniversityCpl::query()
                    ->where('curriculum_year', $record->year)
                    ->delete();

                if (Schema::hasTable('curriculum_level_grade_scales')) {
                    CurriculumLevelGradeScale::query()
                        ->where('curriculum_year', $record->year)
                        ->delete();
                }

                if (Schema::hasTable('curriculum_level_credit_limits')) {
                    CurriculumLevelCreditLimit::query()
                        ->where('curriculum_year', $record->year)
                        ->delete();
                }

                if (Schema::hasTable('curriculum_level_graduation_predicates')) {
                    CurriculumLevelGraduationPredicate::query()
                        ->where('curriculum_year', $record->year)
                        ->delete();
                }

                if (Schema::hasTable('curriculum_level_evaluation_rules')) {
                    CurriculumLevelEvaluationRule::query()
                        ->where('curriculum_year', $record->year)
                        ->delete();
                }

                $record->delete();
            });
        } catch (QueryException) {
            return [
                'deleted' => false,
                'message' => __('academic.curriculum_management.curriculum_years.notifications.delete_blocked_referenced', [
                    'year' => $record->year,
                ]),
            ];
        }

        return [
            'deleted' => true,
            'message' => __('academic.curriculum_management.curriculum_years.notifications.deleted'),
        ];
    }

    /**
     * Build logic-free ViewModel payload for the compact Tahun Kurikulum Summary Strip
     * displayed at the top of ManageCurriculumGeneralCpls.
     *
     * @return array{
     *     labels: array{year: string, description: string, effective_period: string, start_date: string, end_date: string},
     *     summary: array{year: string, description: string, effective_period: string, start_date: string, end_date: string}
     * }
     */
    public function buildSummaryStripData(RefCurriculumYear $record): array
    {
        $record->loadMissing('effectiveAcademicPeriod');

        return [
            'labels' => [
                'year' => __('academic.curriculum_management.curriculum_years.summary.curriculum'),
                'description' => __('academic.curriculum_management.curriculum_years.summary.description'),
                'effective_period' => __('academic.curriculum_management.curriculum_years.summary.effective_period'),
                'start_date' => __('academic.curriculum_management.curriculum_years.summary.start_date'),
                'end_date' => __('academic.curriculum_management.curriculum_years.summary.end_date'),
            ],
            'summary' => [
                'year' => (string) $record->year,
                'description' => filled($record->description) ? (string) $record->description : '-',
                'effective_period' => filled($record->effectiveAcademicPeriod?->name)
                    ? (string) $record->effectiveAcademicPeriod->name
                    : '-',
                'start_date' => $record->full_start_date ?: '-',
                'end_date' => $record->full_end_date ?: '-',
            ],
        ];
    }

    /**
     * Create a new General CPL (CPL Umum — University or Faculty level) under the given curriculum year.
     *
     * @param  array{
     *     code: string,
     *     level_key?: string|int|null,
     *     category?: string|null,
     *     target_score: numeric-string|float|int,
     *     description_id: string,
     *     description_en?: string|null
     * }  $data
     */
    public function createGeneralCpl(RefCurriculumYear $curriculumYear, array $data): UniversityCpl
    {
        $year = trim((string) $curriculumYear->year);
        $code = trim((string) ($data['code'] ?? ''));
        $facultyId = $this->parseLevelKeyToFacultyId($data['level_key'] ?? self::CPL_LEVEL_UNIVERSITY);

        return DB::transaction(static function () use ($year, $code, $facultyId, $data): UniversityCpl {
            $duplicate = UniversityCpl::query()
                ->where('curriculum_year', $year)
                ->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($code)])
                ->exists();

            if ($duplicate) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.general_cpls.validation.duplicate_code', [
                        'code' => $code,
                        'year' => $year,
                    ]),
                );
            }

            return UniversityCpl::query()->create([
                'curriculum_year' => $year,
                'faculty_id' => $facultyId,
                'code' => $code,
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'target_score' => round((float) $data['target_score'], 2),
                'category' => filled($data['category'] ?? null)
                    ? trim((string) $data['category'])
                    : null,
                'is_active' => true,
            ]);
        });
    }

    /**
     * Update an existing General CPL (CPL Umum) record transactionally.
     *
     * @param  array{
     *     code: string,
     *     level_key?: string|int|null,
     *     category?: string|null,
     *     target_score: numeric-string|float|int,
     *     description_id: string,
     *     description_en?: string|null
     * }  $data
     */
    public function updateGeneralCpl(UniversityCpl $cpl, array $data): UniversityCpl
    {
        $year = trim((string) $cpl->curriculum_year);
        $code = trim((string) ($data['code'] ?? ''));
        $facultyId = $this->parseLevelKeyToFacultyId($data['level_key'] ?? self::CPL_LEVEL_UNIVERSITY);

        return DB::transaction(static function () use ($cpl, $year, $code, $facultyId, $data): UniversityCpl {
            $duplicate = UniversityCpl::query()
                ->where('curriculum_year', $year)
                ->whereRaw('LOWER(TRIM(code)) = ?', [mb_strtolower($code)])
                ->whereKeyNot($cpl->getKey())
                ->exists();

            if ($duplicate) {
                throw new InvalidArgumentException(
                    __('academic.curriculum_management.curriculum_years.general_cpls.validation.duplicate_code', [
                        'code' => $code,
                        'year' => $year,
                    ]),
                );
            }

            $cpl->update([
                'faculty_id' => $facultyId,
                'code' => $code,
                'description_id' => trim((string) $data['description_id']),
                'description_en' => filled($data['description_en'] ?? null)
                    ? trim((string) $data['description_en'])
                    : null,
                'target_score' => round((float) $data['target_score'], 2),
                'category' => filled($data['category'] ?? null)
                    ? trim((string) $data['category'])
                    : null,
            ]);

            return $cpl->refresh();
        });
    }

    /**
     * Delete a General CPL (CPL Umum) record transactionally.
     */
    public function deleteGeneralCpl(UniversityCpl $cpl): void
    {
        DB::transaction(static function () use ($cpl): void {
            $cpl->delete();
        });
    }
}
