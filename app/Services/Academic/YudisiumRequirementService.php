<?php

namespace App\Services\Academic;

use App\Models\Academic\AcademicUnitSetting;
use App\Models\Academic\YudisiumPeriodRequirement;
use App\Models\Academic\YudisiumPeriodRequirementItem;
use App\Models\Academic\YudisiumRequirement;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Business & view-model service powering SIM Akademik
 * Perkuliahan > Data Yudisium > Syarat Yudisium & Syarat Yudisium Per Prodi.
 *
 * All helper methods are public for cross-service reuse across resources,
 * pages, validation seeding, and tests.
 */
class YudisiumRequirementService
{
    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly ThesisProposalService $thesisProposalService,
    ) {}

    /**
     * Save or update a YudisiumPeriodRequirement header and atomically synchronize
     * its ordered YudisiumPeriodRequirementItem rows inside DB::transaction,
     * rejecting duplicate yudisium_requirement_id entries per setting.
     *
     * @param  array<string, mixed>  $headerData
     * @param  array<int|string, array<string, mixed>>  $items
     */
    public function syncPeriodRequirementSetting(
        array $headerData,
        array $items,
        ?YudisiumPeriodRequirement $setting = null,
    ): YudisiumPeriodRequirement {
        $academicPeriodId = (int) ($headerData['ref_academic_period_id'] ?? 0);
        $unitKey = trim((string) ($headerData['unit_key'] ?? ''));

        if ($academicPeriodId <= 0 || $unitKey === '') {
            throw ValidationException::withMessages([
                'ref_academic_period_id' => __('yudisium.period_requirements.validation.header_required'),
            ]);
        }

        $unitLabel = $this->resolveUnitLabel($unitKey);

        $normalizedItems = [];
        $seenRequirementIds = [];

        foreach ($items as $rawItem) {
            if (! is_array($rawItem)) {
                continue;
            }

            $reqId = is_numeric($rawItem['yudisium_requirement_id'] ?? null)
                ? (int) $rawItem['yudisium_requirement_id']
                : 0;

            if ($reqId <= 0) {
                continue;
            }

            if (isset($seenRequirementIds[$reqId])) {
                throw ValidationException::withMessages([
                    'items' => __('yudisium.period_requirements.validation.duplicate_requirement'),
                ]);
            }

            $seenRequirementIds[$reqId] = true;
            $normalizedItems[] = [
                'yudisium_requirement_id' => $reqId,
                'requires_upload' => array_key_exists('requires_upload', $rawItem)
                    ? (bool) $rawItem['requires_upload']
                    : true,
                'is_required' => array_key_exists('is_required', $rawItem)
                    ? (bool) $rawItem['is_required']
                    : true,
            ];
        }

        return DB::transaction(static function () use ($academicPeriodId, $unitKey, $unitLabel, $normalizedItems, $setting): YudisiumPeriodRequirement {
            if ($setting instanceof YudisiumPeriodRequirement) {
                $setting->update([
                    'ref_academic_period_id' => $academicPeriodId,
                    'unit_key' => $unitKey,
                    'unit_label' => $unitLabel,
                ]);
                $header = $setting;
            } else {
                /** @var YudisiumPeriodRequirement $header */
                $header = YudisiumPeriodRequirement::query()->create([
                    'ref_academic_period_id' => $academicPeriodId,
                    'unit_key' => $unitKey,
                    'unit_label' => $unitLabel,
                ]);
            }

            YudisiumPeriodRequirementItem::query()
                ->where('yudisium_period_requirement_id', (int) $header->getKey())
                ->delete();

            foreach ($normalizedItems as $index => $itemData) {
                YudisiumPeriodRequirementItem::query()->create([
                    'yudisium_period_requirement_id' => (int) $header->getKey(),
                    'yudisium_requirement_id' => $itemData['yudisium_requirement_id'],
                    'requires_upload' => $itemData['requires_upload'],
                    'is_required' => $itemData['is_required'],
                    'sort_order' => $index + 1,
                ]);
            }

            return $header->fresh(['academicPeriod', 'items.requirement']) ?? $header;
        });
    }

    /**
     * Determine whether a unit key represents a hierarchical parent unit (University or Faculty),
     * meaning its requirement setting cascades to all descendant study programs.
     */
    public function isHierarchicalParentUnit(string $unitKey): bool
    {
        $normalized = trim($unitKey);

        if ($normalized === '') {
            return false;
        }

        return $normalized === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY
            || str_starts_with($normalized, AcademicUnitSetting::UNIT_TYPE_UNIVERSITY.':')
            || str_starts_with($normalized, AcademicUnitSetting::UNIT_TYPE_FACULTY.':');
    }

    /**
     * Resolve the effective ordered Collection of YudisiumRequirement models for a student
     * in a given academic period & study program:
     * 1. Exact study program setting ('study_program:{id}' / 'program:{id}')
     * 2. Parent faculty setting ('faculty:{faculty_id}')
     * 3. Root university setting ('university:{id}' / 'university')
     * 4. Fallback: all active rows in yudisium_requirements ordered by sort_order, id.
     *
     * @return Collection<int, YudisiumRequirement>
     */
    public function resolveEffectiveRequirementsForStudent(int $academicPeriodId, int $studyProgramId): Collection
    {
        if (! Schema::hasTable('yudisium_requirements')) {
            return collect();
        }

        if (
            Schema::hasTable('yudisium_period_requirements')
            && Schema::hasTable('yudisium_period_requirement_items')
            && $academicPeriodId > 0
        ) {
            $program = $studyProgramId > 0
                ? StudyProgram::query()->withoutUnitScope()->find($studyProgramId)
                : null;

            $candidateGroups = [];

            if ($studyProgramId > 0) {
                $candidateGroups[] = [
                    StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $studyProgramId),
                    'program:'.$studyProgramId,
                ];
            }

            if ($program instanceof StudyProgram && $program->faculty_id !== null) {
                $candidateGroups[] = [
                    StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_FACULTY, (int) $program->faculty_id),
                ];
            }

            $defaultUniversityKey = $this->resolveDefaultUnitKey();
            $candidateGroups[] = array_values(array_unique([
                $defaultUniversityKey,
                AcademicUnitSetting::UNIT_TYPE_UNIVERSITY,
            ]));

            foreach ($candidateGroups as $unitKeys) {
                $matched = YudisiumPeriodRequirement::query()
                    ->with(['items.requirement'])
                    ->where('ref_academic_period_id', $academicPeriodId)
                    ->whereIn('unit_key', $unitKeys)
                    ->orderBy('id')
                    ->first();

                if ($matched instanceof YudisiumPeriodRequirement && $matched->items->isNotEmpty()) {
                    $resolved = $matched->items
                        ->sortBy(static fn (YudisiumPeriodRequirementItem $item): string => sprintf(
                            '%05d-%010d',
                            (int) $item->sort_order,
                            (int) $item->getKey(),
                        ))
                        ->map(static function (YudisiumPeriodRequirementItem $item): ?YudisiumRequirement {
                            $req = $item->requirement;
                            if (! $req instanceof YudisiumRequirement || ! $req->is_active) {
                                return null;
                            }

                            $req->setAttribute('pivot_requires_upload', (bool) $item->requires_upload);
                            $req->setAttribute('pivot_is_required', (bool) $item->is_required);

                            return $req;
                        })
                        ->filter()
                        ->values();

                    if ($resolved->isNotEmpty()) {
                        return $resolved;
                    }
                }
            }
        }

        return YudisiumRequirement::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * Resolve clean human-readable unit label from StudyProgramSettingService hierarchy.
     */
    public function resolveUnitLabel(string $unitKey): string
    {
        $normalized = trim($unitKey);
        $options = $this->studyProgramSettingService->buildUnitFilterOptions();

        if ($normalized !== '' && isset($options[$normalized])) {
            return ltrim((string) $options[$normalized], '— ');
        }

        if ($normalized === AcademicUnitSetting::UNIT_TYPE_UNIVERSITY) {
            $first = reset($options);

            return is_string($first) && $first !== '' ? ltrim($first, '— ') : 'Universitas';
        }

        if (str_starts_with($normalized, 'program:')) {
            $programId = (int) substr($normalized, strlen('program:'));
            $canonical = StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, $programId);
            if (isset($options[$canonical])) {
                return ltrim((string) $options[$canonical], '— ');
            }
        }

        if (str_starts_with($normalized, AcademicUnitSetting::UNIT_TYPE_FACULTY.':')) {
            $facultyId = (int) substr($normalized, strlen(AcademicUnitSetting::UNIT_TYPE_FACULTY.':'));
            $faculty = Faculty::query()->find($facultyId);
            if ($faculty instanceof Faculty) {
                return (string) $faculty->name;
            }
        }

        return $normalized !== '' ? $normalized : '-';
    }

    /**
     * Resolve default root University unit key (canonical StudyProgramSettingService key).
     */
    public function resolveDefaultUnitKey(): string
    {
        return $this->thesisProposalService->resolveDefaultUnitKey();
    }

    /**
     * Resolve unit filter keys matching a selected hierarchy node and all of its descendants.
     *
     * @return list<string>
     */
    public function resolveFilterUnitKeys(?string $unitKey): array
    {
        return $this->thesisProposalService->resolveStageRuleUnitKeys($unitKey);
    }

    /**
     * Build selectable active YudisiumRequirement options keyed by id for Table Repeater Select.
     *
     * @return array<int, string>
     */
    public function getActiveRequirementOptions(): array
    {
        if (! Schema::hasTable('yudisium_requirements')) {
            return [];
        }

        return YudisiumRequirement::query()
            ->where('is_active', true)
            ->orderByDesc('is_system_default')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Build requirement description lookup map keyed by yudisium_requirements.id.
     *
     * @return array<int, string>
     */
    public function getRequirementDescriptionsMap(): array
    {
        if (! Schema::hasTable('yudisium_requirements')) {
            return [];
        }

        return YudisiumRequirement::query()
            ->pluck('description', 'id')
            ->mapWithKeys(static fn (mixed $desc, mixed $id): array => [
                (int) $id => filled($desc) ? (string) $desc : '-',
            ])
            ->all();
    }

    /**
     * Build preview strings (first N items numbered "1. Name") and overflow metadata for List page column.
     *
     * @return array{preview: list<string>, total: int, has_more: bool}
     */
    public function formatPreviewItems(YudisiumPeriodRequirement $setting, int $limit = 5): array
    {
        $items = $setting->relationLoaded('items')
            ? $setting->items
            : $setting->items()->with('requirement')->get();

        $total = $items->count();
        $preview = [];

        foreach ($items->take($limit)->values() as $idx => $item) {
            $name = (string) ($item->requirement?->name ?? '-');
            $preview[] = sprintf('%d. %s', $idx + 1, $name);
        }

        return [
            'preview' => $preview,
            'total' => $total,
            'has_more' => $total > $limit,
        ];
    }

    /**
     * Build logic-free view-model for both the "Detail Syarat Yudisium {Unit}" modal
     * and the ViewYudisiumPeriodRequirement detail page.
     *
     * @return array{
     *     academic_period_name: string,
     *     unit_key: string,
     *     unit_label: string,
     *     is_parent_unit: bool,
     *     items: list<array{
     *         id: int,
     *         no: int,
     *         name: string,
     *         description: string,
     *         requires_upload: bool,
     *         is_required: bool
     *     }>
     * }
     */
    public function buildPeriodRequirementViewData(YudisiumPeriodRequirement $setting): array
    {
        $setting->loadMissing(['academicPeriod', 'items.requirement']);

        $rows = [];
        $no = 1;

        foreach ($setting->items as $item) {
            $rows[] = [
                'id' => (int) $item->getKey(),
                'no' => $no++,
                'name' => (string) ($item->requirement?->name ?? '-'),
                'description' => filled($item->requirement?->description)
                    ? (string) $item->requirement->description
                    : '-',
                'requires_upload' => (bool) $item->requires_upload,
                'is_required' => (bool) $item->is_required,
            ];
        }

        return [
            'academic_period_name' => (string) ($setting->academicPeriod?->name ?? '-'),
            'unit_key' => (string) $setting->unit_key,
            'unit_label' => (string) $setting->unit_label,
            'is_parent_unit' => $this->isHierarchicalParentUnit((string) $setting->unit_key),
            'items' => $rows,
        ];
    }
}
