<?php

namespace App\Services\Academic;

use App\Filament\Academic\Resources\GraduationParticipants\GraduationParticipantResource;
use App\Models\Academic\GraduationGroup;
use App\Models\Academic\GraduationPeriod;
use App\Models\Academic\GraduationParticipant;
use App\Models\Academic\Student;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumPeriod;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Reusable domain service for:
 * 1. SIM Akademik Perkuliahan > Data Wisuda > Periode Wisuda > Kelompok Wisuda CRUD
 * 2. SIM Akademik Perkuliahan > Data Wisuda > Peserta Wisuda (list-pesertawisuda & rep-pesertawisuda)
 *
 * All helper methods are public and return logic-free payloads for Blade views.
 */
class GraduationManagementService
{
    public function __construct(
        public readonly YudisiumPeriodService $yudisiumPeriodService,
        public readonly YudisiumService $yudisiumService,
        public readonly AcademicClassReportService $classReportService,
    ) {}

    /**
     * Generate half-hour ceremony time select options ("00:00" .. "23:30").
     *
     * @return array<string, string>
     */
    public function getTimeSlotOptions(): array
    {
        $options = [];

        for ($hour = 0; $hour <= 23; $hour++) {
            foreach ([0, 30] as $minute) {
                $slot = sprintf('%02d:%02d', $hour, $minute);
                $options[$slot] = $slot;
            }
        }

        return $options;
    }

    /**
     * Resolve GraduationPeriod select options ordered newest academic period first.
     *
     * @return array<int, string>
     */
    public function getGraduationPeriodOptions(): array
    {
        if (! Schema::hasTable('graduation_periods')) {
            return [];
        }

        return GraduationPeriod::query()
            ->leftJoin('ref_academic_periods', 'ref_academic_periods.id', '=', 'graduation_periods.ref_academic_period_id')
            ->orderByDesc('ref_academic_periods.code')
            ->orderByDesc('graduation_periods.id')
            ->pluck('graduation_periods.name', 'graduation_periods.id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve the default latest GraduationPeriod ID (e.g. WISUDA VI).
     */
    public function resolveDefaultGraduationPeriodId(): ?int
    {
        $options = $this->getGraduationPeriodOptions();
        $firstKey = array_key_first($options);

        return is_int($firstKey) ? $firstKey : null;
    }

    /**
     * Resolve GraduationGroup options scoped optionally to a GraduationPeriod.
     *
     * @return array<int, string>
     */
    public function getGraduationGroupOptions(?int $graduationPeriodId = null): array
    {
        if (! Schema::hasTable('graduation_groups')) {
            return [];
        }

        return GraduationGroup::query()
            ->when(
                $graduationPeriodId !== null && $graduationPeriodId > 0,
                static fn (Builder $query): Builder => $query->where('graduation_period_id', $graduationPeriodId),
            )
            ->orderBy('ceremony_date')
            ->orderBy('start_time')
            ->orderBy('name')
            ->pluck('name', 'id')
            ->mapWithKeys(static fn (mixed $name, mixed $id): array => [(int) $id => (string) $name])
            ->all();
    }

    /**
     * Resolve linked YudisiumPeriod IDs for a GraduationPeriod, falling back to active
     * yudisium_periods when none have been attached yet.
     *
     * @return list<int>
     */
    public function resolveEligibleYudisiumPeriodIds(GraduationPeriod $graduation): array
    {
        $attachedIds = $graduation->yudisiumPeriods()
            ->pluck('yudisium_periods.id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        if ($attachedIds !== []) {
            return $attachedIds;
        }

        return YudisiumPeriod::query()
            ->where('is_active', true)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Count eligible YudisiumApplication (is_participant = true) rows per study_program_id
     * across the graduation's attached yudisiumPeriods (falling back to active yudisium_periods).
     *
     * @return array<int, int>
     */
    public function buildEligibleProgramCountsForGraduation(GraduationPeriod $graduation): array
    {
        if (! Schema::hasTable('yudisium_applications')) {
            return [];
        }

        $yudisiumPeriodIds = $this->resolveEligibleYudisiumPeriodIds($graduation);

        if ($yudisiumPeriodIds === []) {
            return [];
        }

        return YudisiumApplication::query()
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->where('yudisium_applications.is_participant', true)
            ->whereIn('yudisium_applications.yudisium_period_id', $yudisiumPeriodIds)
            ->whereNotNull('academic_students.study_program_id')
            ->selectRaw('academic_students.study_program_id as prodi_id, COUNT(DISTINCT yudisium_applications.student_id) as total')
            ->groupBy('academic_students.study_program_id')
            ->pluck('total', 'prodi_id')
            ->mapWithKeys(static fn (mixed $count, mixed $prodiId): array => [(int) $prodiId => (int) $count])
            ->all();
    }

    /**
     * Build interactive hierarchical University -> Faculty -> Study Program checkbox tree
     * annotated with eligible graduate counts "( {count} )" for zero-@php Blade rendering.
     *
     * @param  list<int>  $selectedProgramIds
     * @param  array<int, int>  $eligibleCounts
     * @return array<string, mixed>
     */
    public function buildInteractiveGroupProgramTree(
        array $selectedProgramIds,
        array $eligibleCounts,
    ): array {
        $tree = $this->yudisiumPeriodService->buildFacultyProgramTree();
        $selectedLookup = array_flip($selectedProgramIds);

        $facultiesView = [];
        $allChecked = $tree['all_program_ids'] !== [];

        foreach ($tree['faculties'] as $faculty) {
            $facultyAllChecked = true;
            $programsView = [];

            foreach ($faculty['programs'] as $program) {
                $id = (int) $program['id'];
                $isChecked = isset($selectedLookup[$id]);
                $count = (int) ($eligibleCounts[$id] ?? 0);

                if (! $isChecked) {
                    $facultyAllChecked = false;
                    $allChecked = false;
                }

                $programsView[] = [
                    'id' => $id,
                    'label' => sprintf('%s ( %d )', $program['label'], $count),
                    'raw_label' => (string) $program['label'],
                    'eligible_count' => $count,
                    'checked' => $isChecked,
                ];
            }

            $facultiesView[] = [
                'id' => (int) $faculty['id'],
                'name' => (string) $faculty['name'],
                'all_checked' => $facultyAllChecked,
                'programs' => $programsView,
            ];
        }

        return [
            'university_name' => $tree['university_name'],
            'all_checked' => $allChecked,
            'total_selected' => count(array_intersect($tree['all_program_ids'], $selectedProgramIds)),
            'total_programs' => count($tree['all_program_ids']),
            'faculties' => $facultiesView,
        ];
    }

    /**
     * Compute live bottom counters for Create/Edit/View Kelompok Wisuda.
     *
     * @param  list<int>  $selectedProgramIds
     * @param  array<int, int>  $eligibleCounts
     * @return array{selected_graduates: int, total_guests: int}
     */
    public function computeGroupSummaryCounters(
        array $selectedProgramIds,
        array $eligibleCounts,
        int $invitationsPerParticipant,
        int $personsPerInvitation,
    ): array {
        $uniqueIds = array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $selectedProgramIds)));
        $selectedGraduates = 0;

        foreach ($uniqueIds as $programId) {
            $selectedGraduates += (int) ($eligibleCounts[$programId] ?? 0);
        }

        $safeInvitations = max(0, $invitationsPerParticipant);
        $safePersons = max(1, $personsPerInvitation);

        return [
            'selected_graduates' => $selectedGraduates,
            'total_guests' => $selectedGraduates * $safeInvitations * $safePersons,
        ];
    }

