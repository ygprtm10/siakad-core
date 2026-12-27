<?php

namespace App\Services\Academic;

use App\Models\Academic\UniversityProfile;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business & view-model service for SIM Akademik
 * Perkuliahan > Data Yudisium > Periode Yudisium (ms-periodewisuda).
 *
 * All helper methods are public for reuse across resources, pages, modals, and services.
 */
class YudisiumPeriodService
{
    public function __construct(
        public readonly StudyProgramSettingService $studyProgramSettingService,
        public readonly YudisiumService $yudisiumService,
    ) {}

    /**
     * Canonical status options for YudisiumPeriod.
     *
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            YudisiumPeriod::STATUS_PUBLISHED => __('yudisium.periods.statuses.published'),
            YudisiumPeriod::STATUS_DRAFT => __('yudisium.periods.statuses.draft'),
        ];
    }

    /**
     * Resolve localized display label for a period status value.
     */
    public static function statusLabel(?string $status): string
    {
        $options = self::statusOptions();

        if ($status === null || $status === '') {
            return $options[YudisiumPeriod::STATUS_PUBLISHED];
        }

        return $options[$status] ?? ucfirst($status);
    }

    /**
     * Resolve Filament semantic badge color for a period status value.
     */
    public static function statusColor(?string $status): string
    {
        return $status === YudisiumPeriod::STATUS_DRAFT ? 'gray' : 'success';
    }

    /**
     * Build the hierarchical University -> Faculty -> Study Program tree used in Create/Edit forms.
     *
     * @return array{
     *     university_name: string,
     *     all_program_ids: list<int>,
     *     faculties: list<array{
     *         id: int,
     *         name: string,
     *         program_ids: list<int>,
     *         programs: list<array{id: int, label: string}>
     *     }>
     * }
     */
    public function buildFacultyProgramTree(): array
    {
        $universityName = (string) (
            UniversityProfile::query()->value('name')
            ?? $this->yudisiumService->resolveUnitLabel($this->yudisiumService->resolveDefaultUnitKey())
        );

        $faculties = Faculty::query()
            ->with([
                'studyPrograms' => static fn ($query) => $query
                    ->withoutUnitScope()
                    ->orderBy('degree_level')
                    ->orderBy('name'),
            ])
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        $allProgramIds = [];
        $facultyNodes = [];

        foreach ($faculties as $faculty) {
            $programNodes = [];
            $facultyProgramIds = [];

            foreach ($faculty->studyPrograms as $program) {
                if (! $program instanceof StudyProgram) {
                    continue;
                }

                $programId = (int) $program->getKey();
                $allProgramIds[] = $programId;
                $facultyProgramIds[] = $programId;

                $programNodes[] = [
                    'id' => $programId,
                    'label' => $program->formatted_name,
                ];
            }

            if ($programNodes === []) {
                continue;
            }

            $facultyNodes[] = [
                'id' => (int) $faculty->getKey(),
                'name' => (string) $faculty->name,
                'program_ids' => $facultyProgramIds,
                'programs' => $programNodes,
            ];
        }

        return [
            'university_name' => $universityName,
            'all_program_ids' => $allProgramIds,
            'faculties' => $facultyNodes,
        ];
    }

