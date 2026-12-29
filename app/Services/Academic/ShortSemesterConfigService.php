<?php

namespace App\Services\Academic;

use App\Models\Academic\ShortSemesterConfig;
use App\Models\Academic\ShortSemesterConfigSystem;
use App\Models\Reference\RefLearningSystem;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reusable domain service for SIM Akademik
 * Perkuliahan > Semester Pendek > Konfigurasi Semester Pendek (list-settingsemesterpendek).
 *
 * All helper methods are public and return logic-free payloads for Blade views.
 */
class ShortSemesterConfigService
{
    public function __construct(
        public readonly YudisiumService $yudisiumService,
    ) {}

    /**
     * Canonical course scope options for Short Semester configurations.
     *
     * @return array<string, string>
     */
    public static function courseScopeOptions(): array
    {
        return [
            ShortSemesterConfig::SCOPE_RETAKE_ONLY => __('short_semester.course_scopes.retake_only'),
            ShortSemesterConfig::SCOPE_ALL_COURSES => __('short_semester.course_scopes.all_courses'),
        ];
    }

    /**
     * Resolve localized label for a course_scope value.
     */
    public static function courseScopeLabel(?string $scope): string
    {
        if ($scope === null || $scope === '') {
            return '-';
        }

        $options = self::courseScopeOptions();

        return $options[$scope] ?? $scope;
    }

