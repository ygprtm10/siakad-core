<?php

namespace App\Services\Gate;

use App\Enums\WorkUnitLevel;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\Faculty;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\StudyProgram;
use App\Settings\CampusSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Synchronizes the read-only hierarchical ref_work_units table from CampusSettings,
 * ref_faculties, and ref_study_programs while maintaining depth-first tree ordering.
 */
class WorkUnitSyncService
{
    private static bool $syncing = false;

    /**
     * Synchronize the full university -> faculty -> study program hierarchy idempotently.
     */
    public function sync(): void
    {
        if (self::$syncing) {
            return;
        }

        if (
            ! Schema::hasTable('ref_work_units')
            || ! Schema::hasTable('ref_faculties')
            || ! Schema::hasTable('ref_study_programs')
        ) {
            return;
        }

        self::$syncing = true;

        try {
            [$rootCode, $rootName, $rootShortName, $rootNameEn] = $this->resolveCampusIdentity();

            DB::transaction(function () use ($rootCode, $rootName, $rootShortName, $rootNameEn): void {
                $sortOrder = 1;

                /** @var RefWorkUnit|null $rootUnit */
                $rootUnit = RefWorkUnit::query()
                    ->where('unit_level', WorkUnitLevel::University->value)
                    ->first();

                $previousRootCode = $rootUnit?->code;

                if ($rootUnit === null) {
                    $rootUnit = RefWorkUnit::query()->firstOrNew(['code' => $rootCode]);
                }

                $rootUnit->fill([
                    'code' => $rootCode,
                    'name' => $rootName,
                    'short_name' => $rootShortName ?: ($rootUnit->short_name ?: $rootCode),
                    'name_en' => $rootNameEn ?? $rootUnit->name_en,
                    'parent_code' => null,
                    'unit_level' => WorkUnitLevel::University->value,
                    'ref_faculty_id' => null,
                    'ref_study_program_id' => null,
                    'is_academic' => true,
                    'is_active' => true,
                    'sort_order' => $sortOrder++,
                ]);
                $rootUnit->save();

                if ($previousRootCode !== null && $previousRootCode !== $rootCode) {
                    RefWorkUnit::query()
                        ->where('parent_code', $previousRootCode)
                        ->update(['parent_code' => $rootCode]);
                }

                $faculties = Faculty::query()
                    ->orderBy('code')
                    ->orderBy('id')
                    ->get();

                $syncedFacultyIds = [];
                $syncedProgramIds = [];

                foreach ($faculties as $faculty) {
                    $syncedFacultyIds[] = (int) $faculty->getKey();

                    /** @var RefWorkUnit|null $facultyUnit */
                    $facultyUnit = RefWorkUnit::query()
                        ->where('unit_level', WorkUnitLevel::Faculty->value)
                        ->where('ref_faculty_id', $faculty->getKey())
                        ->first();

                    if ($facultyUnit === null) {
                        $facultyUnit = RefWorkUnit::query()->firstOrNew(['code' => $faculty->code]);
                    }

                    $previousFacultyCode = $facultyUnit->exists ? $facultyUnit->code : null;

                    $facultyUnit->fill([
                        'code' => $faculty->code,
                        'name' => $faculty->name,
                        'short_name' => $faculty->short_name ?: $faculty->code,
                        'name_en' => $faculty->name_en,
                        'parent_code' => $rootCode,
                        'unit_level' => WorkUnitLevel::Faculty->value,
                        'ref_faculty_id' => $faculty->getKey(),
                        'ref_study_program_id' => null,
                        'is_academic' => true,
                        'is_active' => (bool) $faculty->is_active,
                        'sort_order' => $sortOrder++,
                    ]);
                    $facultyUnit->save();

                    if ($previousFacultyCode !== null && $previousFacultyCode !== $faculty->code) {
                        RefWorkUnit::query()
                            ->where('parent_code', $previousFacultyCode)
                            ->update(['parent_code' => $faculty->code]);
                    }

                    $programs = StudyProgram::query()
                        ->withoutUnitScope()
                        ->where('faculty_id', $faculty->getKey())
                        ->orderBy('code')
                        ->orderBy('id')
                        ->get();

                    foreach ($programs as $program) {
                        $syncedProgramIds[] = (int) $program->getKey();

                        /** @var RefWorkUnit|null $programUnit */
                        $programUnit = RefWorkUnit::query()
                            ->where('unit_level', WorkUnitLevel::StudyProgram->value)
                            ->where('ref_study_program_id', $program->getKey())
                            ->first();

                        if ($programUnit === null) {
                            $programUnit = RefWorkUnit::query()->firstOrNew(['code' => $program->code]);
                        }

                        $shortName = filled($program->short_name)
                            ? (string) $program->short_name
                            : (filled($program->degree_level)
                                ? trim(sprintf('%s %s', $program->degree_level, $program->code))
                                : $program->code);

                        $programUnit->fill([
                            'code' => $program->code,
                            'name' => $program->name,
                            'short_name' => $shortName,
                            'name_en' => $program->name_en,
                            'parent_code' => $faculty->code,
                            'unit_level' => WorkUnitLevel::StudyProgram->value,
                            'ref_faculty_id' => $faculty->getKey(),
                            'ref_study_program_id' => $program->getKey(),
                            'is_academic' => true,
                            'is_active' => (bool) $program->is_active,
                            'sort_order' => $sortOrder++,
                        ]);
                        $programUnit->save();
                    }
                }

                // Remove orphaned study program work units whose source study program was deleted.
                RefWorkUnit::query()
                    ->where('unit_level', WorkUnitLevel::StudyProgram->value)
                    ->where(static function ($query) use ($syncedProgramIds): void {
                        $query->whereNull('ref_study_program_id');
                        if ($syncedProgramIds !== []) {
                            $query->orWhereNotIn('ref_study_program_id', $syncedProgramIds);
                        }
                    })
                    ->delete();

                // Remove orphaned faculty work units whose source faculty was deleted.
                RefWorkUnit::query()
                    ->where('unit_level', WorkUnitLevel::Faculty->value)
                    ->where(static function ($query) use ($syncedFacultyIds): void {
                        $query->whereNull('ref_faculty_id');
                        if ($syncedFacultyIds !== []) {
                            $query->orWhereNotIn('ref_faculty_id', $syncedFacultyIds);
                        }
                    })
                    ->delete();
            });
        } finally {
            self::$syncing = false;
        }
    }