    /**
     * Validate and save a GraduationGroup (create or update) and sync its study programs inside DB::transaction.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, mixed>  $studyProgramIds
     *
     * @throws ValidationException
     */
    public function saveGraduationGroup(
        GraduationPeriod $graduation,
        array $data,
        array $studyProgramIds,
        ?GraduationGroup $group = null,
    ): GraduationGroup {
        $name = trim((string) ($data['name'] ?? ''));
        $ceremonyDate = trim((string) ($data['ceremony_date'] ?? ''));
        $venue = trim((string) ($data['venue'] ?? ''));
        $startTime = trim((string) ($data['start_time'] ?? ''));
        $endTime = trim((string) ($data['end_time'] ?? ''));
        $invitationsPerParticipant = is_numeric($data['invitations_per_participant'] ?? null)
            ? (int) $data['invitations_per_participant']
            : -1;
        $seatCapacity = is_numeric($data['seat_capacity'] ?? null)
            ? (int) $data['seat_capacity']
            : 0;
        $personsPerInvitation = is_numeric($data['persons_per_invitation'] ?? null)
            ? (int) $data['persons_per_invitation']
            : 0;

        if ($name === '') {
            throw ValidationException::withMessages([
                'name' => __('graduation_period.groups.validation.name_required'),
            ]);
        }

        if ($ceremonyDate === '') {
            throw ValidationException::withMessages([
                'ceremony_date' => __('graduation_period.groups.validation.ceremony_date_required'),
            ]);
        }

        if ($venue === '') {
            throw ValidationException::withMessages([
                'venue' => __('graduation_period.groups.validation.venue_required'),
            ]);
        }

        if ($startTime === '' || $endTime === '' || strcmp($endTime, $startTime) <= 0) {
            throw ValidationException::withMessages([
                'end_time' => __('graduation_period.groups.validation.end_time_after_start'),
            ]);
        }

        if ($invitationsPerParticipant < 0) {
            throw ValidationException::withMessages([
                'invitations_per_participant' => __('graduation_period.groups.validation.invitations_min'),
            ]);
        }

        if ($seatCapacity < 0) {
            throw ValidationException::withMessages([
                'seat_capacity' => __('graduation_period.groups.validation.seat_capacity_min'),
            ]);
        }

        if ($personsPerInvitation < 1) {
            throw ValidationException::withMessages([
                'persons_per_invitation' => __('graduation_period.groups.validation.persons_min'),
            ]);
        }

        $normalizedProgramIds = $this->yudisiumPeriodService->normalizeStudyProgramIds($studyProgramIds);

        if ($normalizedProgramIds === []) {
            throw ValidationException::withMessages([
                'selectedStudyProgramIds' => __('graduation_period.groups.validation.study_programs_required'),
            ]);
        }

        return DB::transaction(function () use (
            $graduation,
            $group,
            $name,
            $ceremonyDate,
            $venue,
            $startTime,
            $endTime,
            $invitationsPerParticipant,
            $seatCapacity,
            $personsPerInvitation,
            $normalizedProgramIds,
        ): GraduationGroup {
            $payload = [
                'graduation_period_id' => (int) $graduation->getKey(),
                'name' => $name,
                'ceremony_date' => $ceremonyDate,
                'venue' => $venue,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'quota' => $seatCapacity,
                'seat_capacity' => $seatCapacity,
                'invitations_per_participant' => $invitationsPerParticipant,
                'persons_per_invitation' => $personsPerInvitation,
            ];

            if ($group instanceof GraduationGroup) {
                $group->update($payload);
                $saved = $group->refresh();
            } else {
                /** @var GraduationGroup $saved */
                $saved = GraduationGroup::query()->create($payload);
            }

            $saved->studyPrograms()->sync($normalizedProgramIds);

            $this->syncGroupParticipantCounts((int) $graduation->getKey());

            return $saved->fresh(['studyPrograms.faculty']) ?? $saved;
        });
    }