    /**
     * Enrich the University -> Faculty -> Study Program tree with live checked/locked state
     * so Blade renders cleanly with zero @php directives.
     *
     * @param  list<int>  $selectedProgramIds
     * @param  list<int>  $lockedProgramIds
     * @return array{
     *     university_name: string,
     *     all_checked: bool,
     *     all_locked: bool,
     *     total_selected: int,
     *     total_programs: int,
     *     faculties: list<array{
     *         id: int,
     *         name: string,
     *         all_checked: bool,
     *         all_locked: bool,
     *         programs: list<array{id: int, label: string, checked: bool, locked: bool}>
     *     }>
     * }
     */
    public function buildInteractiveProgramTree(array $selectedProgramIds, array $lockedProgramIds = []): array
    {
        $tree = $this->buildFacultyProgramTree();
        $lockedLookup = array_flip($lockedProgramIds);
        $effectiveSelected = array_values(array_unique(array_merge($selectedProgramIds, $lockedProgramIds)));
        $selectedLookup = array_flip($effectiveSelected);

        $facultiesView = [];
        $allChecked = $tree['all_program_ids'] !== [];
        $allLocked = $tree['all_program_ids'] !== [];

        foreach ($tree['faculties'] as $faculty) {
            $facultyAllChecked = true;
            $facultyAllLocked = true;
            $programsView = [];

            foreach ($faculty['programs'] as $program) {
                $id = (int) $program['id'];
                $isLocked = isset($lockedLookup[$id]);
                $isChecked = $isLocked || isset($selectedLookup[$id]);

                if (! $isChecked) {
                    $facultyAllChecked = false;
                    $allChecked = false;
                }

                if (! $isLocked) {
                    $facultyAllLocked = false;
                    $allLocked = false;
                }

                $programsView[] = [
                    'id' => $id,
                    'label' => $program['label'],
                    'checked' => $isChecked,
                    'locked' => $isLocked,
                ];
            }

            $facultiesView[] = [
                'id' => (int) $faculty['id'],
                'name' => (string) $faculty['name'],
                'all_checked' => $facultyAllChecked,
                'all_locked' => $facultyAllLocked,
                'programs' => $programsView,
            ];
        }

        return [
            'university_name' => $tree['university_name'],
            'all_checked' => $allChecked,
            'all_locked' => $allLocked,
            'total_selected' => count(array_intersect($tree['all_program_ids'], $effectiveSelected)),
            'total_programs' => count($tree['all_program_ids']),
            'faculties' => $facultiesView,
        ];
    }

