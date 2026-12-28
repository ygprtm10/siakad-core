<?php

namespace App\Services\Academic;

use App\Models\Academic\Employee;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\StudentAffairs\StudentActivity;
use App\Models\StudentAffairs\StudentActivityDocumentType;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Models\StudentAffairs\StudentActivityLevel;
use App\Models\StudentAffairs\StudentActivityRank;
use App\Models\StudentAffairs\StudentActivitySupervisor;
use App\Models\StudentAffairs\StudentActivityType;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Reusable business, tree-ordering, bulk-validation, and 7-sheet Excel import/template service
 * for SIM Akademik Kemahasiswaan > Aktivitas:
 * - Jenis Aktivitas dan Prestasi (ms-jenisaktivitasmhs)
 * - Kelompok Aktivitas (list-kelompokaktivitasmhs)
 * - Aktivitas dan Prestasi (list-aktivitasmhs)
 */
class StudentActivityService
{
    public const SHEET_INPUT = 'Format Isian';

    public const SHEET_PERIODS = 'Daftar Periode';

    public const SHEET_TYPES = 'Daftar Jenis';

    public const SHEET_GROUPS = 'Daftar Kelompok';

    public const SHEET_DOCUMENT_TYPES = 'Daftar Dokumen Pendukung';

    public const SHEET_LEVELS = 'Daftar Tingkat Prestasi';

    public const SHEET_RANKS = 'Daftar Peringkat';

    /**
     * Exact 21-column headers for Sheet 1 (Format Isian) matching Template Aktivitas dan Prestasi.xlsx.
     *
     * @var list<string>
     */
    public const TEMPLATE_INPUT_HEADERS = [
        'NIM',
        'Periode Akademik (Lihat Daftar Periode)',
        'Jenis Aktivitas (Lihat Daftar Jenis)',
        'Kelompok Aktivitas (Lihat Daftar Kelompok)',
        'Nama Aktivitas',
        'Nama Aktivitas (En)',
        'Tingkat Prestasi (Lihat Daftar Tingkat Prestasi)',
        'Peringkat (Lihat Daftar Peringkat)',
        'Jenis Kegiatan (1=Akademik, 0=Non Akademik)',
        'Jabatan',
        'Lokasi Aktivitas',
        'Penyelenggara',
        'Tanggal Mulai (YYYY-MM-DD)',
        'Tanggal Akhir (YYYY-MM-DD)',
        'Jenis Dokumen Pendukung (Lihat Daftar Dokumen Pendukung)',
        'Nomor SK',
        'Tanggal SK (YYYY-MM-DD)',
        'Status Valid (0=Belum Divalidasi, 1=Valid, 2=Tidak Valid)',
        'Tampil di SKPI (1=Ya, 0=Tidak)',
        'Keterangan',
        'Link Dokumen Pendukung',
    ];

    /**
     * Localized validation status options.
     *
     * @return array<int, string>
     */
    public static function validationStatusOptions(): array
    {
        return [
            StudentActivity::VALIDATION_PENDING => __('student_activity.validation_statuses.0'),
            StudentActivity::VALIDATION_VALID => __('student_activity.validation_statuses.1'),
            StudentActivity::VALIDATION_INVALID => __('student_activity.validation_statuses.2'),
        ];
    }

    /**
     * Resolve localized validation status label.
     */
    public static function validationStatusLabel(int|string|null $status): string
    {
        $code = is_numeric($status) ? (int) $status : StudentActivity::VALIDATION_PENDING;
        $options = self::validationStatusOptions();

        return $options[$code] ?? $options[StudentActivity::VALIDATION_PENDING];
    }

    /**
     * Resolve Filament semantic badge color for a validation status.
     */
    public static function validationStatusColor(int|string|null $status): string
    {
        return match (is_numeric($status) ? (int) $status : StudentActivity::VALIDATION_PENDING) {
            StudentActivity::VALIDATION_VALID => 'success',
            StudentActivity::VALIDATION_INVALID => 'danger',
            default => 'gray',
        };
    }

    /**
     * Localized activity kind options (Akademik vs Non Akademik).
     *
     * @return array<int, string>
     */
    public static function activityKindOptions(): array
    {
        return [
            1 => __('student_activity.activity_kinds.1'),
            0 => __('student_activity.activity_kinds.0'),
        ];
    }

    /**
     * Resolve localized activity kind label.
     */
    public static function activityKindLabel(bool|int|string|null $isAcademic): string
    {
        $key = (bool) $isAcademic ? 1 : 0;

        return self::activityKindOptions()[$key];
    }

    /**
     * Activity type options keyed by code ('AK', 'K', 'PKM').
     *
     * @return array<string, string>
     */
    public function getActivityTypeOptions(): array
    {
        return StudentActivityType::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->pluck('name', 'code')
            ->all();
    }