    /**
     * Delete a GraduationGroup safely inside a DB transaction.
     */
    public function deleteGraduationGroup(GraduationGroup $group): void
    {
        $graduationPeriodId = (int) $group->graduation_period_id;

        DB::transaction(function () use ($group, $graduationPeriodId): void {
            $group->studyPrograms()->detach();
            $group->delete();

            $this->syncGroupParticipantCounts($graduationPeriodId);
        });
    }

    /**
     * Build logic-free detail view payload for ViewGraduationGroup.
     *
     * @return array<string, mixed>
     */
    public function buildGroupDetailViewData(GraduationPeriod $graduation, GraduationGroup $group): array
    {
        $group->loadMissing(['studyPrograms.faculty']);

        $eligibleCounts = $this->buildEligibleProgramCountsForGraduation($graduation);
        $selectedIds = $group->studyPrograms
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();

        $selectedLookup = array_flip($selectedIds);
        $tree = $this->yudisiumPeriodService->buildFacultyProgramTree();
        $groupedPrograms = [];

        foreach ($tree['faculties'] as $faculty) {
            $programs = [];

            foreach ($faculty['programs'] as $program) {
                $id = (int) $program['id'];

                if (! isset($selectedLookup[$id])) {
                    continue;
                }

                $count = (int) ($eligibleCounts[$id] ?? 0);
                $programs[] = [
                    'id' => $id,
                    'label' => sprintf('%s ( %d )', $program['label'], $count),
                ];
            }

            if ($programs !== []) {
                $groupedPrograms[] = [
                    'faculty_id' => (int) $faculty['id'],
                    'faculty_name' => (string) $faculty['name'],
                    'programs' => $programs,
                ];
            }
        }

        $counters = $this->computeGroupSummaryCounters(
            selectedProgramIds: $selectedIds,
            eligibleCounts: $eligibleCounts,
            invitationsPerParticipant: (int) $group->invitations_per_participant,
            personsPerInvitation: (int) $group->persons_per_invitation,
        );

        $seatCapacity = (int) ($group->seat_capacity ?: $group->quota);

        return [
            'id' => (int) $group->getKey(),
            'name' => (string) $group->name,
            'ceremony_date_formatted' => $group->formatted_ceremony_date,
            'venue' => (string) ($group->venue ?: '-'),
            'start_time' => (string) ($group->start_time ?: '-'),
            'end_time' => (string) ($group->end_time ?: '-'),
            'invitations_per_participant' => (int) $group->invitations_per_participant,
            'seat_capacity_display' => $seatCapacity === 0
                ? __('graduation_period.groups.unlimited_label')
                : number_format($seatCapacity, 0, ',', '.'),
            'persons_per_invitation' => (int) $group->persons_per_invitation,
            'participants_count' => (int) $group->participants_count,
            'grouped_study_programs' => $groupedPrograms,
            'selected_graduates' => $counters['selected_graduates'],
            'total_guests' => $counters['total_guests'],
        ];
    }