    /**
     * Return [id => name] options for active Lecture Systems (Sistem Kuliah) from ref_learning_systems.
     *
     * @return array<int, string>
     */
    public function getLectureSystemOptions(): array
    {
        if (! Schema::hasTable('ref_learning_systems')) {
            return [];
        }

        return RefLearningSystem::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Idempotently ensure every StudyProgram in ref_study_programs has a ShortSemesterConfig row.
     */
    public function ensureConfigsExistForAllStudyPrograms(): void
    {
        if (! Schema::hasTable('ref_study_programs') || ! Schema::hasTable('short_semester_configs')) {
            return;
        }

        $existingProgramIds = ShortSemesterConfig::query()
            ->pluck('study_program_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->flip()
            ->all();

        $programIds = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $toInsert = [];
        $now = now();

        foreach ($programIds as $programId) {
            if (isset($existingProgramIds[$programId])) {
                continue;
            }

            $toInsert[] = [
                'study_program_id' => $programId,
                'is_open' => false,
                'course_scope' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($toInsert !== []) {
            ShortSemesterConfig::query()->insert($toInsert);
        }
    }

    /**
     * Retrieve or lazily create the ShortSemesterConfig for a given StudyProgram.
     */
    public function getOrCreateConfigForProgram(StudyProgram $program): ShortSemesterConfig
    {
        /** @var ShortSemesterConfig $config */
        $config = ShortSemesterConfig::query()->firstOrCreate(
            ['study_program_id' => (int) $program->getKey()],
            [
                'is_open' => false,
                'course_scope' => null,
            ],
        );

        return $config;
    }

    /**
     * Apply bulk Short Semester rules ("Set Aturan") to selected StudyPrograms or ShortSemesterConfigs
     * inside DB::transaction, preserving existing tariff_amount values on still-selected lecture systems.
     *
     * @param  Collection<int, StudyProgram|ShortSemesterConfig>  $studyProgramsOrConfigs
     * @param  array<string, mixed>  $data
     */
    public function applyBulkRules(Collection $studyProgramsOrConfigs, array $data): int
    {
        $isOpen = (bool) ($data['is_open'] ?? false);
        $courseScopeRaw = is_string($data['course_scope'] ?? null) ? trim($data['course_scope']) : '';
        $courseScope = in_array($courseScopeRaw, [
            ShortSemesterConfig::SCOPE_RETAKE_ONLY,
            ShortSemesterConfig::SCOPE_ALL_COURSES,
        ], true) ? $courseScopeRaw : null;

        $lectureSystemIds = $this->normalizeLectureSystemIds($data['lecture_system_ids'] ?? []);

        return DB::transaction(function () use ($studyProgramsOrConfigs, $isOpen, $courseScope, $lectureSystemIds): int {
            $updated = 0;

            foreach ($studyProgramsOrConfigs as $item) {
                $config = $item instanceof ShortSemesterConfig
                    ? $item
                    : ($item instanceof StudyProgram ? $this->getOrCreateConfigForProgram($item) : null);

                if (! $config instanceof ShortSemesterConfig) {
                    continue;
                }

                $config->update([
                    'is_open' => $isOpen,
                    'course_scope' => $courseScope,
                ]);

                $existingTariffs = $config->systemRules()
                    ->pluck('tariff_amount', 'lecture_system_id')
                    ->all();

                $config->systemRules()
                    ->when(
                        $lectureSystemIds !== [],
                        static fn ($q) => $q->whereNotIn('lecture_system_id', $lectureSystemIds),
                    )
                    ->delete();

                foreach ($lectureSystemIds as $systemId) {
                    ShortSemesterConfigSystem::query()->updateOrCreate(
                        [
                            'short_semester_config_id' => (int) $config->getKey(),
                            'lecture_system_id' => $systemId,
                        ],
                        [
                            'tariff_amount' => array_key_exists($systemId, $existingTariffs)
                                ? $existingTariffs[$systemId]
                                : null,
                        ],
                    );
                }

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Save a single StudyProgram's ShortSemesterConfig and per-system tariffs inside DB::transaction.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $lectureSystemIds
     * @param  array<int|string, mixed>  $tariffsBySystemId
     */
    public function updateProgramConfig(
        ShortSemesterConfig $config,
        array $data,
        array $lectureSystemIds,
        array $tariffsBySystemId,
    ): ShortSemesterConfig {
        $isOpen = (bool) ($data['is_open'] ?? false);
        $courseScopeRaw = is_string($data['course_scope'] ?? null) ? trim($data['course_scope']) : '';
        $courseScope = in_array($courseScopeRaw, [
            ShortSemesterConfig::SCOPE_RETAKE_ONLY,
            ShortSemesterConfig::SCOPE_ALL_COURSES,
        ], true) ? $courseScopeRaw : null;

        $normalizedSystemIds = $this->normalizeLectureSystemIds($lectureSystemIds);

        return DB::transaction(function () use (
            $config,
            $isOpen,
            $courseScope,
            $normalizedSystemIds,
            $tariffsBySystemId,
        ): ShortSemesterConfig {
            $config->update([
                'is_open' => $isOpen,
                'course_scope' => $courseScope,
            ]);

            if ($normalizedSystemIds === []) {
                $config->systemRules()->delete();
            } else {
                $config->systemRules()
                    ->whereNotIn('lecture_system_id', $normalizedSystemIds)
                    ->delete();

                foreach ($normalizedSystemIds as $systemId) {
                    $rawAmount = $tariffsBySystemId[$systemId]
                        ?? $tariffsBySystemId[(string) $systemId]
                        ?? null;
                    $parsedAmount = $this->parseTariffAmount($rawAmount);

                    ShortSemesterConfigSystem::query()->updateOrCreate(
                        [
                            'short_semester_config_id' => (int) $config->getKey(),
                            'lecture_system_id' => $systemId,
                        ],
                        [
                            'tariff_amount' => $parsedAmount,
                        ],
                    );
                }
            }

            return $config->fresh(['studyProgram.faculty', 'systemRules.lectureSystem']) ?? $config;
        });
    }

    /**
     * Format enabled lecture system names for the list table column.
     *
     * @return list<string>
     */
    public function formatEnabledSystemLabels(?ShortSemesterConfig $config): array
    {
        if (! $config instanceof ShortSemesterConfig) {
            return [];
        }

        $config->loadMissing('systemRules.lectureSystem');

        return $config->systemRules
            ->map(static fn (ShortSemesterConfigSystem $rule): string => (string) ($rule->lectureSystem?->name ?? ''))
            ->filter(static fn (string $name): bool => $name !== '')
            ->values()
            ->all();
    }

    /**
     * Format tariff summary string for the list table column ("Reguler: Rp 150.000, ...").
     */
    public function formatTariffSummary(?ShortSemesterConfig $config): string
    {
        if (! $config instanceof ShortSemesterConfig) {
            return '-';
        }

        $config->loadMissing('systemRules.lectureSystem');

        $parts = [];

        foreach ($config->systemRules as $rule) {
            if ($rule->tariff_amount === null) {
                continue;
            }

            $systemName = (string) ($rule->lectureSystem?->name ?? '-');
            $parts[] = sprintf('%s: %s', $systemName, $this->formatRupiah((float) $rule->tariff_amount));
        }

        return $parts !== [] ? implode(' | ', $parts) : '-';
    }

    /**
     * Format a numeric amount in Indonesian Rupiah style ("Rp 150.000").
     */
    public function formatRupiah(?float $amount): string
    {
        if ($amount === null) {
            return '-';
        }

        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Build logic-free view payload for ViewShortSemesterConfig (Detail Setting Program Studi).
     *
     * @return array<string, mixed>
     */
    public function buildDetailViewData(StudyProgram $program): array
    {
        $config = $this->getOrCreateConfigForProgram($program);
        $config->loadMissing(['systemRules.lectureSystem']);

        $allSystems = $this->getLectureSystemOptions();
        $rulesBySystemId = $config->systemRules->keyBy('lecture_system_id');

        $systemStatuses = [];
        $tariffRows = [];
        $no = 1;

        foreach ($allSystems as $systemId => $systemName) {
            /** @var ShortSemesterConfigSystem|null $rule */
            $rule = $rulesBySystemId->get($systemId);
            $isEnabled = $rule instanceof ShortSemesterConfigSystem;

            $systemStatuses[] = [
                'id' => $systemId,
                'name' => $systemName,
                'enabled' => $isEnabled,
            ];

            if ($isEnabled) {
                $tariffRows[] = [
                    'no' => $no,
                    'lecture_system_id' => $systemId,
                    'lecture_system_name' => $systemName,
                    'tariff_formatted' => $rule->tariff_amount !== null
                        ? $this->formatRupiah((float) $rule->tariff_amount)
                        : '-',
                ];
                $no++;
            }
        }

        return [
            'program_id' => (int) $program->getKey(),
            'unit_name' => $program->formatted_name,
            'is_open' => (bool) $config->is_open,
            'course_scope' => $config->course_scope,
            'course_scope_label' => self::courseScopeLabel($config->course_scope),
            'system_statuses' => $systemStatuses,
            'tariff_rows' => $tariffRows,
        ];
    }

    /**
     * Build reactive tariff rows for EditShortSemesterConfig based on currently checked lecture systems.
     *
     * @param  array<int, mixed>  $selectedLectureSystemIds
     * @return list<array{no: int, lecture_system_id: int, lecture_system_name: string}>
     */
    public function buildEditTariffRows(array $selectedLectureSystemIds): array
    {
        $allSystems = $this->getLectureSystemOptions();
        $selectedLookup = array_flip($this->normalizeLectureSystemIds($selectedLectureSystemIds));

        $rows = [];
        $no = 1;

        foreach ($allSystems as $systemId => $systemName) {
            if (! isset($selectedLookup[$systemId])) {
                continue;
            }

            $rows[] = [
                'no' => $no,
                'lecture_system_id' => $systemId,
                'lecture_system_name' => $systemName,
            ];
            $no++;
        }

        return $rows;
    }

    /**
     * Normalize lecture system IDs against active/existing ref_learning_systems rows.
     *
     * @param  mixed  $rawIds
     * @return list<int>
     */
    public function normalizeLectureSystemIds(mixed $rawIds): array
    {
        if (! is_array($rawIds) || $rawIds === []) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $rawIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return [];
        }

        return RefLearningSystem::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Parse a formatted or raw numeric tariff input into a non-negative float (or null when empty).
     */
    public function parseTariffAmount(mixed $raw): ?float
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_int($raw) || is_float($raw)) {
            return max(0.0, round((float) $raw, 2));
        }

        $cleaned = trim((string) $raw);

        if ($cleaned === '') {
            return null;
        }

        // Remove currency symbols and thousand separators if user typed Rp / dots
        $normalized = preg_replace('/[^\d.,]/', '', $cleaned) ?? '';

        if ($normalized === '') {
            return null;
        }

        if (str_contains($normalized, ',') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (str_contains($normalized, ',')) {
            $normalized = str_replace(',', '.', $normalized);
        } elseif (substr_count($normalized, '.') > 1) {
            $normalized = str_replace('.', '', $normalized);
        }

        if (! is_numeric($normalized)) {
            return null;
        }

        return max(0.0, round((float) $normalized, 2));
    }
}
