<?php

namespace App\Services\Academic;

use App\Filament\Academic\Pages\StudyProgramSettings\ViewStudyProgramSetting;
use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\Curriculum;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Business service encapsulating hierarchical per-period Setting Prodi operations:
 * default inheritance, descendant resolution, transactional cascading updates,
 * allowlisted matrix flag toggles, and pre-computed tree view-models.
 */
class StudyProgramSettingService
{
    public function __construct(
        private readonly UniversityProfileSyncService $universityProfileSyncService,
    ) {}

    /**
     * Idempotently ensure every existing University, Faculty, and Study Program node has an
     * academic_unit_settings row for the given period in deterministic tree sort_order without
     * overwriting existing configuration values.
     */
    public function ensurePeriodRowsExist(int $periodId): void
    {
        $period = AcademicPeriod::query()->find($periodId);

        if (! $period instanceof AcademicPeriod) {
            return;
        }

        $university = $this->resolveUniversityProfile();
        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        DB::transaction(function () use ($period, $periodId, $university, $faculties): void {
            $existingByKey = AcademicUnitSetting::query()
                ->where('ref_academic_period_id', $periodId)
                ->get()
                ->keyBy(static fn (AcademicUnitSetting $row): string => self::buildUnitKey($row->unit_type, (int) $row->unit_id));

            $periodDefaults = $this->buildPeriodBaselineDefaults($period);
            $sortOrder = 1;

            // 1. University root row
            $universityId = (int) $university->getKey();
            $universityKey = self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_UNIVERSITY, $universityId);
            $universityRow = $existingByKey->get($universityKey);

            if ($universityRow instanceof AcademicUnitSetting) {
                if ((int) $universityRow->sort_order !== $sortOrder) {
                    $universityRow->update(['sort_order' => $sortOrder]);
                }
            } else {
                $universityRow = AcademicUnitSetting::query()->firstOrCreate(
                    [
                        'ref_academic_period_id' => $periodId,
                        'unit_type' => AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
                        'unit_id' => $universityId,
                    ],
                    array_merge($periodDefaults, [
                        'sort_order' => $sortOrder,
                        'new_student_curriculum_year' => null,
                    ]),
                );
            }

            $universityDefaults = $universityRow->toCascadeAttributes();
            $sortOrder++;

            // 2. Faculties followed immediately by their child study programs
            foreach ($faculties as $faculty) {
                $facultyId = (int) $faculty->getKey();
                $facultyKey = self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, $facultyId);
                $facultyRow = $existingByKey->get($facultyKey);

                if ($facultyRow instanceof AcademicUnitSetting) {
                    if ((int) $facultyRow->sort_order !== $sortOrder) {
                        $facultyRow->update(['sort_order' => $sortOrder]);
                    }
                } else {
                    $facultyRow = AcademicUnitSetting::query()->firstOrCreate(
                        [
                            'ref_academic_period_id' => $periodId,
                            'unit_type' => AcademicUnitSetting::UNIT_TYPE_FACULTY,
                            'unit_id' => $facultyId,
                        ],
                        array_merge($universityDefaults, [
                            'sort_order' => $sortOrder,
                            'new_student_curriculum_year' => null,
                        ]),
                    );
                }

                $facultyDefaults = $facultyRow->toCascadeAttributes();
                $sortOrder++;

                foreach ($faculty->studyPrograms as $program) {
                    if (! $program instanceof StudyProgram) {
                        continue;
                    }

                    $programId = (int) $program->getKey();
                    $programKey = self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $programId);
                    $programRow = $existingByKey->get($programKey);

                    if ($programRow instanceof AcademicUnitSetting) {
                        if ((int) $programRow->sort_order !== $sortOrder) {
                            $programRow->update(['sort_order' => $sortOrder]);
                        }
                    } else {
                        AcademicUnitSetting::query()->firstOrCreate(
                            [
                                'ref_academic_period_id' => $periodId,
                                'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                                'unit_id' => $programId,
                            ],
                            array_merge($facultyDefaults, [
                                'sort_order' => $sortOrder,
                                'new_student_curriculum_year' => null,
                            ]),
                        );
                    }

                    $sortOrder++;
                }
            }
        });
    }

    /**
     * Build a per-request metadata map keyed by "{unit_type}:{unit_id}" for zero-N+1 table rendering.
     *
     * @return array<string, array{label: string, type_label: ?string}>
     */
    public function buildUnitMetadataMap(): array
    {
        $map = [];

        $university = $this->resolveUniversityProfile();
        $map[self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_UNIVERSITY, (int) $university->getKey())] = [
            'label' => (string) $university->name,
            'type_label' => __('academic.study_program_settings.unit_types.university'),
        ];

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $map[self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, (int) $faculty->getKey())] = [
                'label' => (string) $faculty->name,
                'type_label' => __('academic.study_program_settings.unit_types.faculty'),
            ];

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $map[self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $program->getKey())] = [
                    'label' => $program->formatted_name,
                    'type_label' => null,
                ];
            }
        }

        return $map;
    }

    /**
     * Scope an AcademicUnitSetting query to the selected hierarchy node and all of its descendants.
     *
     * @param  Builder<AcademicUnitSetting>  $query
     * @return Builder<AcademicUnitSetting>
     */
    public function applyUnitFilter(Builder $query, ?string $unitFilterKey): Builder
    {
        [$filterType, $filterId] = $this->parseUnitKey($unitFilterKey);

        if ($filterType === null || $filterId === null) {
            return $query;
        }

        if ($filterType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            return $query;
        }

        if ($filterType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return $query
                ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                ->where('unit_id', $filterId);
        }

        $childProgramIds = StudyProgram::query()
            ->withoutUnitScope()
            ->where('faculty_id', $filterId)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return $query->where(static function (Builder $subQuery) use ($filterId, $childProgramIds): void {
            $subQuery->where(static function (Builder $facultyQuery) use ($filterId): void {
                $facultyQuery->where('unit_type', AcademicUnitSetting::UNIT_TYPE_FACULTY)
                    ->where('unit_id', $filterId);
            });

            if ($childProgramIds !== []) {
                $subQuery->orWhere(static function (Builder $programQuery) use ($childProgramIds): void {
                    $programQuery->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                        ->whereIn('unit_id', $childProgramIds);
                });
            }
        });
    }

    /**
     * Filter an AcademicUnitSetting query by matching University, Faculty, or Study Program names/codes.
     *
     * @param  Builder<AcademicUnitSetting>  $query
     * @return Builder<AcademicUnitSetting>
     */
    public function applyUnitSearch(Builder $query, string $search): Builder
    {
        $term = trim($search);

        if ($term === '') {
            return $query;
        }

        $like = '%'.$term.'%';

        $universityIds = UniversityProfile::query()
            ->where('name', 'like', $like)
            ->orWhere('short_name', 'like', $like)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $facultyIds = Faculty::query()
            ->where('name', 'like', $like)
            ->orWhere('code', 'like', $like)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $programIds = StudyProgram::query()
            ->withoutUnitScope()
            ->where(static function (Builder $programQuery) use ($like): void {
                $programQuery->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('degree_level', 'like', $like);
            })
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($universityIds === [] && $facultyIds === [] && $programIds === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(static function (Builder $subQuery) use ($universityIds, $facultyIds, $programIds): void {
            if ($universityIds !== []) {
                $subQuery->orWhere(static function (Builder $uniQuery) use ($universityIds): void {
                    $uniQuery->where('unit_type', AcademicUnitSetting::UNIT_TYPE_UNIVERSITY)
                        ->whereIn('unit_id', $universityIds);
                });
            }

            if ($facultyIds !== []) {
                $subQuery->orWhere(static function (Builder $facQuery) use ($facultyIds): void {
                    $facQuery->where('unit_type', AcademicUnitSetting::UNIT_TYPE_FACULTY)
                        ->whereIn('unit_id', $facultyIds);
                });
            }

            if ($programIds !== []) {
                $subQuery->orWhere(static function (Builder $prodiQuery) use ($programIds): void {
                    $prodiQuery->where('unit_type', AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM)
                        ->whereIn('unit_id', $programIds);
                });
            }
        });
    }

    /**
     * Build string-keyed curriculum year options for Filament SelectColumn strict state matching.
     *
     * @return array<string, string>
     */
    public function buildCurriculumYearSelectOptions(): array
    {
        $options = [];

        foreach ($this->buildCurriculumYearOptions() as $year => $label) {
            $options[(string) $year] = (string) $label;
        }

        return $options;
    }

    /**
     * Retrieve an existing unit setting for the given period and node, or create one
     * inheriting defaults from its parent Faculty/University row or period fallbacks.
     */
    public function getOrCreateSetting(int $periodId, string $unitType, int $unitId): AcademicUnitSetting
    {
        $this->assertValidUnitType($unitType);

        $existing = AcademicUnitSetting::query()
            ->where('ref_academic_period_id', $periodId)
            ->where('unit_type', $unitType)
            ->where('unit_id', $unitId)
            ->first();

        if ($existing instanceof AcademicUnitSetting) {
            return $existing;
        }

        $defaults = $this->resolveInheritedDefaults($periodId, $unitType, $unitId);

        return AcademicUnitSetting::query()->firstOrCreate(
            [
                'ref_academic_period_id' => $periodId,
                'unit_type' => $unitType,
                'unit_id' => $unitId,
            ],
            $defaults,
        );
    }

    /**
     * Return all descendant hierarchy nodes affected by a cascading change on the given node.
     *
     * @return list<array{unit_type: string, unit_id: int}>
     */
    public function getDescendantUnits(string $unitType, int $unitId): array
    {
        $this->assertValidUnitType($unitType);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            return [];
        }

        $descendants = [];

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            $facultyIds = Faculty::query()
                ->orderBy('code')
                ->pluck('id');

            foreach ($facultyIds as $facultyId) {
                $descendants[] = [
                    'unit_type' => AcademicUnitSetting::UNIT_TYPE_FACULTY,
                    'unit_id' => (int) $facultyId,
                ];
            }

            $programIds = StudyProgram::query()
                ->withoutUnitScope()
                ->orderBy('code')
                ->pluck('id');

            foreach ($programIds as $programId) {
                $descendants[] = [
                    'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    'unit_id' => (int) $programId,
                ];
            }

            return $descendants;
        }

        $programIds = StudyProgram::query()
            ->withoutUnitScope()
            ->where('faculty_id', $unitId)
            ->orderBy('code')
            ->pluck('id');

        foreach ($programIds as $programId) {
            $descendants[] = [
                'unit_type' => AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                'unit_id' => (int) $programId,
            ];
        }

        return $descendants;
    }

    /**
     * Atomically save settings for the target unit and cascade shared attributes to all descendants.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateWithCascade(int $periodId, string $unitType, int $unitId, array $attributes): void
    {
        $this->assertValidUnitType($unitType);

        $allowedColumns = AcademicUnitSetting::CASCADE_SETTING_COLUMNS;
        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            $allowedColumns[] = 'new_student_curriculum_year';
        }

        $targetAttributes = $this->normalizeAttributes($attributes, $allowedColumns);

        $cascadeAttributes = $targetAttributes;
        unset($cascadeAttributes['new_student_curriculum_year']);

        DB::transaction(function () use ($periodId, $unitType, $unitId, $targetAttributes, $cascadeAttributes): void {
            $target = $this->getOrCreateSetting($periodId, $unitType, $unitId);
            $target->fill($targetAttributes);
            $target->save();

            if ($cascadeAttributes === []) {
                return;
            }

            foreach ($this->getDescendantUnits($unitType, $unitId) as $descendant) {
                $child = $this->getOrCreateSetting($periodId, $descendant['unit_type'], $descendant['unit_id']);
                $child->fill($cascadeAttributes);
                $child->save();
            }
        });
    }

    /**
     * Validate and toggle one of the 8 allowlisted matrix checkbox columns with descendant cascade.
     */
    public function toggleFlagWithCascade(
        int $periodId,
        string $unitType,
        int $unitId,
        string $flagColumn,
        bool $value,
    ): void {
        if (! in_array($flagColumn, AcademicUnitSetting::MATRIX_FLAG_COLUMNS, true)) {
            throw new InvalidArgumentException(sprintf('Unsupported matrix flag column [%s].', $flagColumn));
        }

        $this->updateWithCascade($periodId, $unitType, $unitId, [
            $flagColumn => $value,
        ]);
    }

    /**
     * Update the new-student curriculum year for a single study program node.
     */
    public function updateCurriculumYear(int $periodId, int $studyProgramId, ?int $curriculumYear): void
    {
        DB::transaction(function () use ($periodId, $studyProgramId, $curriculumYear): void {
            $setting = $this->getOrCreateSetting(
                $periodId,
                AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                $studyProgramId,
            );

            $setting->update([
                'new_student_curriculum_year' => $curriculumYear,
            ]);
        });
    }

    /**
     * Build pre-computed, ordered hierarchical rows for the zero-@php Setting Prodi matrix table.
     *
     * @return list<array{
     *     key: string,
     *     unit_type: string,
     *     unit_id: int,
     *     indent_level: int,
     *     indent_class: string,
     *     is_bold: bool,
     *     is_prodi: bool,
     *     label: string,
     *     new_student_curriculum_year: ?int,
     *     flags: array<string, bool>,
     *     view_url: string
     * }>
     */
    public function buildTreeRows(int $periodId, ?string $unitFilterKey = null): array
    {
        $period = AcademicPeriod::query()->find($periodId);

        if (! $period instanceof AcademicPeriod) {
            return [];
        }

        $university = $this->resolveUniversityProfile();
        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        $settingsByKey = AcademicUnitSetting::query()
            ->where('ref_academic_period_id', $periodId)
            ->get()
            ->keyBy(static fn (AcademicUnitSetting $row): string => self::buildUnitKey($row->unit_type, (int) $row->unit_id));

        $periodDefaults = $this->buildPeriodBaselineDefaults($period);
        [$filterType, $filterId] = $this->parseUnitKey($unitFilterKey);

        $rows = [];

        $universityKey = self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_UNIVERSITY, (int) $university->getKey());
        $universitySetting = $settingsByKey->get($universityKey);
        $universityValues = $universitySetting instanceof AcademicUnitSetting
            ? $universitySetting->toCascadeAttributes()
            : $periodDefaults;

        $includeUniversity = $filterType === null
            || ($filterType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY && $filterId === (int) $university->getKey());

        if ($includeUniversity) {
            $rows[] = $this->formatMatrixRow(
                periodId: $periodId,
                unitType: AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
                unitId: (int) $university->getKey(),
                indentLevel: 0,
                label: (string) $university->name,
                curriculumYear: null,
                values: $universityValues,
            );
        }

        foreach ($faculties as $faculty) {
            $facultyId = (int) $faculty->getKey();
            $facultyKey = self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, $facultyId);
            $facultySetting = $settingsByKey->get($facultyKey);
            $facultyValues = $facultySetting instanceof AcademicUnitSetting
                ? $facultySetting->toCascadeAttributes()
                : $universityValues;

            $matchesFacultyTree = $filterType === null
                || $filterType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY
                || ($filterType === AcademicUnitSetting::UNIT_TYPE_FACULTY && $filterId === $facultyId);

            if ($matchesFacultyTree) {
                $rows[] = $this->formatMatrixRow(
                    periodId: $periodId,
                    unitType: AcademicUnitSetting::UNIT_TYPE_FACULTY,
                    unitId: $facultyId,
                    indentLevel: $filterType === AcademicUnitSetting::UNIT_TYPE_FACULTY ? 0 : 1,
                    label: (string) $faculty->name,
                    curriculumYear: null,
                    values: $facultyValues,
                );
            }

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $programId = (int) $program->getKey();
                $includeProgram = $matchesFacultyTree
                    || ($filterType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM && $filterId === $programId);

                if (! $includeProgram) {
                    continue;
                }

                $programKey = self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $programId);
                $programSetting = $settingsByKey->get($programKey);
                $programValues = $programSetting instanceof AcademicUnitSetting
                    ? $programSetting->toCascadeAttributes()
                    : $facultyValues;

                $indentLevel = match ($filterType) {
                    AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM => 0,
                    AcademicUnitSetting::UNIT_TYPE_FACULTY => 1,
                    default => 2,
                };

                $rows[] = $this->formatMatrixRow(
                    periodId: $periodId,
                    unitType: AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
                    unitId: $programId,
                    indentLevel: $indentLevel,
                    label: $program->formatted_name,
                    curriculumYear: $programSetting instanceof AcademicUnitSetting
                        ? $programSetting->new_student_curriculum_year
                        : null,
                    values: $programValues,
                );
            }
        }

        return $rows;
    }

    /**
     * Build hierarchical Unit/Prodi select filter options ordered University -> Faculty -> Study Program.
     *
     * @return array<string, string>
     */
    public function buildUnitFilterOptions(): array
    {
        $options = [];
        $university = $this->resolveUniversityProfile();
        $options[self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_UNIVERSITY, (int) $university->getKey())] = (string) $university->name;

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('code'),
            ])
            ->orderBy('code')
            ->get();

        foreach ($faculties as $faculty) {
            $options[self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, (int) $faculty->getKey())] = '— '.$faculty->name;

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $options[self::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $program->getKey())] = '—— '.$program->formatted_name;
            }
        }

        return $options;
    }

    /**
     * Build selectable academic periods ordered descending by period code.
     *
     * @return array<int, string>
     */
    public function buildPeriodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve the default academic period ID (active period first, else latest period by code).
     */
    public function resolveDefaultPeriodId(): ?int
    {
        $activeId = AcademicPeriod::query()
            ->active()
            ->orderByDesc('code')
            ->value('id');

        if ($activeId !== null) {
            return (int) $activeId;
        }

        $latestId = AcademicPeriod::query()
            ->orderByDesc('code')
            ->value('id');

        return $latestId !== null ? (int) $latestId : null;
    }

    /**
     * Build dynamic descending curriculum year options from existing curriculums,
     * configured unit settings, and academic start years 2015..2030.
     *
     * @return array<int, string>
     */
    public function buildCurriculumYearOptions(): array
    {
        $years = range(2015, 2030);

        if (Schema::hasTable('academic_curriculums')) {
            $curriculumPeriodCodes = Curriculum::query()
                ->withoutUnitScope()
                ->join('ref_academic_periods', 'ref_academic_periods.id', '=', 'academic_curriculums.academic_period_id')
                ->pluck('ref_academic_periods.code');

            foreach ($curriculumPeriodCodes as $code) {
                $yearPrefix = substr((string) $code, 0, 4);
                if (ctype_digit($yearPrefix) && (int) $yearPrefix >= 1990 && (int) $yearPrefix <= 2100) {
                    $years[] = (int) $yearPrefix;
                }
            }
        }

        if (Schema::hasTable('academic_unit_settings')) {
            $configuredYears = AcademicUnitSetting::query()
                ->whereNotNull('new_student_curriculum_year')
                ->distinct()
                ->pluck('new_student_curriculum_year');

            foreach ($configuredYears as $year) {
                $intYear = (int) $year;
                if ($intYear >= 1990 && $intYear <= 2100) {
                    $years[] = $intYear;
                }
            }
        }

        $uniqueYears = array_values(array_unique($years));
        rsort($uniqueYears, SORT_NUMERIC);

        $options = [];
        foreach ($uniqueYears as $year) {
            $options[$year] = (string) $year;
        }

        return $options;
    }

    /**
     * Resolve display metadata for a specific (unitType, unitId) target, or null if not found.
     *
     * @return array{unit_type: string, unit_id: int, label: string, is_prodi: bool}|null
     */
    public function resolveUnitSummary(string $unitType, int $unitId): ?array
    {
        if (! in_array($unitType, AcademicUnitSetting::UNIT_TYPES, true)) {
            return null;
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            $university = UniversityProfile::query()->find($unitId);

            if (! $university instanceof UniversityProfile) {
                return null;
            }

            return [
                'unit_type' => $unitType,
                'unit_id' => (int) $university->getKey(),
                'label' => (string) $university->name,
                'is_prodi' => false,
            ];
        }

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_FACULTY) {
            $faculty = Faculty::query()->find($unitId);

            if (! $faculty instanceof Faculty) {
                return null;
            }

            return [
                'unit_type' => $unitType,
                'unit_id' => (int) $faculty->getKey(),
                'label' => (string) $faculty->name,
                'is_prodi' => false,
            ];
        }

        $program = StudyProgram::query()->withoutUnitScope()->find($unitId);

        if (! $program instanceof StudyProgram) {
            return null;
        }

        return [
            'unit_type' => $unitType,
            'unit_id' => (int) $program->getKey(),
            'label' => $program->formatted_name,
            'is_prodi' => true,
        ];
    }

    /**
     * Build the composite key string for a hierarchy node (e.g. "faculty:2").
     */
    public static function buildUnitKey(string $unitType, int $unitId): string
    {
        return sprintf('%s:%d', $unitType, $unitId);
    }

    /**
     * Resolve inherited default attributes from parent Faculty/University rows or period fallbacks.
     *
     * @return array<string, mixed>
     */
    private function resolveInheritedDefaults(int $periodId, string $unitType, int $unitId): array
    {
        $period = AcademicPeriod::query()->find($periodId);

        if ($unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM) {
            $facultyId = StudyProgram::query()
                ->withoutUnitScope()
                ->whereKey($unitId)
                ->value('faculty_id');

            if ($facultyId !== null) {
                $facultySetting = AcademicUnitSetting::query()
                    ->where('ref_academic_period_id', $periodId)
                    ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_FACULTY)
                    ->where('unit_id', (int) $facultyId)
                    ->first();

                if ($facultySetting instanceof AcademicUnitSetting) {
                    return $facultySetting->toCascadeAttributes();
                }
            }
        }

        if ($unitType !== AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            $universityId = UniversityProfile::query()->value('id');

            if ($universityId !== null) {
                $universitySetting = AcademicUnitSetting::query()
                    ->where('ref_academic_period_id', $periodId)
                    ->where('unit_type', AcademicUnitSetting::UNIT_TYPE_UNIVERSITY)
                    ->where('unit_id', (int) $universityId)
                    ->first();

                if ($universitySetting instanceof AcademicUnitSetting) {
                    return $universitySetting->toCascadeAttributes();
                }
            }
        }

        return $this->buildPeriodBaselineDefaults($period);
    }

    /**
     * Build baseline default values honoring ref_academic_periods.meeting_count and min_attendance_percent.
     *
     * @return array<string, mixed>
     */
    private function buildPeriodBaselineDefaults(?AcademicPeriod $period): array
    {
        $meetingCount = $period?->meeting_count !== null && $period->meeting_count > 0
            ? (int) $period->meeting_count
            : 16;

        $minAttendance = $period?->min_attendance_percent !== null
            ? max(0, min(100, (int) round((float) $period->min_attendance_percent)))
            : null;

        return AcademicUnitSetting::baselineDefaults($meetingCount, $minAttendance);
    }

    /**
     * Format a single matrix row view-model array for declarative Blade rendering.
     *
     * @param  array<string, mixed>  $values
     * @return array{
     *     key: string,
     *     unit_type: string,
     *     unit_id: int,
     *     indent_level: int,
     *     indent_class: string,
     *     is_bold: bool,
     *     is_prodi: bool,
     *     label: string,
     *     new_student_curriculum_year: ?int,
     *     flags: array<string, bool>,
     *     view_url: string
     * }
     */
    private function formatMatrixRow(
        int $periodId,
        string $unitType,
        int $unitId,
        int $indentLevel,
        string $label,
        ?int $curriculumYear,
        array $values,
    ): array {
        $flags = [];
        foreach (AcademicUnitSetting::MATRIX_FLAG_COLUMNS as $column) {
            $flags[$column] = (bool) ($values[$column] ?? false);
        }

        $indentClass = match ($indentLevel) {
            0 => 'pl-4',
            1 => 'pl-9',
            default => 'pl-14',
        };

        return [
            'key' => self::buildUnitKey($unitType, $unitId),
            'unit_type' => $unitType,
            'unit_id' => $unitId,
            'indent_level' => $indentLevel,
            'indent_class' => $indentClass,
            'is_bold' => $unitType !== AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            'is_prodi' => $unitType === AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM,
            'label' => $label,
            'new_student_curriculum_year' => $curriculumYear,
            'flags' => $flags,
            'view_url' => ViewStudyProgramSetting::getUrl([
                'period' => $periodId,
                'unitType' => $unitType,
                'unitId' => $unitId,
            ], panel: 'academic'),
        ];
    }

    /**
     * Filter and normalize incoming attribute values before persisting to AcademicUnitSetting.
     *
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $allowedColumns
     * @return array<string, mixed>
     */
    private function normalizeAttributes(array $attributes, array $allowedColumns): array
    {
        $booleanColumns = [
            'is_krs_open',
            'is_krs_validation_open',
            'show_lecturer_on_krs',
            'is_krs_print_open',
            'is_khs_open',
            'is_grading_open',
            'can_lecturer_edit_grade_weight',
            'is_midterm_card_print_open',
            'is_final_exam_card_print_open',
            'is_biodata_edit_open',
            'is_questionnaire_open',
            'can_lecturer_generate_meetings',
            'is_class_leader_setting_open',
        ];

        $dateColumns = [
            'krs_start_date',
            'krs_end_date',
            'krs_print_date',
            'krs_validation_start_date',
            'krs_validation_end_date',
            'khs_start_date',
            'khs_end_date',
            'khs_print_date',
            'grading_start_date',
            'grading_end_date',
            'midterm_card_start_date',
            'midterm_card_end_date',
            'midterm_card_print_date',
            'final_exam_card_start_date',
            'final_exam_card_end_date',
            'final_exam_card_print_date',
            'questionnaire_start_date',
            'questionnaire_end_date',
        ];

        $integerColumns = [
            'new_student_curriculum_year',
            'midterm_min_attendance_percent',
            'final_exam_min_attendance_percent',
            'meeting_count',
            'lecturer_attendance_change_limit_days',
        ];

        $normalized = [];

        foreach ($allowedColumns as $column) {
            if (! array_key_exists($column, $attributes)) {
                continue;
            }

            $value = $attributes[$column];

            if (in_array($column, $booleanColumns, true)) {
                $normalized[$column] = (bool) $value;

                continue;
            }

            if (in_array($column, $dateColumns, true)) {
                if (blank($value)) {
                    $normalized[$column] = null;
                } else {
                    $normalized[$column] = Carbon::parse((string) $value)->toDateString();
                }

                continue;
            }

            if (in_array($column, $integerColumns, true)) {
                $normalized[$column] = blank($value) ? null : (int) $value;

                continue;
            }

            $normalized[$column] = $value;
        }

        return $normalized;
    }

    /**
     * Resolve or initialize the singleton UniversityProfile record.
     */
    private function resolveUniversityProfile(): UniversityProfile
    {
        $profile = UniversityProfile::query()->first();

        if ($profile instanceof UniversityProfile) {
            return $profile;
        }

        return $this->universityProfileSyncService->resolveOrCreateProfile();
    }

    /**
     * Parse a unit filter key ("faculty:2") into [unitType, unitId] tuple.
     *
     * @return array{0: ?string, 1: ?int}
     */
    private function parseUnitKey(?string $unitFilterKey): array
    {
        if (blank($unitFilterKey) || ! str_contains((string) $unitFilterKey, ':')) {
            return [null, null];
        }

        [$type, $id] = explode(':', (string) $unitFilterKey, 2);

        if (! in_array($type, AcademicUnitSetting::UNIT_TYPES, true) || ! ctype_digit($id)) {
            return [null, null];
        }

        return [$type, (int) $id];
    }

    /**
     * Assert that the supplied unit type is one of the allowed hierarchy constants.
     */
    private function assertValidUnitType(string $unitType): void
    {
        if (! in_array($unitType, AcademicUnitSetting::UNIT_TYPES, true)) {
            throw new InvalidArgumentException(sprintf('Invalid academic unit type [%s].', $unitType));
        }
    }
}