    /**
     * Academic period options ordered newest first.
     *
     * @return array<int, string>
     */
    public function getAcademicPeriodOptions(): array
    {
        return AcademicPeriod::query()
            ->orderByDesc('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Resolve default active academic period ID (preferring '2026 Ganjil' / active period).
     */
    public function resolveDefaultAcademicPeriodId(): ?int
    {
        $active = AcademicPeriod::query()
            ->where('is_active', true)
            ->orderByDesc('code')
            ->first();

        if ($active instanceof AcademicPeriod) {
            return (int) $active->getKey();
        }

        $named = AcademicPeriod::query()
            ->where('name', '2026 Ganjil')
            ->orWhere('code', '20261')
            ->orderByDesc('code')
            ->first();

        if ($named instanceof AcademicPeriod) {
            return (int) $named->getKey();
        }

        $latest = AcademicPeriod::query()->orderByDesc('code')->first();

        return $latest instanceof AcademicPeriod ? (int) $latest->getKey() : null;
    }

    /**
     * Achievement level options (Tingkat Prestasi).
     *
     * @return array<int, string>
     */
    public function getLevelOptions(): array
    {
        return StudentActivityLevel::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Competition rank options (Peringkat).
     *
     * @return array<int, string>
     */
    public function getRankOptions(): array
    {
        return StudentActivityRank::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Supporting document type options (Jenis Dokumen Pendukung).
     *
     * @return array<int, string>
     */
    public function getDocumentTypeOptions(): array
    {
        return StudentActivityDocumentType::query()
            ->orderBy('sort_order')
            ->orderBy('code')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * Parent group options scoped to an activity type and excluding self/descendants.
     *
     * @return array<int, string>
     */
    public function getGroupParentOptions(?string $activityTypeCode = null, ?StudentActivityGroup $excludeGroup = null): array
    {
        $excludedIds = [];

        if ($excludeGroup instanceof StudentActivityGroup && $excludeGroup->exists) {
            $excludedIds = array_merge([(int) $excludeGroup->getKey()], $excludeGroup->getDescendantIds());
        }

        return StudentActivityGroup::query()
            ->when(
                filled($activityTypeCode),
                static fn (Builder $query): Builder => $query->where('activity_type_code', (string) $activityTypeCode),
            )
            ->when(
                $excludedIds !== [],
                static fn (Builder $query): Builder => $query->whereNotIn('id', $excludedIds),
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (StudentActivityGroup $group): array => [
                (int) $group->getKey() => $group->indented_name,
            ])
            ->all();
    }

    /**
     * Filter options for Kelompok Aktivitas dropdown on Aktivitas dan Prestasi list.
     *
     * @return array<int, string>
     */
    public function getGroupFilterOptions(): array
    {
        return StudentActivityGroup::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(static fn (StudentActivityGroup $group): array => [
                (int) $group->getKey() => $group->display_option_label,
            ])
            ->all();
    }

    /**
     * Searchable options for Jenis & Kelompok Aktivitas formatted as "[{typeCode}] {name} ({points} Poin)".
     *
     * @return array<int, string>
     */
    public function getGroupSelectOptions(?string $search = null, ?string $activityTypeCode = null): array
    {
        $query = StudentActivityGroup::query()
            ->where('is_active', true)
            ->when(
                filled($activityTypeCode),
                static fn (Builder $q): Builder => $q->where('activity_type_code', (string) $activityTypeCode),
            )
            ->orderBy('sort_order')
            ->orderBy('id');

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('name', 'like', $like)
                    ->orWhere('name_en', 'like', $like)
                    ->orWhere('activity_type_code', 'like', $like);
            });
        }

        return $query
            ->limit(80)
            ->get()
            ->mapWithKeys(static fn (StudentActivityGroup $group): array => [
                (int) $group->getKey() => $group->display_option_label,
            ])
            ->all();
    }

    /**
     * Resolve a single group option label by ID.
     */
    public function getGroupOptionLabel(mixed $groupId): ?string
    {
        if (! is_numeric($groupId) || (int) $groupId <= 0) {
            return null;
        }

        $group = StudentActivityGroup::query()->find((int) $groupId);

        return $group instanceof StudentActivityGroup ? $group->display_option_label : null;
    }

    /**
     * Resolve the activity_type_code for a given student_activity_group_id.
     */
    public function resolveActivityTypeCodeForGroup(mixed $groupId): ?string
    {
        if (! is_numeric($groupId) || (int) $groupId <= 0) {
            return null;
        }

        $code = StudentActivityGroup::query()
            ->whereKey((int) $groupId)
            ->value('activity_type_code');

        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Search students by NIM or full name.
     *
     * @return array<int, string>
     */
    public function searchStudentOptions(?string $search = null, int $limit = 40): array
    {
        $query = Student::query()
            ->withoutUnitScope()
            ->orderBy('nim');

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('nim', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query
            ->limit(max(1, $limit))
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => sprintf('%s - %s', $student->nim, $student->full_name),
            ])
            ->all();
    }

    /**
     * Resolve formatted student option label by ID.
     */
    public function getStudentOptionLabel(mixed $studentId): ?string
    {
        if (! is_numeric($studentId) || (int) $studentId <= 0) {
            return null;
        }

        $student = Student::query()->withoutUnitScope()->find((int) $studentId);

        return $student instanceof Student
            ? sprintf('%s - %s', $student->nim, $student->full_name)
            : null;
    }

    /**
     * Search lecturers/employees by NIP, NIDN, or full name.
     *
     * @return array<int, string>
     */
    public function searchLecturerOptions(?string $search = null, int $limit = 40): array
    {
        $query = Employee::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name');

        $term = is_string($search) ? trim($search) : '';
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(static function (Builder $inner) use ($like): void {
                $inner->where('nip', 'like', $like)
                    ->orWhere('nidn', 'like', $like)
                    ->orWhere('full_name', 'like', $like);
            });
        }

        return $query
            ->limit(max(1, $limit))
            ->get()
            ->mapWithKeys(fn (Employee $employee): array => [
                (int) $employee->getKey() => $this->formatEmployeeLabel($employee),
            ])
            ->all();
    }

    /**
     * Resolve formatted lecturer option label by ID.
     */
    public function getLecturerOptionLabel(mixed $employeeId): ?string
    {
        if (! is_numeric($employeeId) || (int) $employeeId <= 0) {
            return null;
        }

        $employee = Employee::query()->withoutUnitScope()->find((int) $employeeId);

        return $employee instanceof Employee ? $this->formatEmployeeLabel($employee) : null;
    }

    /**
     * Format employee label as "NIP - Full Name with Titles".
     */
    public function formatEmployeeLabel(Employee $employee): string
    {
        $identifier = filled($employee->nip)
            ? (string) $employee->nip
            : (filled($employee->nidn) ? (string) $employee->nidn : '');

        $name = (string) ($employee->full_name_with_titles ?: $employee->full_name);

        return $identifier !== '' ? sprintf('%s - %s', $identifier, $name) : $name;
    }

    /**
     * Perform depth-first traversal of student_activity_groups updating depth and sequential sort_order
     * so flat table queries render perfect parent-child tree ordering.
     */
    public function recalculateTreeOrder(): void
    {
        DB::transaction(static function (): void {
            $typeSortMap = StudentActivityType::query()
                ->orderBy('sort_order')
                ->orderBy('code')
                ->pluck('sort_order', 'code')
                ->all();

            $allGroups = StudentActivityGroup::query()
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($allGroups->isEmpty()) {
                return;
            }

            $byId = $allGroups->keyBy('id');
            $childrenMap = [];

            foreach ($allGroups as $group) {
                $parentKey = ($group->parent_id !== null && $byId->has($group->parent_id))
                    ? (int) $group->parent_id
                    : 0;
                $childrenMap[$parentKey][] = $group;
            }

            // Sort roots by activity type sort order first, then existing sort_order & id
            if (isset($childrenMap[0])) {
                usort($childrenMap[0], static function (StudentActivityGroup $a, StudentActivityGroup $b) use ($typeSortMap): int {
                    $typeCmp = ((int) ($typeSortMap[$a->activity_type_code] ?? 999))
                        <=> ((int) ($typeSortMap[$b->activity_type_code] ?? 999));

                    if ($typeCmp !== 0) {
                        return $typeCmp;
                    }

                    $orderCmp = ((int) $a->sort_order) <=> ((int) $b->sort_order);

                    return $orderCmp !== 0 ? $orderCmp : (((int) $a->getKey()) <=> ((int) $b->getKey()));
                });
            }

            // Sort each parent's children by existing sort_order & id
            foreach ($childrenMap as $parentKey => &$siblings) {
                if ($parentKey === 0) {
                    continue;
                }

                usort($siblings, static function (StudentActivityGroup $a, StudentActivityGroup $b): int {
                    $orderCmp = ((int) $a->sort_order) <=> ((int) $b->sort_order);

                    return $orderCmp !== 0 ? $orderCmp : (((int) $a->getKey()) <=> ((int) $b->getKey()));
                });
            }
            unset($siblings);

            $sequence = 1;
            $visited = [];

            $walk = static function (int $parentKey, int $depth) use (&$walk, &$childrenMap, &$sequence, &$visited): void {
                foreach ($childrenMap[$parentKey] ?? [] as $node) {
                    $id = (int) $node->getKey();
                    if (isset($visited[$id])) {
                        continue;
                    }

                    $visited[$id] = true;

                    if ((int) $node->depth !== $depth || (int) $node->sort_order !== $sequence) {
                        StudentActivityGroup::query()
                            ->whereKey($id)
                            ->update([
                                'depth' => $depth,
                                'sort_order' => $sequence,
                            ]);
                    }

                    $sequence++;
                    $walk($id, $depth + 1);
                }
            };

            $walk(0, 0);

            // Safety pass for any detached cycles
            foreach ($allGroups as $node) {
                $id = (int) $node->getKey();
                if (isset($visited[$id])) {
                    continue;
                }

                StudentActivityGroup::query()
                    ->whereKey($id)
                    ->update([
                        'parent_id' => null,
                        'depth' => 0,
                        'sort_order' => $sequence++,
                    ]);
            }
        });
    }

    /**
     * Swap a group with its previous ('up') or next ('down') sibling sharing the same
     * parent_id and activity_type_code, then recalculate tree order atomically.
     */
    public function moveGroupSibling(StudentActivityGroup $group, string $direction): bool
    {
        $normalizedDirection = strtolower(trim($direction));
        if (! in_array($normalizedDirection, ['up', 'down'], true)) {
            return false;
        }

        return DB::transaction(function () use ($group, $normalizedDirection): bool {
            $fresh = StudentActivityGroup::query()->lockForUpdate()->find($group->getKey());
            if (! $fresh instanceof StudentActivityGroup) {
                return false;
            }

            $siblingsQuery = StudentActivityGroup::query()
                ->where('activity_type_code', $fresh->activity_type_code)
                ->orderBy('sort_order')
                ->orderBy('id');

            if ($fresh->parent_id === null) {
                $siblingsQuery->whereNull('parent_id');
            } else {
                $siblingsQuery->where('parent_id', $fresh->parent_id);
            }

            $siblings = $siblingsQuery->lockForUpdate()->get()->values();
            $currentIndex = $siblings->search(
                static fn (StudentActivityGroup $item): bool => (int) $item->getKey() === (int) $fresh->getKey(),
            );

            if ($currentIndex === false) {
                return false;
            }

            $targetIndex = $normalizedDirection === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (! isset($siblings[$targetIndex])) {
                return false;
            }

            /** @var StudentActivityGroup $target */
            $target = $siblings[$targetIndex];

            $currentOrder = (int) $fresh->sort_order;
            $targetOrder = (int) $target->sort_order;

            // Ensure distinct sort orders when swapping
            if ($currentOrder === $targetOrder) {
                $targetOrder = $normalizedDirection === 'up' ? max(1, $currentOrder - 1) : $currentOrder + 1;
            }

            StudentActivityGroup::query()->whereKey($fresh->getKey())->update(['sort_order' => $targetOrder]);
            StudentActivityGroup::query()->whereKey($target->getKey())->update(['sort_order' => $currentOrder]);

            $this->recalculateTreeOrder();

            return true;
        });
    }

    /**
     * Create or update a StudentActivityGroup cleanly and recalculate tree depth/ordering.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveGroup(array $data, ?StudentActivityGroup $group = null): StudentActivityGroup
    {
        $activityTypeCode = trim((string) ($data['activity_type_code'] ?? ''));
        $parentId = is_numeric($data['parent_id'] ?? null) && (int) $data['parent_id'] > 0
            ? (int) $data['parent_id']
            : null;

        if ($parentId !== null) {
            $parent = StudentActivityGroup::query()->find($parentId);
            $excluded = $group instanceof StudentActivityGroup && $group->exists
                ? array_merge([(int) $group->getKey()], $group->getDescendantIds())
                : [];

            if (
                ! $parent instanceof StudentActivityGroup
                || $parent->activity_type_code !== $activityTypeCode
                || in_array($parentId, $excluded, true)
            ) {
                throw ValidationException::withMessages([
                    'parent_id' => __('student_activity.groups.validation.parent_invalid'),
                ]);
            }
        }

        $points = ($data['points'] ?? null) !== null && $data['points'] !== ''
            ? max(0, (int) $data['points'])
            : null;

        $payload = [
            'activity_type_code' => $activityTypeCode,
            'parent_id' => $parentId,
            'name' => trim((string) ($data['name'] ?? '')),
            'name_en' => filled($data['name_en'] ?? null) ? trim((string) $data['name_en']) : null,
            'points' => $points,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];

        return DB::transaction(function () use ($payload, $group): StudentActivityGroup {
            if ($group instanceof StudentActivityGroup && $group->exists) {
                $group->update($payload);
                $saved = $group;
            } else {
                $maxOrder = (int) StudentActivityGroup::query()->max('sort_order');
                $payload['sort_order'] = $maxOrder + 1;
                /** @var StudentActivityGroup $saved */
                $saved = StudentActivityGroup::query()->create($payload);
            }