    /**
     * Build attached study programs grouped by Faculty for both the Lihat Semua modal
     * and the ViewYudisiumPeriod detail page.
     *
     * @return list<array{
     *     faculty_id: int,
     *     faculty_name: string,
     *     programs: list<array{id: int, label: string}>
     * }>
     */
    public function buildGroupedStudyProgramsForDisplay(YudisiumPeriod $period): array
    {
        if (! Schema::hasTable('yudisium_period_study_programs')) {
            return [];
        }

        $attachedIds = $period->relationLoaded('studyPrograms')
            ? $period->studyPrograms
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all()
            : $period->studyPrograms()
                ->withoutUnitScope()
                ->pluck('ref_study_programs.id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

        if ($attachedIds === []) {
            return [];
        }

        $attachedLookup = array_flip($attachedIds);
        $tree = $this->buildFacultyProgramTree();
        $groups = [];

        foreach ($tree['faculties'] as $faculty) {
            $matchedPrograms = array_values(array_filter(
                $faculty['programs'],
                static fn (array $program): bool => isset($attachedLookup[(int) $program['id']]),
            ));

            if ($matchedPrograms === []) {
                continue;
            }

            $groups[] = [
                'faculty_id' => (int) $faculty['id'],
                'faculty_name' => (string) $faculty['name'],
                'programs' => $matchedPrograms,
            ];
        }

        return $groups;
    }

    /**
     * Format numbered preview strings (1. S1 - ..., ..., 5. S1 - ...) for the list table column.
     *
     * @return array{preview: list<string>, total_count: int}
     */
    public function formatStudyProgramPreview(YudisiumPeriod $period, int $limit = 5): array
    {
        $groups = $this->buildGroupedStudyProgramsForDisplay($period);
        $labels = [];

        foreach ($groups as $group) {
            foreach ($group['programs'] as $program) {
                $labels[] = $program['label'];
            }
        }

        $preview = [];
        foreach (array_slice($labels, 0, max(1, $limit)) as $index => $label) {
            $preview[] = sprintf('%d. %s', $index + 1, $label);
        }

        return [
            'preview' => $preview,
            'total_count' => count($labels),
        ];
    }

    /**
     * Format registration date range in Indonesian/localized full-month format,
     * e.g. "19 Oktober 2026 - 15 Januari 2027".
     */
    public function formatRegistrationDateRange(YudisiumPeriod $period): string
    {
        $start = AcademicPeriod::formatLocalizedDate($period->registration_start_date, fullMonth: true) ?? '-';
        $end = AcademicPeriod::formatLocalizedDate($period->registration_end_date, fullMonth: true) ?? '-';

        return sprintf('%s - %s', $start, $end);
    }

    /**
     * Return distinct academic_students.study_program_id values that already have >= 1
     * YudisiumApplication registered under the given yudisium period.
     *
     * @return list<int>
     */
    public function getLockedStudyProgramIds(YudisiumPeriod $period): array
    {
        if (! Schema::hasTable('yudisium_applications')) {
            return [];
        }

        return YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->where('yudisium_applications.yudisium_period_id', (int) $period->getKey())
            ->whereNotNull('academic_students.study_program_id')
            ->distinct()
            ->pluck('academic_students.study_program_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Determine whether this yudisium period already has any registered participants/applications.
     */
    public function hasParticipants(YudisiumPeriod $period): bool
    {
        if (! Schema::hasTable('yudisium_applications')) {
            return false;
        }

        if ($period->getAttribute('applications_count') !== null) {
            return (int) $period->getAttribute('applications_count') > 0;
        }

        return $period->applications()->exists();
    }

    /**
     * Build logic-free ViewModel payload for ViewYudisiumPeriod.
     *
     * @return array<string, mixed>
     */
    public function buildViewDetailData(YudisiumPeriod $period): array
    {
        $period->loadMissing(['academicPeriod', 'studyPrograms.faculty']);

        $status = (string) ($period->status ?: YudisiumPeriod::STATUS_PUBLISHED);

        return [
            'id' => (int) $period->getKey(),
            'has_participants' => $this->hasParticipants($period),
            'academic_period_name' => (string) ($period->academicPeriod?->name ?? '-'),
            'name' => (string) $period->name,
            'status' => $status,
            'status_label' => self::statusLabel($status),
            'status_color' => self::statusColor($status),
            'registration_start_formatted' => AcademicPeriod::formatLocalizedDate($period->registration_start_date, fullMonth: true) ?? '-',
            'registration_end_formatted' => AcademicPeriod::formatLocalizedDate($period->registration_end_date, fullMonth: true) ?? '-',
            'auto_graduation_predicate' => (bool) $period->auto_graduation_predicate,
            'grouped_study_programs' => $this->buildGroupedStudyProgramsForDisplay($period),
        ];
    }

    /**
     * Generate a clean unique code (max 40 chars) from a yudisium period name.
     */
    public function generateUniqueCode(string $name, ?int $ignorePeriodId = null): string
    {
        $sanitized = strtoupper(trim((string) preg_replace('/[^A-Za-z0-9\s_-]+/', '', $name)));
        $sanitized = trim((string) preg_replace('/\s+/', ' ', $sanitized));

        if ($sanitized === '') {
            $sanitized = 'YUDISIUM-'.now()->format('YmdHis');
        }

        $base = Str::limit($sanitized, 34, '');
        $candidate = $base;
        $counter = 2;

        while (
            YudisiumPeriod::query()
                ->where('code', $candidate)
                ->when($ignorePeriodId !== null, static fn ($q) => $q->whereKeyNot($ignorePeriodId))
                ->exists()
        ) {
            $suffix = '-'.$counter;
            $candidate = Str::limit($base, 40 - strlen($suffix), '').$suffix;
            $counter++;
        }

        return $candidate;
    }

    /**
     * Normalize and validate candidate study program IDs against ref_study_programs.
     *
     * @param  array<int, mixed>  $studyProgramIds
     * @return list<int>
     */
    public function normalizeStudyProgramIds(array $studyProgramIds): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $studyProgramIds),
            static fn (int $id): bool => $id > 0,
        )));

        if ($ids === []) {
            return [];
        }

        return StudyProgram::query()
            ->withoutUnitScope()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Atomically create a YudisiumPeriod and attach selected study programs.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $studyProgramIds
     */
    public function createPeriod(array $data, array $studyProgramIds): YudisiumPeriod
    {
        $normalizedProgramIds = $this->normalizeStudyProgramIds($studyProgramIds);

        if ($normalizedProgramIds === []) {
            throw ValidationException::withMessages([
                'selectedStudyProgramIds' => __('yudisium.periods.validation.study_programs_required'),
            ]);
        }

        $academicPeriodId = is_numeric($data['ref_academic_period_id'] ?? null)
            ? (int) $data['ref_academic_period_id']
            : 0;
        $name = trim((string) ($data['name'] ?? ''));

        if ($academicPeriodId <= 0) {
            throw ValidationException::withMessages([
                'ref_academic_period_id' => __('yudisium.periods.validation.academic_period_required'),
            ]);
        }

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => __('yudisium.periods.validation.name_required'),
            ]);
        }

        [$startDate, $endDate] = $this->validateRegistrationDateRange(
            $data['registration_start_date'] ?? null,
            $data['registration_end_date'] ?? null,
        );

        $status = $this->normalizeStatus($data['status'] ?? YudisiumPeriod::STATUS_PUBLISHED);
        $autoPredicate = array_key_exists('auto_graduation_predicate', $data)
            ? (bool) $data['auto_graduation_predicate']
            : true;

        $explicitCode = trim((string) ($data['code'] ?? ''));
        $code = $explicitCode !== ''
            ? $this->generateUniqueCode($explicitCode)
            : $this->generateUniqueCode($name);

        return DB::transaction(function () use (
            $academicPeriodId,
            $code,
            $name,
            $startDate,
            $endDate,
            $status,
            $autoPredicate,
            $normalizedProgramIds,
        ): YudisiumPeriod {
            /** @var YudisiumPeriod $period */
            $period = YudisiumPeriod::query()->create([
                'code' => $code,
                'name' => $name,
                'ref_academic_period_id' => $academicPeriodId,
                'registration_start_date' => $startDate,
                'registration_end_date' => $endDate,
                'status' => $status,
                'is_active' => $status === YudisiumPeriod::STATUS_PUBLISHED,
                'auto_graduation_predicate' => $autoPredicate,
            ]);

            $period->studyPrograms()->sync($normalizedProgramIds);

            return $period->fresh(['academicPeriod', 'studyPrograms.faculty']) ?? $period;
        });
    }

    /**
     * Atomically update a YudisiumPeriod with strict server-side participant lock enforcement:
     * - When participants exist: preserves ref_academic_period_id, name, code, status, and
     *   all locked study program IDs (programs with >= 1 application in this period).
     * - When no participants exist: allows updating all fields & syncing study programs (>= 1).
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $studyProgramIds
     */
    public function updatePeriod(YudisiumPeriod $period, array $data, array $studyProgramIds): YudisiumPeriod
    {
        [$startDate, $endDate] = $this->validateRegistrationDateRange(
            $data['registration_start_date'] ?? $period->registration_start_date?->toDateString(),
            $data['registration_end_date'] ?? $period->registration_end_date?->toDateString(),
        );

        $autoPredicate = array_key_exists('auto_graduation_predicate', $data)
            ? (bool) $data['auto_graduation_predicate']
            : (bool) $period->auto_graduation_predicate;

        return DB::transaction(function () use (
            $period,
            $data,
            $studyProgramIds,
            $startDate,
            $endDate,
            $autoPredicate,
        ): YudisiumPeriod {
            $hasParticipants = $this->hasParticipants($period);
            $lockedIds = $hasParticipants ? $this->getLockedStudyProgramIds($period) : [];
            $normalizedProgramIds = $this->normalizeStudyProgramIds($studyProgramIds);

            if ($hasParticipants) {
                $finalProgramIds = array_values(array_unique(array_merge($normalizedProgramIds, $lockedIds)));

                if ($finalProgramIds === []) {
                    throw ValidationException::withMessages([
                        'selectedStudyProgramIds' => __('yudisium.periods.validation.study_programs_required'),
                    ]);
                }

                // Strictly ignore incoming ref_academic_period_id, name, code, and status
                $period->update([
                    'registration_start_date' => $startDate,
                    'registration_end_date' => $endDate,
                    'auto_graduation_predicate' => $autoPredicate,
                ]);

                $period->studyPrograms()->sync($finalProgramIds);
            } else {
                if ($normalizedProgramIds === []) {
                    throw ValidationException::withMessages([
                        'selectedStudyProgramIds' => __('yudisium.periods.validation.study_programs_required'),
                    ]);
                }

                $academicPeriodId = is_numeric($data['ref_academic_period_id'] ?? null)
                    ? (int) $data['ref_academic_period_id']
                    : (int) $period->ref_academic_period_id;
                $name = trim((string) ($data['name'] ?? $period->name));

                if ($academicPeriodId <= 0) {
                    throw ValidationException::withMessages([
                        'ref_academic_period_id' => __('yudisium.periods.validation.academic_period_required'),
                    ]);
                }

                if ($name === '') {
                    throw ValidationException::withMessages([
                        'name' => __('yudisium.periods.validation.name_required'),
                    ]);
                }

                $status = $this->normalizeStatus($data['status'] ?? $period->status);

                $period->update([
                    'ref_academic_period_id' => $academicPeriodId,
                    'name' => $name,
                    'status' => $status,
                    'is_active' => $status === YudisiumPeriod::STATUS_PUBLISHED,
                    'registration_start_date' => $startDate,
                    'registration_end_date' => $endDate,
                    'auto_graduation_predicate' => $autoPredicate,
                ]);

                $period->studyPrograms()->sync($normalizedProgramIds);
            }

            return $period->fresh(['academicPeriod', 'studyPrograms.faculty']) ?? $period;
        });
    }

    /**
     * Delete a YudisiumPeriod atomically, blocking cleanly with ValidationException
     * when the period already has participants/applications.
     */
    public function deletePeriod(YudisiumPeriod $period): void
    {
        if ($this->hasParticipants($period)) {
            throw ValidationException::withMessages([
                'period' => __('yudisium.periods.validation.cannot_delete_with_participants'),
            ]);
        }

        DB::transaction(function () use ($period): void {
            $period->studyPrograms()->detach();
            $period->delete();
        });
    }

    /**
     * Validate and normalize registration_start_date <= registration_end_date.
     *
     * @return array{0: string, 1: string}
     */
    public function validateRegistrationDateRange(mixed $startRaw, mixed $endRaw): array
    {
        if (blank($startRaw)) {
            throw ValidationException::withMessages([
                'registration_start_date' => __('yudisium.periods.validation.start_date_required'),
            ]);
        }

        if (blank($endRaw)) {
            throw ValidationException::withMessages([
                'registration_end_date' => __('yudisium.periods.validation.end_date_required'),
            ]);
        }

        $start = Carbon::parse((string) $startRaw)->startOfDay();
        $end = Carbon::parse((string) $endRaw)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'registration_end_date' => __('yudisium.periods.validation.end_date_after_or_equal'),
            ]);
        }

        return [$start->toDateString(), $end->toDateString()];
    }

    /**
     * Normalize status value to one of the canonical constants.
     */
    public function normalizeStatus(mixed $status): string
    {
        $value = is_string($status) ? strtolower(trim($status)) : '';

        return in_array($value, [YudisiumPeriod::STATUS_PUBLISHED, YudisiumPeriod::STATUS_DRAFT], true)
            ? $value
            : YudisiumPeriod::STATUS_PUBLISHED;
    }
}