    /**
     * Locate the matching GraduationGroup covering a study program within a GraduationPeriod.
     */
    public function resolveMatchingGroupForStudent(int $graduationPeriodId, int $studyProgramId): ?GraduationGroup
    {
        if ($graduationPeriodId <= 0 || $studyProgramId <= 0) {
            return null;
        }

        return GraduationGroup::query()
            ->where('graduation_period_id', $graduationPeriodId)
            ->whereHas('studyPrograms', static fn (Builder $query): Builder => $query
                ->withoutUnitScope()
                ->where('ref_study_programs.id', $studyProgramId))
            ->orderBy('ceremony_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->first();
    }

    /**
     * Recompute participants_count across all GraduationGroup rows of a GraduationPeriod.
     */
    public function syncGroupParticipantCounts(int $graduationPeriodId): void
    {
        if ($graduationPeriodId <= 0 || ! Schema::hasTable('graduation_groups')) {
            return;
        }

        $countsByGroup = Schema::hasTable('graduation_participants')
            ? GraduationParticipant::query()
                ->where('graduation_period_id', $graduationPeriodId)
                ->whereNotNull('graduation_group_id')
                ->selectRaw('graduation_group_id, COUNT(*) as total')
                ->groupBy('graduation_group_id')
                ->pluck('total', 'graduation_group_id')
                ->mapWithKeys(static fn (mixed $count, mixed $groupId): array => [(int) $groupId => (int) $count])
                ->all()
            : [];

        $groups = GraduationGroup::query()
            ->where('graduation_period_id', $graduationPeriodId)
            ->get();

        foreach ($groups as $group) {
            $count = (int) ($countsByGroup[(int) $group->getKey()] ?? 0);

            if ((int) $group->participants_count !== $count) {
                $group->update(['participants_count' => $count]);
            }
        }
    }

    /**
     * Build preview payload for the Generate Peserta modal:
     * rows (No., Program Studi, Jumlah Peserta Wisuda) + bold Total Peserta footer.
     *
     * @return array{rows: list<array{no: int, study_program_name: string, count: int}>, total: int}
     */
    public function previewGenerateParticipants(int $graduationPeriodId): array
    {
        $graduation = GraduationPeriod::query()->find($graduationPeriodId);

        if (! $graduation instanceof GraduationPeriod) {
            return ['rows' => [], 'total' => 0];
        }

        $countsByProgram = $this->buildEligibleProgramCountsForGraduation($graduation);

        if ($countsByProgram === []) {
            return ['rows' => [], 'total' => 0];
        }

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->whereIn('id', array_keys($countsByProgram))
            ->orderBy('degree_level')
            ->orderBy('name')
            ->get();

        $rows = [];
        $total = 0;
        $no = 1;

        foreach ($programs as $program) {
            $count = (int) ($countsByProgram[(int) $program->getKey()] ?? 0);

            if ($count <= 0) {
                continue;
            }

            $rows[] = [
                'no' => $no,
                'study_program_name' => $program->formatted_name,
                'count' => $count,
            ];

            $total += $count;
            $no++;
        }

        return [
            'rows' => $rows,
            'total' => $total,
        ];
    }

    /**
     * Generate missing GraduationParticipant records for all eligible yudisium participants
     * linked to the given GraduationPeriod inside a DB transaction.
     *
     * @return array{created: int, skipped: int}
     *
     * @throws ValidationException
     */
    public function generateParticipants(int $graduationPeriodId): array
    {
        $graduation = GraduationPeriod::query()->find($graduationPeriodId);

        if (! $graduation instanceof GraduationPeriod) {
            throw ValidationException::withMessages([
                'graduation_period_id' => __('graduation_participant.validation.graduation_period_not_found'),
            ]);
        }

        $yudisiumPeriodIds = $this->resolveEligibleYudisiumPeriodIds($graduation);

        if ($yudisiumPeriodIds === []) {
            return ['created' => 0, 'skipped' => 0];
        }

        $applications = YudisiumApplication::query()
            ->with(['student'])
            ->where('is_participant', true)
            ->whereIn('yudisium_period_id', $yudisiumPeriodIds)
            ->orderBy('id')
            ->get();

        return DB::transaction(function () use ($graduation, $applications): array {
            $graduationId = (int) $graduation->getKey();
            $existingStudentIds = GraduationParticipant::query()
                ->where('graduation_period_id', $graduationId)
                ->pluck('student_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->flip()
                ->all();

            $created = 0;
            $skipped = 0;

            foreach ($applications as $application) {
                $student = $application->student;

                if (! $student instanceof Student) {
                    $skipped++;

                    continue;
                }

                $studentId = (int) $student->getKey();

                if (isset($existingStudentIds[$studentId])) {
                    $skipped++;

                    continue;
                }

                $matchingGroup = $student->study_program_id !== null
                    ? $this->resolveMatchingGroupForStudent($graduationId, (int) $student->study_program_id)
                    : null;

                GraduationParticipant::query()->create([
                    'graduation_period_id' => $graduationId,
                    'graduation_group_id' => $matchingGroup?->getKey(),
                    'yudisium_application_id' => (int) $application->getKey(),
                    'student_id' => $studentId,
                    'agrees_to_attend' => false,
                    'is_validated' => false,
                    'is_present' => false,
                    'invitations_count' => $matchingGroup instanceof GraduationGroup
                        ? (int) $matchingGroup->invitations_per_participant
                        : 0,
                    'extra_invitations_count' => 0,
                ]);

                $existingStudentIds[$studentId] = true;
                $created++;
            }

            $this->syncGroupParticipantCounts($graduationId);

            return [
                'created' => $created,
                'skipped' => $skipped,
            ];
        });
    }

    /**
     * Search selectable yudisium participants (is_participant = true) for Create/Edit Peserta Wisuda.
     *
     * @return array<int, string>
     */
    public function searchEligibleYudisiumApplicationOptions(
        string $search = '',
        ?int $includeApplicationId = null,
        int $limit = 50,
    ): array {
        $term = trim($search);

        $query = YudisiumApplication::query()
            ->with(['student.studyProgram', 'yudisiumPeriod'])
            ->join('academic_students', 'academic_students.id', '=', 'yudisium_applications.student_id')
            ->select('yudisium_applications.*')
            ->where(static function (Builder $inner) use ($includeApplicationId): void {
                $inner->where('yudisium_applications.is_participant', true);

                if ($includeApplicationId !== null && $includeApplicationId > 0) {
                    $inner->orWhere('yudisium_applications.id', $includeApplicationId);
                }
            })
            ->when($term !== '', static function (Builder $q) use ($term): void {
                $like = '%'.$term.'%';
                $q->where(static function (Builder $sub) use ($like): void {
                    $sub->where('academic_students.nim', 'like', $like)
                        ->orWhere('academic_students.full_name', 'like', $like);
                });
            })
            ->orderBy('academic_students.nim')
            ->limit(max(1, $limit));

        return $query->get()
            ->mapWithKeys(fn (YudisiumApplication $app): array => [
                (int) $app->getKey() => $this->formatYudisiumApplicationOptionLabel($app),
            ])
            ->all();
    }

    /**
     * Format searchable label for a YudisiumApplication ("NIM - Nama (Periode Yudisium)").
     */
    public function formatYudisiumApplicationOptionLabel(YudisiumApplication $application): string
    {
        $application->loadMissing(['student', 'yudisiumPeriod']);

        $nim = (string) ($application->student?->nim ?? '-');
        $name = (string) ($application->student?->full_name ?? '-');
        $period = (string) ($application->yudisiumPeriod?->name ?? $application->yudisiumPeriod?->code ?? '-');

        return sprintf('%s - %s (%s)', $nim, $name, $period);
    }

    /**
     * Resolve read-only student metadata from a selected YudisiumApplication for Create/Edit forms.
     *
     * @return array{
     *     student_id: ?int,
     *     study_program_id: ?int,
     *     nim: string,
     *     student_name: string,
     *     cohort: string,
     *     study_program: string,
     *     yudisium_period: string,
     *     ipk: string
     * }
     */
    public function resolveYudisiumApplicationSummary(?int $yudisiumApplicationId): array
    {
        if ($yudisiumApplicationId === null || $yudisiumApplicationId <= 0) {
            return [
                'student_id' => null,
                'study_program_id' => null,
                'nim' => '-',
                'student_name' => '-',
                'cohort' => '-',
                'study_program' => '-',
                'yudisium_period' => '-',
                'ipk' => '-',
            ];
        }

        $application = YudisiumApplication::query()
            ->with(['student.studyProgram', 'student.entryPeriod', 'student.semesterStatuses', 'yudisiumPeriod'])
            ->find($yudisiumApplicationId);

        if (! $application instanceof YudisiumApplication || ! $application->student instanceof Student) {
            return [
                'student_id' => null,
                'study_program_id' => null,
                'nim' => '-',
                'student_name' => '-',
                'cohort' => '-',
                'study_program' => '-',
                'yudisium_period' => '-',
                'ipk' => '-',
            ];
        }

        $student = $application->student;

        return [
            'student_id' => (int) $student->getKey(),
            'study_program_id' => $student->study_program_id !== null ? (int) $student->study_program_id : null,
            'nim' => (string) ($student->nim ?: '-'),
            'student_name' => (string) ($student->full_name ?: '-'),
            'cohort' => $this->resolveStudentCohort($student),
            'study_program' => (string) ($student->studyProgram?->formatted_name ?? '-'),
            'yudisium_period' => (string) ($application->yudisiumPeriod?->name ?? $application->yudisiumPeriod?->code ?? '-'),
            'ipk' => $this->resolveStudentIpkFormatted($student),
        ];
    }

    /**
     * Resolve student Angkatan / cohort year cleanly.
     */
    public function resolveStudentCohort(?Student $student): string
    {
        if (! $student instanceof Student) {
            return '-';
        }

        if ($student->cohort_year !== null && (int) $student->cohort_year > 0) {
            return (string) $student->cohort_year;
        }

        $entryCode = trim((string) ($student->entry_period_code ?: $student->entryPeriod?->code ?: ''));

        if (preg_match('/^(\d{4})/', $entryCode, $matches) === 1) {
            return $matches[1];
        }

        return '-';
    }

    /**
     * Resolve formatted IPK string (e.g. "3,72") or "-" when unavailable.
     */
    public function resolveStudentIpkFormatted(?Student $student): string
    {
        if (! $student instanceof Student) {
            return '-';
        }

        $gpa = null;

        if ($student->gpa !== null && (float) $student->gpa > 0) {
            $gpa = (float) $student->gpa;
        } elseif ($student->relationLoaded('semesterStatuses')) {
            $latest = $student->semesterStatuses
                ->sortByDesc('semester_number')
                ->first();

            if ($latest !== null && $latest->gpa !== null && (float) $latest->gpa > 0) {
                $gpa = (float) $latest->gpa;
            }
        }

        if ($gpa === null) {
            return '-';
        }

        return number_format($gpa, 2, ',', '.');
    }

    /**
     * Create or update a GraduationParticipant inside DB::transaction, strictly enforcing
     * the immutability lock once is_validated === true.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function saveParticipant(
        array $data,
        ?GraduationParticipant $participant = null,
        ?int $actingUserId = null,
    ): GraduationParticipant {
        if ($participant instanceof GraduationParticipant && $participant->is_validated) {
            throw ValidationException::withMessages([
                'participant' => __('graduation_participant.validation.locked_after_validation'),
            ]);
        }

        $yudisiumApplicationId = is_numeric($data['yudisium_application_id'] ?? null)
            ? (int) $data['yudisium_application_id']
            : ($participant?->yudisium_application_id ?? 0);
        $graduationPeriodId = is_numeric($data['graduation_period_id'] ?? null)
            ? (int) $data['graduation_period_id']
            : ($participant?->graduation_period_id ?? 0);

        $application = YudisiumApplication::query()
            ->with('student')
            ->find($yudisiumApplicationId);

        if (! $application instanceof YudisiumApplication || ! $application->student instanceof Student) {
            throw ValidationException::withMessages([
                'yudisium_application_id' => __('graduation_participant.validation.yudisium_student_required'),
            ]);
        }

        if (! $application->is_participant && $participant === null) {
            throw ValidationException::withMessages([
                'yudisium_application_id' => __('graduation_participant.validation.yudisium_student_not_participant'),
            ]);
        }

        if (! GraduationPeriod::query()->whereKey($graduationPeriodId)->exists()) {
            throw ValidationException::withMessages([
                'graduation_period_id' => __('graduation_participant.validation.graduation_period_not_found'),
            ]);
        }

        $studentId = (int) $application->student->getKey();
        $extraInvitations = max(0, (int) ($data['extra_invitations_count'] ?? 0));

        $duplicateExists = GraduationParticipant::query()
            ->where('graduation_period_id', $graduationPeriodId)
            ->where('student_id', $studentId)
            ->when(
                $participant instanceof GraduationParticipant,
                static fn (Builder $query): Builder => $query->whereKeyNot((int) $participant->getKey()),
            )
            ->exists();

        if ($duplicateExists) {
            throw ValidationException::withMessages([
                'yudisium_application_id' => __('graduation_participant.validation.duplicate_participant'),
            ]);
        }

        return DB::transaction(function () use (
            $data,
            $participant,
            $actingUserId,
            $application,
            $graduationPeriodId,
            $studentId,
            $extraInvitations,
        ): GraduationParticipant {
            $oldGraduationPeriodId = $participant?->graduation_period_id;

            $matchingGroup = $application->student?->study_program_id !== null
                ? $this->resolveMatchingGroupForStudent($graduationPeriodId, (int) $application->student->study_program_id)
                : null;

            $invitationsCount = $matchingGroup instanceof GraduationGroup
                ? (int) $matchingGroup->invitations_per_participant
                : (int) ($data['invitations_count'] ?? 0);

            $isValidated = (bool) ($data['is_validated'] ?? false);

            $payload = [
                'graduation_period_id' => $graduationPeriodId,
                'graduation_group_id' => $matchingGroup?->getKey(),
                'yudisium_application_id' => (int) $application->getKey(),
                'student_id' => $studentId,
                'agrees_to_attend' => (bool) ($data['agrees_to_attend'] ?? false),
                'is_validated' => $isValidated,
                'validated_at' => $isValidated ? ($participant?->validated_at ?? now()) : null,
                'validated_by' => $isValidated ? ($participant?->validated_by ?? $actingUserId) : null,
                'is_present' => (bool) ($data['is_present'] ?? false),
                'invitations_count' => $invitationsCount,
                'extra_invitations_count' => $extraInvitations,
            ];

            if ($participant instanceof GraduationParticipant) {
                $participant->update($payload);
                $saved = $participant->refresh();
            } else {
                /** @var GraduationParticipant $saved */
                $saved = GraduationParticipant::query()->create($payload);
            }

            $this->syncGroupParticipantCounts($graduationPeriodId);

            if ($oldGraduationPeriodId !== null && (int) $oldGraduationPeriodId !== $graduationPeriodId) {
                $this->syncGroupParticipantCounts((int) $oldGraduationPeriodId);
            }

            return $saved;
        });
    }

    /**
     * Delete a single GraduationParticipant, strictly blocking deletion once validated.
     *
     * @throws ValidationException
     */
    public function deleteParticipant(GraduationParticipant $participant): void
    {
        if ($participant->is_validated) {
            throw ValidationException::withMessages([
                'participant' => __('graduation_participant.validation.locked_after_validation'),
            ]);
        }

        $graduationPeriodId = (int) $participant->graduation_period_id;

        DB::transaction(function () use ($participant, $graduationPeriodId): void {
            $participant->delete();
            $this->syncGroupParticipantCounts($graduationPeriodId);
        });
    }

    /**
     * Bulk-delete selected participants while skipping validated records cleanly.
     *
     * @param  Collection<int, GraduationParticipant>  $participants
     * @return array{deleted: int, skipped_validated: int}
     */
    public function deleteUnvalidatedParticipants(Collection $participants): array
    {
        return DB::transaction(function () use ($participants): array {
            $deleted = 0;
            $skippedValidated = 0;
            $affectedPeriods = [];

            foreach ($participants as $participant) {
                if (! $participant instanceof GraduationParticipant) {
                    continue;
                }

                if ($participant->is_validated) {
                    $skippedValidated++;

                    continue;
                }

                $affectedPeriods[(int) $participant->graduation_period_id] = true;
                $participant->delete();
                $deleted++;
            }

            foreach (array_keys($affectedPeriods) as $periodId) {
                $this->syncGroupParticipantCounts((int) $periodId);
            }

            return [
                'deleted' => $deleted,
                'skipped_validated' => $skippedValidated,
            ];
        });
    }

    /**
     * Mark selected GraduationParticipants as validated (is_validated = true).
     *
     * @param  Collection<int, GraduationParticipant>  $participants
     */
    public function validateParticipants(Collection $participants, ?int $userId): int
    {
        return DB::transaction(static function () use ($participants, $userId): int {
            $updated = 0;
            $now = now();

            foreach ($participants as $participant) {
                if (! $participant instanceof GraduationParticipant) {
                    continue;
                }

                if ($participant->is_validated) {
                    continue;
                }

                $participant->update([
                    'is_validated' => true,
                    'validated_at' => $now,
                    'validated_by' => $userId,
                ]);

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Mark selected GraduationParticipants as present in graduation ceremony (is_present = true).
     *
     * @param  Collection<int, GraduationParticipant>  $participants
     */
    public function markParticipantsPresent(Collection $participants): int
    {
        return DB::transaction(static function () use ($participants): int {
            $updated = 0;

            foreach ($participants as $participant) {
                if (! $participant instanceof GraduationParticipant) {
                    continue;
                }

                if ($participant->is_present) {
                    continue;
                }

                $participant->update([
                    'is_present' => true,
                ]);

                $updated++;
            }

            return $updated;
        });
    }

    /**
     * Build logic-free detail view payload for ViewGraduationParticipant.
     *
     * @return array<string, mixed>
     */
    public function buildParticipantDetailViewData(GraduationParticipant $participant): array
    {
        $participant->loadMissing([
            'graduationPeriod.academicPeriod',
            'graduationGroup',
            'yudisiumApplication.yudisiumPeriod',
            'student.studyProgram',
            'student.entryPeriod',
            'student.semesterStatuses',
            'validatedByUser',
        ]);

        $student = $participant->student;

        return [
            'id' => (int) $participant->getKey(),
            'nim' => (string) ($student?->nim ?? '-'),
            'student_name' => (string) ($student?->full_name ?? '-'),
            'student_display' => $participant->yudisiumApplication instanceof YudisiumApplication
                ? $this->formatYudisiumApplicationOptionLabel($participant->yudisiumApplication)
                : sprintf('%s - %s', (string) ($student?->nim ?? '-'), (string) ($student?->full_name ?? '-')),
            'cohort' => $this->resolveStudentCohort($student),
            'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
            'yudisium_period' => (string) ($participant->yudisiumApplication?->yudisiumPeriod?->name
                ?? $participant->yudisiumApplication?->yudisiumPeriod?->code
                ?? '-'),
            'ipk' => $this->resolveStudentIpkFormatted($student),
            'graduation_period' => (string) ($participant->graduationPeriod?->name ?? '-'),
            'graduation_group' => (string) ($participant->graduationGroup?->name ?? '-'),
            'agrees_to_attend' => (bool) $participant->agrees_to_attend,
            'is_validated' => (bool) $participant->is_validated,
            'validated_at_formatted' => $participant->validated_at !== null
                ? AcademicPeriod::formatLocalizedDate($participant->validated_at, fullMonth: true)
                : null,
            'is_present' => (bool) $participant->is_present,
            'invitations_count' => (int) $participant->invitations_count,
            'extra_invitations_count' => (int) $participant->extra_invitations_count,
            'total_invitations' => (int) $participant->total_invitations,
        ];
    }

    /**
     * Prepare logic-free A4 printable payload for DAFTAR PESERTA WISUDA (/academic/rep-pesertawisuda).
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildParticipantsPrintData(array $filters): array
    {
        $graduationPeriodId = is_numeric($filters['graduation_period_id'] ?? null) && (int) $filters['graduation_period_id'] > 0
            ? (int) $filters['graduation_period_id']
            : null;
        $graduationGroupId = is_numeric($filters['graduation_group_id'] ?? null) && (int) $filters['graduation_group_id'] > 0
            ? (int) $filters['graduation_group_id']
            : null;
        $yudisiumPeriodId = is_numeric($filters['yudisium_period_id'] ?? null) && (int) $filters['yudisium_period_id'] > 0
            ? (int) $filters['yudisium_period_id']
            : null;
        $unitKey = is_string($filters['unit_key'] ?? null) && trim($filters['unit_key']) !== ''
            ? trim((string) $filters['unit_key'])
            : $this->yudisiumService->resolveDefaultUnitKey();
        $agreesFilter = isset($filters['agrees_to_attend']) && $filters['agrees_to_attend'] !== ''
            ? (string) $filters['agrees_to_attend']
            : null;
        $presentFilter = isset($filters['is_present']) && $filters['is_present'] !== ''
            ? (string) $filters['is_present']
            : null;

        $query = GraduationParticipant::query()
            ->join('academic_students', 'academic_students.id', '=', 'graduation_participants.student_id')
            ->select('graduation_participants.*')
            ->with([
                'graduationPeriod',
                'graduationGroup',
                'yudisiumApplication.yudisiumPeriod',
                'student.studyProgram',
                'student.entryPeriod',
                'student.semesterStatuses',
            ])
            ->when(
                $graduationPeriodId !== null,
                static fn (Builder $q): Builder => $q->where('graduation_participants.graduation_period_id', $graduationPeriodId),
            )
            ->when(
                $graduationGroupId !== null,
                static fn (Builder $q): Builder => $q->where('graduation_participants.graduation_group_id', $graduationGroupId),
            )
            ->when(
                $yudisiumPeriodId !== null,
                static fn (Builder $q): Builder => $q->whereHas(
                    'yudisiumApplication',
                    static fn (Builder $appQuery): Builder => $appQuery->where('yudisium_period_id', $yudisiumPeriodId),
                ),
            );

        if ($unitKey !== '') {
            $programIds = $this->yudisiumService->resolveLeafStudyProgramIds($unitKey);

            if ($programIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('academic_students.study_program_id', $programIds);
            }
        }

        if ($agreesFilter === '1' || $agreesFilter === '0') {
            $query->where('graduation_participants.agrees_to_attend', $agreesFilter === '1');
        }

        if ($presentFilter === '1' || $presentFilter === '0') {
            $query->where('graduation_participants.is_present', $presentFilter === '1');
        }

        $participants = $query
            ->orderBy('academic_students.nim')
            ->get();

        $rows = [];
        $validatedTotal = 0;
        $presentTotal = 0;
        $invitationsTotal = 0;

        foreach ($participants as $index => $participant) {
            $student = $participant->student;

            if ($participant->is_validated) {
                $validatedTotal++;
            }

            if ($participant->is_present) {
                $presentTotal++;
            }

            $invitationsTotal += (int) $participant->total_invitations;

            $rows[] = [
                'no' => $index + 1,
                'nim' => (string) ($student?->nim ?? '-'),
                'student_name' => (string) ($student?->full_name ?? '-'),
                'cohort' => $this->resolveStudentCohort($student),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'yudisium_period' => (string) ($participant->yudisiumApplication?->yudisiumPeriod?->name
                    ?? $participant->yudisiumApplication?->yudisiumPeriod?->code
                    ?? '-'),
                'graduation_group' => (string) ($participant->graduationGroup?->name ?? '-'),
                'ipk' => $this->resolveStudentIpkFormatted($student),
                'agrees_label' => $participant->agrees_to_attend
                    ? __('graduation_participant.boolean.yes')
                    : __('graduation_participant.boolean.no'),
                'validated_label' => $participant->is_validated
                    ? __('graduation_participant.boolean.yes')
                    : __('graduation_participant.boolean.no'),
                'present_label' => $participant->is_present
                    ? __('graduation_participant.boolean.yes')
                    : __('graduation_participant.boolean.no'),
                'total_invitations' => (int) $participant->total_invitations,
            ];
        }

        $graduationPeriodName = $graduationPeriodId !== null
            ? (string) (GraduationPeriod::query()->whereKey($graduationPeriodId)->value('name') ?? '-')
            : __('graduation_participant.filters.all_graduation_periods');

        $graduationGroupName = $graduationGroupId !== null
            ? (string) (GraduationGroup::query()->whereKey($graduationGroupId)->value('name') ?? '-')
            : __('graduation_participant.filters.all_groups');

        $yudisiumPeriodName = $yudisiumPeriodId !== null
            ? (string) (YudisiumPeriod::query()->whereKey($yudisiumPeriodId)->value('name') ?? '-')
            : __('graduation_participant.filters.all_yudisium_periods');

        return [
            'title' => __('graduation_participant.report.title'),
            'orientation' => 'landscape',
            'back_url' => GraduationParticipantResource::getUrl('index', panel: 'academic'),
            'kop' => $this->classReportService->buildKopHeader(),
            'meta' => [
                'graduation_period' => $graduationPeriodName,
                'graduation_group' => $graduationGroupName,
                'yudisium_period' => $yudisiumPeriodName,
                'unit' => $this->yudisiumService->resolveUnitLabel($unitKey),
                'agrees_to_attend' => $agreesFilter === '1'
                    ? __('graduation_participant.boolean.yes')
                    : ($agreesFilter === '0'
                        ? __('graduation_participant.boolean.no')
                        : __('graduation_participant.filters.all')),
                'is_present' => $presentFilter === '1'
                    ? __('graduation_participant.boolean.yes')
                    : ($presentFilter === '0'
                        ? __('graduation_participant.boolean.no')
                        : __('graduation_participant.filters.all')),
            ],
            'rows' => $rows,
            'totals' => [
                'participants' => count($rows),
                'validated' => $validatedTotal,
                'present' => $presentTotal,
                'invitations' => $invitationsTotal,
            ],
        ];
    }
}