            $this->recalculateTreeOrder();

            return $saved->fresh(['activityType', 'parent']) ?? $saved;
        });
    }

    /**
     * Delete a StudentActivityGroup while blocking cleanly if child sub-groups or linked student activities exist.
     */
    public function deleteGroup(StudentActivityGroup $group): void
    {
        if ($group->children()->exists()) {
            throw ValidationException::withMessages([
                'group' => __('student_activity.groups.validation.has_children'),
            ]);
        }

        if ($group->activities()->exists()) {
            throw ValidationException::withMessages([
                'group' => __('student_activity.groups.validation.has_activities'),
            ]);
        }

        DB::transaction(function () use ($group): void {
            $group->delete();
            $this->recalculateTreeOrder();
        });
    }

    /**
     * Persist a StudentActivity and sync its Penanggung Jawab supervisors inside DB::transaction.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $supervisorEmployeeIds
     */
    public function saveActivity(
        array $data,
        array $supervisorEmployeeIds,
        ?StudentActivity $activity = null,
        ?int $userId = null,
        ?string $userName = null,
    ): StudentActivity {
        $groupId = is_numeric($data['student_activity_group_id'] ?? null)
            ? (int) $data['student_activity_group_id']
            : 0;

        $group = $groupId > 0 ? StudentActivityGroup::query()->find($groupId) : null;
        if (! $group instanceof StudentActivityGroup) {
            throw ValidationException::withMessages([
                'student_activity_group_id' => __('student_activity.activities.validation.group_required'),
            ]);
        }

        $activityTypeCode = (string) $group->activity_type_code;
        $rankId = is_numeric($data['student_activity_rank_id'] ?? null) && (int) $data['student_activity_rank_id'] > 0
            ? (int) $data['student_activity_rank_id']
            : null;
        $organizer = filled($data['organizer'] ?? null) ? trim((string) $data['organizer']) : null;

        if ($activityTypeCode === StudentActivityType::CODE_COMPETITION) {
            $errors = [];

            if ($rankId === null) {
                $errors['student_activity_rank_id'] = __('student_activity.activities.validation.rank_required_for_competition');
            }

            if ($organizer === null) {
                $errors['organizer'] = __('student_activity.activities.validation.organizer_required_for_competition');
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        $startDate = $this->normalizeDateString($data['start_date'] ?? null);
        $endDate = $this->normalizeDateString($data['end_date'] ?? null);

        if ($startDate !== null && $endDate !== null && Carbon::parse($endDate)->lt(Carbon::parse($startDate))) {
            throw ValidationException::withMessages([
                'end_date' => __('student_activity.activities.validation.end_date_after_start'),
            ]);
        }

        $validationStatus = is_numeric($data['validation_status'] ?? null)
            ? (int) $data['validation_status']
            : StudentActivity::VALIDATION_PENDING;

        if (! in_array($validationStatus, [
            StudentActivity::VALIDATION_PENDING,
            StudentActivity::VALIDATION_VALID,
            StudentActivity::VALIDATION_INVALID,
        ], true)) {
            $validationStatus = StudentActivity::VALIDATION_PENDING;
        }

        $validatorUserId = $activity?->validator_user_id;
        $validatorName = $activity?->validator_name;
        $validatedAt = $activity?->validated_at;

        if ($validationStatus === StudentActivity::VALIDATION_VALID) {
            $statusChangedToValid = ! ($activity instanceof StudentActivity)
                || (int) $activity->validation_status !== StudentActivity::VALIDATION_VALID;

            if ($statusChangedToValid || blank($validatorName)) {
                $validatorUserId = $userId;
                $validatorName = $userName;
                $validatedAt = now();
            }
        } elseif ($validationStatus === StudentActivity::VALIDATION_PENDING) {
            $validatorUserId = null;
            $validatorName = null;
            $validatedAt = null;
        }

        $submittedAt = $this->normalizeDateString($data['submitted_at'] ?? null)
            ?? $activity?->submitted_at?->toDateString()
            ?? now()->toDateString();

        $payload = [
            'student_id' => (int) ($data['student_id'] ?? 0),
            'student_activity_group_id' => (int) $group->getKey(),
            'activity_type_code' => $activityTypeCode,
            'ref_academic_period_id' => (int) ($data['ref_academic_period_id'] ?? 0),
            'name' => trim((string) ($data['name'] ?? '')),
            'name_en' => filled($data['name_en'] ?? null) ? trim((string) $data['name_en']) : null,
            'student_activity_level_id' => (int) ($data['student_activity_level_id'] ?? 0),
            'student_activity_rank_id' => $rankId,
            'is_academic' => (bool) ($data['is_academic'] ?? true),
            'role_title' => filled($data['role_title'] ?? null) ? trim((string) $data['role_title']) : null,
            'location' => filled($data['location'] ?? null) ? trim((string) $data['location']) : null,
            'organizer' => $organizer,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'student_activity_document_type_id' => (int) ($data['student_activity_document_type_id'] ?? 0),
            'sk_number' => filled($data['sk_number'] ?? null) ? trim((string) $data['sk_number']) : null,
            'sk_date' => $this->normalizeDateString($data['sk_date'] ?? null),
            'document_file_path' => filled($data['document_file_path'] ?? null) ? trim((string) $data['document_file_path']) : null,
            'submitted_at' => $submittedAt,
            'points' => (int) ($group->points ?? 0),
            'validation_status' => $validationStatus,
            'show_in_skpi' => (bool) ($data['show_in_skpi'] ?? false),
            'validator_user_id' => $validatorUserId,
            'validator_name' => $validatorName,
            'validated_at' => $validatedAt,
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            'document_link' => filled($data['document_link'] ?? null) ? trim((string) $data['document_link']) : null,
        ];

        $normalizedEmployeeIds = $this->normalizeSupervisorIds($supervisorEmployeeIds);

        return DB::transaction(static function () use ($payload, $normalizedEmployeeIds, $activity): StudentActivity {
            if ($activity instanceof StudentActivity && $activity->exists) {
                $activity->update($payload);
                $saved = $activity;
            } else {
                /** @var StudentActivity $saved */
                $saved = StudentActivity::query()->create($payload);
            }

            $saved->supervisors()->delete();

            foreach ($normalizedEmployeeIds as $idx => $employeeId) {
                StudentActivitySupervisor::query()->create([
                    'student_activity_id' => (int) $saved->getKey(),
                    'employee_id' => $employeeId,
                    'sort_order' => $idx + 1,
                ]);
            }

            return $saved->fresh([
                'student',
                'group',
                'activityType',
                'academicPeriod',
                'level',
                'rank',
                'documentType',
                'validator',
                'supervisors.employee',
            ]) ?? $saved;
        });
    }

    /**
     * Delete a StudentActivity and its supervisors cleanly inside DB::transaction.
     */
    public function deleteActivity(StudentActivity $activity): void
    {
        DB::transaction(static function () use ($activity): void {
            $activity->supervisors()->delete();
            $activity->delete();
        });
    }

    /**
     * Bulk update validation status (Set Valid = 1, Set Belum Divalidasi = 0).
     *
     * @param  Collection<int, StudentActivity>  $activities
     */
    public function bulkSetValidation(Collection $activities, int $status, ?int $userId, ?string $userName): int
    {
        if ($activities->isEmpty()) {
            return 0;
        }

        return DB::transaction(static function () use ($activities, $status, $userId, $userName): int {
            $updated = 0;

            foreach ($activities as $activity) {
                if (! $activity instanceof StudentActivity) {
                    continue;
                }

                if ($status === StudentActivity::VALIDATION_VALID) {
                    $activity->update([
                        'validation_status' => StudentActivity::VALIDATION_VALID,
                        'validator_user_id' => $userId,
                        'validator_name' => $userName,
                        'validated_at' => now(),
                    ]);
                } else {
                    $activity->update([
                        'validation_status' => StudentActivity::VALIDATION_PENDING,
                        'validator_user_id' => null,
                        'validator_name' => null,
                        'validated_at' => null,
                    ]);
                }

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Bulk update SKPI visibility (Set Tampil di SKPI = true, Set Tidak Tampil di SKPI = false).
     *
     * @param  Collection<int, StudentActivity>  $activities
     */
    public function bulkSetSkpiVisibility(Collection $activities, bool $visible): int
    {
        if ($activities->isEmpty()) {
            return 0;
        }

        return DB::transaction(static function () use ($activities, $visible): int {
            $updated = 0;

            foreach ($activities as $activity) {
                if (! $activity instanceof StudentActivity) {
                    continue;
                }

                $activity->update([
                    'show_in_skpi' => $visible,
                ]);
                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Format date range string cleanly for the list table ("d M Y - d M Y").
     */
    public function formatDateRange(CarbonInterface|string|null $startDate, CarbonInterface|string|null $endDate): string
    {
        $start = AcademicPeriod::formatLocalizedDate($startDate) ?? '-';
        $end = AcademicPeriod::formatLocalizedDate($endDate) ?? '-';

        if ($start === $end) {
            return $start;
        }

        return sprintf('%s - %s', $start, $end);
    }

    /**
     * Generate the exact 7-sheet Excel template matching Template Aktivitas dan Prestasi.xlsx:
     * 1. Format Isian (21 exact columns)
     * 2. Daftar Periode
     * 3. Daftar Jenis
     * 4. Daftar Kelompok
     * 5. Daftar Dokumen Pendukung
     * 6. Daftar Tingkat Prestasi
     * 7. Daftar Peringkat
     */
    public function buildImportTemplateSpreadsheet(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        // Sheet 1: Format Isian (21 exact headers)
        $inputSheet = $spreadsheet->getActiveSheet();
        $inputSheet->setTitle(self::SHEET_INPUT);
        $this->populateSheetHeaders(
            $inputSheet,
            self::TEMPLATE_INPUT_HEADERS,
            [18, 28, 24, 30, 32, 30, 26, 22, 26, 20, 24, 28, 22, 22, 30, 22, 22, 28, 22, 28, 32],
        );
        $inputSheet->getStyle('A2:D500')->getNumberFormat()->setFormatCode('@');
        $inputSheet->getStyle('M2:N500')->getNumberFormat()->setFormatCode('@');
        $inputSheet->getStyle('P2:Q500')->getNumberFormat()->setFormatCode('@');

        // Sheet 2: Daftar Periode
        $periodSheet = $spreadsheet->createSheet();
        $periodSheet->setTitle(self::SHEET_PERIODS);
        $this->populateSheetHeaders($periodSheet, ['Periode', 'Nama Periode'], [18, 34]);
        $row = 2;
        foreach (AcademicPeriod::query()->orderByDesc('code')->get() as $period) {
            $periodSheet->setCellValueExplicit([1, $row], (string) $period->code, DataType::TYPE_STRING);
            $periodSheet->setCellValueExplicit([2, $row], (string) $period->name, DataType::TYPE_STRING);
            $this->applyRowBorders($periodSheet, $row, 2);
            $row++;
        }

        // Sheet 3: Daftar Jenis
        $typeSheet = $spreadsheet->createSheet();
        $typeSheet->setTitle(self::SHEET_TYPES);
        $this->populateSheetHeaders($typeSheet, ['ID Jenis', 'Nama Jenis'], [16, 36]);
        $row = 2;
        foreach (StudentActivityType::query()->orderBy('sort_order')->orderBy('code')->get() as $type) {
            $typeSheet->setCellValueExplicit([1, $row], (string) $type->code, DataType::TYPE_STRING);
            $typeSheet->setCellValueExplicit([2, $row], (string) $type->name, DataType::TYPE_STRING);
            $this->applyRowBorders($typeSheet, $row, 2);
            $row++;
        }

        // Sheet 4: Daftar Kelompok
        $groupSheet = $spreadsheet->createSheet();
        $groupSheet->setTitle(self::SHEET_GROUPS);
        $this->populateSheetHeaders($groupSheet, ['ID Kelompok', 'Nama Kelompok', 'Point', 'ID Jenis'], [16, 44, 12, 14]);
        $row = 2;
        foreach (StudentActivityGroup::query()->orderBy('sort_order')->orderBy('id')->get() as $group) {
            $groupSheet->setCellValueExplicit([1, $row], (string) $group->getKey(), DataType::TYPE_STRING);
            $groupSheet->setCellValueExplicit([2, $row], (string) $group->name, DataType::TYPE_STRING);
            $groupSheet->setCellValueExplicit([3, $row], (string) ($group->points ?? 0), DataType::TYPE_STRING);
            $groupSheet->setCellValueExplicit([4, $row], (string) $group->activity_type_code, DataType::TYPE_STRING);
            $this->applyRowBorders($groupSheet, $row, 4);
            $row++;
        }

        // Sheet 5: Daftar Dokumen Pendukung
        $docSheet = $spreadsheet->createSheet();
        $docSheet->setTitle(self::SHEET_DOCUMENT_TYPES);
        $this->populateSheetHeaders($docSheet, ['ID Dokumen Pendukung', 'Nama Dokumen Pendukung'], [24, 38]);
        $row = 2;
        foreach (StudentActivityDocumentType::query()->orderBy('sort_order')->orderBy('code')->get() as $docType) {
            $docSheet->setCellValueExplicit([1, $row], (string) $docType->code, DataType::TYPE_STRING);
            $docSheet->setCellValueExplicit([2, $row], (string) $docType->name, DataType::TYPE_STRING);
            $this->applyRowBorders($docSheet, $row, 2);
            $row++;
        }

        // Sheet 6: Daftar Tingkat Prestasi
        $levelSheet = $spreadsheet->createSheet();
        $levelSheet->setTitle(self::SHEET_LEVELS);
        $this->populateSheetHeaders($levelSheet, ['ID Tingkat Prestasi', 'Nama Tingkat Prestasi'], [22, 34]);
        $row = 2;
        foreach (StudentActivityLevel::query()->orderBy('sort_order')->orderBy('code')->get() as $level) {
            $levelSheet->setCellValueExplicit([1, $row], (string) $level->code, DataType::TYPE_STRING);
            $levelSheet->setCellValueExplicit([2, $row], (string) $level->name, DataType::TYPE_STRING);
            $this->applyRowBorders($levelSheet, $row, 2);
            $row++;
        }

        // Sheet 7: Daftar Peringkat
        $rankSheet = $spreadsheet->createSheet();
        $rankSheet->setTitle(self::SHEET_RANKS);
        $this->populateSheetHeaders($rankSheet, ['ID Peringkat', 'Nama Peringkat'], [18, 30]);
        $row = 2;
        foreach (StudentActivityRank::query()->orderBy('sort_order')->orderBy('code')->get() as $rank) {
            $rankSheet->setCellValueExplicit([1, $row], (string) $rank->code, DataType::TYPE_STRING);
            $rankSheet->setCellValueExplicit([2, $row], (string) $rank->name, DataType::TYPE_STRING);
            $this->applyRowBorders($rankSheet, $row, 2);
            $row++;
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Stream a PhpSpreadsheet workbook as a downloadable .xlsx file.
     */
    public function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(static function () use ($spreadsheet): void {
            try {
                (new Xlsx($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Parse Sheet 1 (Format Isian) from an uploaded .xlsx/.xls file inside DB::transaction
     * and persist valid StudentActivity rows.
     *
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function importFromExcel(string $absolutePath, ?int $userId = null, ?string $userName = null): array
    {
        if (! is_file($absolutePath)) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => []];
        }

        $spreadsheet = null;

        try {
            $spreadsheet = IOFactory::load($absolutePath);
            $sheet = $spreadsheet->getSheetByName(self::SHEET_INPUT) ?? $spreadsheet->getActiveSheet();
            $highestRow = $sheet->getHighestDataRow();

            if ($highestRow < 2) {
                return ['imported' => 0, 'skipped' => 0, 'errors' => []];
            }

            $studentsByNim = Student::query()
                ->withoutUnitScope()
                ->get()
                ->keyBy(static fn (Student $student): string => Str::lower(trim((string) $student->nim)));

            $periodsLookup = [];
            foreach (AcademicPeriod::query()->get() as $period) {
                $periodsLookup[Str::lower(trim((string) $period->code))] = $period;
                $periodsLookup[Str::lower(trim((string) $period->name))] = $period;
                $periodsLookup[(string) $period->getKey()] = $period;
            }

            $groupsById = [];
            $groupsByName = [];
            foreach (StudentActivityGroup::query()->get() as $group) {
                $groupsById[(string) $group->getKey()] = $group;
                $groupsByName[Str::lower(trim((string) $group->name))] = $group;
                $groupsByName[Str::lower(trim($group->display_option_label))] = $group;
            }

            $levelsLookup = [];
            foreach (StudentActivityLevel::query()->get() as $level) {
                $levelsLookup[Str::lower(trim((string) $level->code))] = $level;
                $levelsLookup[Str::lower(trim((string) $level->name))] = $level;
                $levelsLookup[(string) $level->getKey()] = $level;
            }

            $ranksLookup = [];
            foreach (StudentActivityRank::query()->get() as $rank) {
                $ranksLookup[Str::lower(trim((string) $rank->code))] = $rank;
                $ranksLookup[Str::lower(trim((string) $rank->name))] = $rank;
                $ranksLookup[(string) $rank->getKey()] = $rank;
            }

            $docTypesLookup = [];
            foreach (StudentActivityDocumentType::query()->get() as $docType) {
                $docTypesLookup[Str::lower(trim((string) $docType->code))] = $docType;
                $docTypesLookup[Str::lower(trim((string) $docType->name))] = $docType;
                $docTypesLookup[(string) $docType->getKey()] = $docType;
            }

            $parsedRows = [];

            for ($rowNum = 2; $rowNum <= $highestRow; $rowNum++) {
                $nim = trim((string) $sheet->getCell([1, $rowNum])->getFormattedValue());
                $periodRaw = trim((string) $sheet->getCell([2, $rowNum])->getFormattedValue());
                $typeRaw = trim((string) $sheet->getCell([3, $rowNum])->getFormattedValue());
                $groupRaw = trim((string) $sheet->getCell([4, $rowNum])->getFormattedValue());
                $name = trim((string) $sheet->getCell([5, $rowNum])->getFormattedValue());
                $nameEn = trim((string) $sheet->getCell([6, $rowNum])->getFormattedValue());
                $levelRaw = trim((string) $sheet->getCell([7, $rowNum])->getFormattedValue());
                $rankRaw = trim((string) $sheet->getCell([8, $rowNum])->getFormattedValue());
                $kindRaw = trim((string) $sheet->getCell([9, $rowNum])->getFormattedValue());
                $roleTitle = trim((string) $sheet->getCell([10, $rowNum])->getFormattedValue());
                $location = trim((string) $sheet->getCell([11, $rowNum])->getFormattedValue());
                $organizer = trim((string) $sheet->getCell([12, $rowNum])->getFormattedValue());
                $startDate = $this->parseExcelDateCell($sheet, 13, $rowNum);
                $endDate = $this->parseExcelDateCell($sheet, 14, $rowNum);
                $docTypeRaw = trim((string) $sheet->getCell([15, $rowNum])->getFormattedValue());
                $skNumber = trim((string) $sheet->getCell([16, $rowNum])->getFormattedValue());
                $skDate = $this->parseExcelDateCell($sheet, 17, $rowNum);
                $validRaw = trim((string) $sheet->getCell([18, $rowNum])->getFormattedValue());
                $skpiRaw = trim((string) $sheet->getCell([19, $rowNum])->getFormattedValue());
                $notes = trim((string) $sheet->getCell([20, $rowNum])->getFormattedValue());
                $documentLink = trim((string) $sheet->getCell([21, $rowNum])->getFormattedValue());

                if (
                    $nim === ''
                    && $periodRaw === ''
                    && $typeRaw === ''
                    && $groupRaw === ''
                    && $name === ''
                ) {
                    continue;
                }

                $parsedRows[] = [
                    'row_num' => $rowNum,
                    'nim' => $nim,
                    'period' => $periodRaw,
                    'type' => $typeRaw,
                    'group' => $groupRaw,
                    'name' => $name,
                    'name_en' => $nameEn,
                    'level' => $levelRaw,
                    'rank' => $rankRaw,
                    'kind' => $kindRaw,
                    'role_title' => $roleTitle,
                    'location' => $location,
                    'organizer' => $organizer,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'doc_type' => $docTypeRaw,
                    'sk_number' => $skNumber,
                    'sk_date' => $skDate,
                    'valid' => $validRaw,
                    'skpi' => $skpiRaw,
                    'notes' => $notes,
                    'document_link' => $documentLink,
                ];
            }

            return DB::transaction(function () use (
                $parsedRows,
                $studentsByNim,
                $periodsLookup,
                $groupsById,
                $groupsByName,
                $levelsLookup,
                $ranksLookup,
                $docTypesLookup,
                $userId,
                $userName,
            ): array {
                $imported = 0;
                $skipped = 0;
                $errors = [];

                foreach ($parsedRows as $row) {
                    $student = $studentsByNim->get(Str::lower($row['nim']));
                    $period = $periodsLookup[Str::lower($row['period'])] ?? null;
                    $group = $groupsById[$row['group']] ?? ($groupsByName[Str::lower($row['group'])] ?? null);
                    $level = $levelsLookup[Str::lower($row['level'])] ?? null;
                    $docType = $docTypesLookup[Str::lower($row['doc_type'])] ?? null;
                    $rank = $row['rank'] !== '' ? ($ranksLookup[Str::lower($row['rank'])] ?? null) : null;

                    if (
                        ! $student instanceof Student
                        || ! $period instanceof AcademicPeriod
                        || ! $group instanceof StudentActivityGroup
                        || ! $level instanceof StudentActivityLevel
                        || ! $docType instanceof StudentActivityDocumentType
                        || $row['name'] === ''
                        || $row['start_date'] === null
                        || $row['end_date'] === null
                    ) {
                        $skipped++;
                        $errors[] = __('student_activity.activities.validation.import_row_missing_required', [
                            'row' => $row['row_num'],
                        ]);

                        continue;
                    }

                    if (
                        $group->activity_type_code === StudentActivityType::CODE_COMPETITION
                        && (! $rank instanceof StudentActivityRank || $row['organizer'] === '')
                    ) {
                        $skipped++;
                        $errors[] = __('student_activity.activities.validation.import_row_competition_required', [
                            'row' => $row['row_num'],
                        ]);

                        continue;
                    }

                    $isAcademic = $this->parseBooleanFlag($row['kind'], default: true, falseTokens: ['0', 'non akademik', 'non-akademik', 'non-academic', 'no', 'tidak', 'false']);
                    $showInSkpi = $this->parseBooleanFlag($row['skpi'], default: false, falseTokens: ['0', 'tidak', 'no', 'false', '']);
                    $validationStatus = $this->parseValidationStatus($row['valid']);

                    try {
                        $this->saveActivity(
                            [
                                'student_id' => (int) $student->getKey(),
                                'student_activity_group_id' => (int) $group->getKey(),
                                'ref_academic_period_id' => (int) $period->getKey(),
                                'name' => Str::limit($row['name'], 255, ''),
                                'name_en' => $row['name_en'] !== '' ? Str::limit($row['name_en'], 255, '') : null,
                                'student_activity_level_id' => (int) $level->getKey(),
                                'student_activity_rank_id' => $rank instanceof StudentActivityRank ? (int) $rank->getKey() : null,
                                'is_academic' => $isAcademic,
                                'role_title' => $row['role_title'] !== '' ? Str::limit($row['role_title'], 150, '') : null,
                                'location' => $row['location'] !== '' ? Str::limit($row['location'], 255, '') : null,
                                'organizer' => $row['organizer'] !== '' ? $row['organizer'] : null,
                                'start_date' => $row['start_date'],
                                'end_date' => $row['end_date'],
                                'student_activity_document_type_id' => (int) $docType->getKey(),
                                'sk_number' => $row['sk_number'] !== '' ? Str::limit($row['sk_number'], 120, '') : null,
                                'sk_date' => $row['sk_date'],
                                'validation_status' => $validationStatus,
                                'show_in_skpi' => $showInSkpi,
                                'notes' => $row['notes'] !== '' ? $row['notes'] : null,
                                'document_link' => $row['document_link'] !== '' ? Str::limit($row['document_link'], 500, '') : null,
                            ],
                            [],
                            null,
                            $userId,
                            $userName,
                        );
                        $imported++;
                    } catch (ValidationException $exception) {
                        $skipped++;
                        $firstError = collect($exception->errors())->flatten()->first();
                        $errors[] = sprintf('Baris %d: %s', $row['row_num'], is_string($firstError) ? $firstError : 'Invalid row.');
                    }
                }

                return [
                    'imported' => $imported,
                    'skipped' => $skipped,
                    'errors' => $errors,
                ];
            });
        } finally {
            $spreadsheet?->disconnectWorksheets();
        }
    }

    /**
     * Normalize supervisor repeater rows or flat employee IDs into unique positive integer IDs.
     *
     * @param  array<int, mixed>  $rawSupervisors
     * @return list<int>
     */
    public function normalizeSupervisorIds(array $rawSupervisors): array
    {
        $ids = [];

        foreach ($rawSupervisors as $item) {
            $employeeId = is_array($item) ? ($item['employee_id'] ?? null) : $item;

            if (is_numeric($employeeId) && (int) $employeeId > 0) {
                $ids[] = (int) $employeeId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Normalize a date input into a Y-m-d string or null.
     */
    public function normalizeDateString(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $trimmed);
                if ($parsed !== false) {
                    return $parsed->toDateString();
                }
            } catch (Throwable) {
                // Continue trying supported formats
            }
        }

        try {
            return Carbon::parse($trimmed)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Populate styled Excel header cells with column widths.
     *
     * @param  list<string>  $headers
     * @param  list<int>  $widths
     */
    public function populateSheetHeaders(Worksheet $sheet, array $headers, array $widths): void
    {
        foreach ($headers as $idx => $header) {
            $col = $idx + 1;
            $sheet->setCellValueExplicit([$col, 1], $header, DataType::TYPE_STRING);
            $colLetter = Coordinate::stringFromColumnIndex($col);
            $sheet->getColumnDimension($colLetter)->setWidth($widths[$idx] ?? 22);
        }

        $lastCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '1F2937']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'E6F2F8'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);
    }

    /**
     * Apply thin borders to a worksheet row.
     */
    public function applyRowBorders(Worksheet $sheet, int $row, int $columnCount): void
    {
        $lastCol = Coordinate::stringFromColumnIndex($columnCount);
        $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E2E8F0'],
                ],
            ],
        ]);
    }

    /**
     * Parse an Excel date cell supporting Excel numeric serials and formatted strings.
     */
    public function parseExcelDateCell(Worksheet $sheet, int $column, int $row): ?string
    {
        $cell = $sheet->getCell([$column, $row]);
        $raw = $cell->getValue();

        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw))->toDateString();
            } catch (Throwable) {
                return null;
            }
        }

        return $this->normalizeDateString((string) $cell->getFormattedValue());
    }

    /**
     * Parse a boolean flag from Excel text/number cells.
     *
     * @param  list<string>  $falseTokens
     */
    public function parseBooleanFlag(string $raw, bool $default, array $falseTokens): bool
    {
        $normalized = Str::lower(trim($raw));

        if ($normalized === '') {
            return $default;
        }

        if (in_array($normalized, $falseTokens, true)) {
            return false;
        }

        return in_array($normalized, ['1', 'ya', 'yes', 'true', 'akademik', 'academic'], true)
            ? true
            : $default;
    }

    /**
     * Build view-ready student summary and ordered activity list for Validasi Aktivitas
     * (zero @php logic needed in Blade).
     *
     * @return array{
     *     has_student: bool,
     *     student_id: int|null,
     *     student_label: string,
     *     study_program_name: string,
     *     faculty_name: string,
     *     entry_period_label: string,
     *     semester_number: int|string,
     *     ipk_formatted: string,
     *     total_points: int,
     *     total_valid_points: int,
     *     summary_left: list<array{label: string, value: string, highlight?: bool}>,
     *     summary_right: list<array{label: string, value: string, highlight?: bool}>,
     *     activities: list<array<string, mixed>>,
     * }
     */
    public function buildStudentValidationSummary(int $studentId): array
    {
        $student = Student::query()
            ->withoutUnitScope()
            ->with([
                'studyProgram.faculty',
                'entryPeriod',
                'semesterStatuses.academicPeriod',
            ])
            ->find($studentId);

        if (! $student instanceof Student) {
            return $this->emptyStudentValidationSummary();
        }

        $activities = StudentActivity::query()
            ->where('student_id', $student->getKey())
            ->with([
                'academicPeriod',
                'activityType',
                'group',
                'documentType',
            ])
            ->orderByDesc('ref_academic_period_id')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        $totalPoints = 0;
        $totalValidPoints = 0;
        $rows = [];

        foreach ($activities->values() as $idx => $activity) {
            $points = (int) $activity->points;
            $status = (int) $activity->validation_status;

            $totalPoints += $points;
            if ($status === StudentActivity::VALIDATION_VALID) {
                $totalValidPoints += $points;
            }

            $fileUrl = filled($activity->document_file_path)
                ? Storage::disk('public')->url((string) $activity->document_file_path)
                : null;
            $fileName = filled($activity->document_file_path)
                ? basename((string) $activity->document_file_path)
                : null;
            $externalLink = filled($activity->document_link)
                ? (string) $activity->document_link
                : null;

            $rows[] = [
                'id' => (int) $activity->getKey(),
                'no' => $idx + 1,
                'period_name' => (string) ($activity->academicPeriod?->name ?? '-'),
                'type_and_group_label' => (string) ($activity->group?->display_option_label
                    ?? $activity->activityType?->name
                    ?? $activity->activity_type_code),
                'name' => (string) $activity->name,
                'date_range' => $this->formatDateRange($activity->start_date, $activity->end_date),
                'points' => $points,
                'file_url' => $fileUrl,
                'file_name' => $fileName,
                'external_link' => $externalLink,
                'document_type_name' => (string) ($activity->documentType?->name ?? ''),
                'validation_status' => $status,
                'show_in_skpi' => (bool) $activity->show_in_skpi,
                'notes' => (string) ($activity->notes ?? ''),
                'validator_name' => (string) ($activity->validator_name ?? ''),
            ];
        }

        $latestStatus = $student->resolveLatestSemesterStatus();
        $semesterNumber = (int) ($latestStatus?->semester_number ?? $student->current_semester ?? 1);
        $ipkRaw = (float) ($latestStatus?->gpa ?? $student->gpa ?? 0.0);
        $ipkFormatted = number_format($ipkRaw, 2, ',', '.');

        $studentLabel = sprintf('%s - %s', (string) $student->nim, (string) $student->full_name);
        $studyProgramName = (string) ($student->studyProgram?->name ?? '-');
        $facultyName = (string) ($student->studyProgram?->faculty?->name ?? '-');
        $entryPeriodLabel = (string) ($student->entryPeriod?->name ?? ($student->entry_period_code ?: '-'));

        return [
            'has_student' => true,
            'student_id' => (int) $student->getKey(),
            'student_label' => $studentLabel,
            'study_program_name' => $studyProgramName,
            'faculty_name' => $facultyName,
            'entry_period_label' => $entryPeriodLabel,
            'semester_number' => $semesterNumber,
            'ipk_formatted' => $ipkFormatted,
            'total_points' => $totalPoints,
            'total_valid_points' => $totalValidPoints,
            'summary_left' => [
                ['label' => __('student_activity.validation_page.summary.name'), 'value' => $studentLabel],
                ['label' => __('student_activity.validation_page.summary.study_program'), 'value' => $studyProgramName],
                ['label' => __('student_activity.validation_page.summary.semester'), 'value' => (string) $semesterNumber],
                ['label' => __('student_activity.validation_page.summary.total_points'), 'value' => (string) $totalPoints, 'highlight' => true],
            ],
            'summary_right' => [
                ['label' => __('student_activity.validation_page.summary.faculty'), 'value' => $facultyName],
                ['label' => __('student_activity.validation_page.summary.entry_period'), 'value' => $entryPeriodLabel],
                ['label' => __('student_activity.validation_page.summary.ipk'), 'value' => $ipkFormatted],
                ['label' => __('student_activity.validation_page.summary.total_valid_points'), 'value' => (string) $totalValidPoints, 'highlight' => true],
            ],
            'activities' => $rows,
        ];
    }

    /**
     * Build an empty placeholder student validation summary payload.
     *
     * @return array<string, mixed>
     */
    public function emptyStudentValidationSummary(): array
    {
        return [
            'has_student' => false,
            'student_id' => null,
            'student_label' => '-',
            'study_program_name' => '-',
            'faculty_name' => '-',
            'entry_period_label' => '-',
            'semester_number' => '-',
            'ipk_formatted' => '-',
            'total_points' => 0,
            'total_valid_points' => 0,
            'summary_left' => [
                ['label' => __('student_activity.validation_page.summary.name'), 'value' => '-'],
                ['label' => __('student_activity.validation_page.summary.study_program'), 'value' => '-'],
                ['label' => __('student_activity.validation_page.summary.semester'), 'value' => '-'],
                ['label' => __('student_activity.validation_page.summary.total_points'), 'value' => '0', 'highlight' => true],
            ],
            'summary_right' => [
                ['label' => __('student_activity.validation_page.summary.faculty'), 'value' => '-'],
                ['label' => __('student_activity.validation_page.summary.entry_period'), 'value' => '-'],
                ['label' => __('student_activity.validation_page.summary.ipk'), 'value' => '-'],
                ['label' => __('student_activity.validation_page.summary.total_valid_points'), 'value' => '0', 'highlight' => true],
            ],
            'activities' => [],
        ];
    }

    /**
     * Persist inline validation status, SKPI flag, and notes for all activities belonging to a student
     * inside a single DB::transaction, stamping or clearing validator metadata accurately.
     *
     * @param  array<int|string, array<string, mixed>>  $rows
     */
    public function saveStudentActivitiesValidation(
        int $studentId,
        array $rows,
        ?int $userId,
        ?string $userName,
    ): int {
        if ($studentId <= 0 || $rows === []) {
            return 0;
        }

        return DB::transaction(static function () use ($studentId, $rows, $userId, $userName): int {
            $activities = StudentActivity::query()
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($activities->isEmpty()) {
                return 0;
            }

            $updated = 0;

            foreach ($rows as $activityId => $rowData) {
                if (! is_numeric($activityId) || ! is_array($rowData)) {
                    continue;
                }

                /** @var StudentActivity|null $activity */
                $activity = $activities->get((int) $activityId);
                if (! $activity instanceof StudentActivity) {
                    continue;
                }

                $status = is_numeric($rowData['validation_status'] ?? null)
                    ? (int) $rowData['validation_status']
                    : StudentActivity::VALIDATION_PENDING;

                if (! in_array($status, [
                    StudentActivity::VALIDATION_PENDING,
                    StudentActivity::VALIDATION_VALID,
                    StudentActivity::VALIDATION_INVALID,
                ], true)) {
                    $status = StudentActivity::VALIDATION_PENDING;
                }

                $showInSkpi = (bool) ($rowData['show_in_skpi'] ?? false);
                $notes = filled($rowData['notes'] ?? null) ? trim((string) $rowData['notes']) : null;

                $validatorUserId = $activity->validator_user_id;
                $validatorName = $activity->validator_name;
                $validatedAt = $activity->validated_at;

                if ($status === StudentActivity::VALIDATION_PENDING) {
                    $validatorUserId = null;
                    $validatorName = null;
                    $validatedAt = null;
                } else {
                    $statusChanged = (int) $activity->validation_status !== $status;
                    if ($statusChanged || blank($validatorName) || $validatedAt === null) {
                        $validatorUserId = $userId;
                        $validatorName = $userName;
                        $validatedAt = now();
                    }
                }

                $activity->update([
                    'validation_status' => $status,
                    'show_in_skpi' => $showInSkpi,
                    'notes' => $notes,
                    'validator_user_id' => $validatorUserId,
                    'validator_name' => $validatorName,
                    'validated_at' => $validatedAt,
                ]);

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Resolve next sort_order value for StudentActivityRank.
     */
    public function nextRankSortOrder(): int
    {
        return ((int) StudentActivityRank::query()->max('sort_order')) + 1;
    }

    /**
     * Delete a StudentActivityRank while strictly protecting system default ranks (1, 2, 3).
     */
    public function deleteRank(StudentActivityRank $rank): void
    {
        if ((bool) $rank->is_system_default) {
            throw ValidationException::withMessages([
                'rank' => __('student_activity.ranks.validation.system_default_protected'),
            ]);
        }

        DB::transaction(static function () use ($rank): void {
            $rank->delete();
        });
    }

    /**
     * Resolve next sort_order value for StudentActivityDocumentType.
     */
    public function nextDocumentTypeSortOrder(): int
    {
        return ((int) StudentActivityDocumentType::query()->max('sort_order')) + 1;
    }

    /**
     * Generate a clean unique code (max 20 chars) for a newly created StudentActivityDocumentType.
     */
    public function generateNextDocumentTypeCode(string $name): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $prefix = '';

        foreach ($words as $word) {
            $prefix .= Str::upper(Str::substr($word, 0, 1));
            if (strlen($prefix) >= 6) {
                break;
            }
        }

        if ($prefix === '') {
            $prefix = 'DOC';
        }

        $candidate = Str::substr($prefix, 0, 14);
        if (! StudentActivityDocumentType::query()->where('code', $candidate)->exists()) {
            return $candidate;
        }

        $counter = 1;
        do {
            $candidate = Str::substr($prefix, 0, 14).str_pad((string) $counter, 2, '0', STR_PAD_LEFT);
            $counter++;
        } while (StudentActivityDocumentType::query()->where('code', $candidate)->exists());

        return $candidate;
    }

    /**
     * Delete a StudentActivityDocumentType while blocking deletion if referenced by student_activities.
     */
    public function deleteDocumentType(StudentActivityDocumentType $documentType): void
    {
        if ($documentType->activities()->exists()) {
            throw ValidationException::withMessages([
                'document_type' => __('student_activity.document_types.validation.in_use'),
            ]);
        }

        DB::transaction(static function () use ($documentType): void {
            $documentType->delete();
        });
    }

    /**
     * Parse validation status from Excel text/number cells (0, 1, 2).
     */
    public function parseValidationStatus(string $raw): int
    {
        $normalized = Str::lower(trim($raw));

        return match ($normalized) {
            '1', 'valid' => StudentActivity::VALIDATION_VALID,
            '2', 'tidak valid', 'invalid' => StudentActivity::VALIDATION_INVALID,
            default => StudentActivity::VALIDATION_PENDING,
        };
    }
}