    /**
     * Build hierarchical select options keyed by ref_work_units.id ordered in tree traversal order.
     *
     * @return array<int, string>
     */
    public function getSelectOptions(bool $activeOnly = false): array
    {
        if (! Schema::hasTable('ref_work_units')) {
            return [];
        }

        return RefWorkUnit::query()
            ->when($activeOnly, static fn ($query) => $query->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (RefWorkUnit $unit): array => [
                (int) $unit->getKey() => $unit->select_option_label,
            ])
            ->all();
    }

    /**
     * Retrieve the root university work unit record if synchronized.
     */
    public function getRootUnit(): ?RefWorkUnit
    {
        if (! Schema::hasTable('ref_work_units')) {
            return null;
        }

        return RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::University->value)
            ->first();
    }

    /**
     * Resolve institution identity from CampusSettings (which stays synced with UniversityProfile)
     * and enrich short_name / name_en from UniversityProfile when matching.
     *
     * @return array{0: string, 1: string, 2: ?string, 3: ?string}
     */
    private function resolveCampusIdentity(): array
    {
        $code = '';
        $name = '';

        try {
            $settings = app(CampusSettings::class);
            $code = trim((string) ($settings->institution_code ?? ''));
            $name = trim((string) ($settings->institution_name ?? ''));
        } catch (Throwable) {
            // Fall back to UniversityProfile or safe defaults when Spatie settings are unavailable.
        }

        $shortName = null;
        $nameEn = null;

        if (Schema::hasTable('university_profiles')) {
            try {
                $profile = UniversityProfile::query()->orderBy('id')->first();

                if ($profile instanceof UniversityProfile) {
                    if ($code === '' && filled($profile->unit_code)) {
                        $code = trim((string) $profile->unit_code);
                    }

                    if ($name === '' && filled($profile->name)) {
                        $name = trim((string) $profile->name);
                    }

                    if ($code === trim((string) $profile->unit_code)) {
                        $shortName = filled($profile->short_name) ? trim((string) $profile->short_name) : null;
                        $nameEn = filled($profile->name_en) ? trim((string) $profile->name_en) : null;
                    }
                }
            } catch (Throwable) {
                // Keep CampusSettings identity if university_profiles cannot be queried yet.
            }
        }

        return [
            $code !== '' ? $code : '001001',
            $name !== '' ? $name : 'SIAKAD Core University',
            $shortName,
            $nameEn,
        ];
    }
}
