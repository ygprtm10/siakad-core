<?php

namespace App\Services\Gate;

use App\Enums\UserRole;
use App\Enums\WorkUnitLevel;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\RefWorkUnit;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Manages study program unit scope assignments and authorization checks for operators.
 */
class UnitScopeService
{
    /**
     * Synchronize the assigned study programs for a user within a transaction.
     *
     * @param  array<int, int|string>  $studyProgramIds
     */
    public function syncStudyPrograms(User $user, array $studyProgramIds): void
    {
        $normalizedIds = collect($studyProgramIds)
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        DB::transaction(function () use ($user, $normalizedIds): void {
            $existingIds = UserUnitScope::query()
                ->where('user_id', $user->getKey())
                ->pluck('study_program_id')
                ->map(static fn (mixed $id): int => (int) $id);

            $toDelete = $existingIds->diff($normalizedIds);
            $toInsert = $normalizedIds->diff($existingIds);

            if ($toDelete->isNotEmpty()) {
                UserUnitScope::query()
                    ->where('user_id', $user->getKey())
                    ->whereIn('study_program_id', $toDelete->all())
                    ->get()
                    ->each(static fn (UserUnitScope $scope): ?bool => $scope->delete());
            }

            foreach ($toInsert as $studyProgramId) {
                UserUnitScope::query()->create([
                    'user_id' => $user->getKey(),
                    'study_program_id' => $studyProgramId,
                ]);
            }
        });
    }

    /**
     * Retrieve the study programs accessible by a given user.
     *
     * @return Collection<int, StudyProgram>
     */
    public function accessibleStudyPrograms(User $user): Collection
    {
        return StudyProgram::query()
            ->forUnitUser($user)
            ->orderBy('name')
            ->get();
    }

    /**
     * Determine whether the given user can manage records for a study program.
     */
    public function canManageStudyProgram(User $user, int $studyProgramId): bool
    {
        return $user->canAccessStudyProgram($studyProgramId);
    }

    /**
     * Resolve selected RefWorkUnit IDs (university, faculty, or study program) into concrete study program IDs.
     *
     * @param  array<int, int|string>  $workUnitIds
     * @return list<int>
     */
    public function resolveStudyProgramIdsFromWorkUnits(array $workUnitIds): array
    {
        $normalizedIds = collect($workUnitIds)
            ->filter(static fn (mixed $id): bool => is_numeric($id))
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();

        if ($normalizedIds->isEmpty() || ! Schema::hasTable('ref_work_units')) {
            return [];
        }

        $units = RefWorkUnit::query()
            ->whereIn('id', $normalizedIds->all())
            ->get();

        $programIds = collect();

        foreach ($units as $unit) {
            if ($unit->unit_level === WorkUnitLevel::University) {
                $programIds = $programIds->merge(
                    StudyProgram::query()->withoutUnitScope()->pluck('id'),
                );
            } elseif ($unit->unit_level === WorkUnitLevel::Faculty && $unit->ref_faculty_id !== null) {
                $programIds = $programIds->merge(
                    StudyProgram::query()
                        ->withoutUnitScope()
                        ->where('faculty_id', $unit->ref_faculty_id)
                        ->pluck('id'),
                );
            } elseif ($unit->ref_study_program_id !== null) {
                $programIds->push((int) $unit->ref_study_program_id);
            }
        }

        return $programIds
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Synchronize a user's unit scopes from selected RefWorkUnit IDs.
     *
     * @param  array<int, int|string>  $workUnitIds
     */
    public function syncWorkUnits(User $user, array $workUnitIds): void
    {
        $this->syncStudyPrograms($user, $this->resolveStudyProgramIdsFromWorkUnits($workUnitIds));
    }

    /**
     * Map a user's assigned study program scopes back to their corresponding RefWorkUnit IDs.
     *
     * @return list<int>
     */
    public function assignedWorkUnitIds(User $user): array
    {
        if (! Schema::hasTable('ref_work_units')) {
            return [];
        }

        $studyProgramIds = $user->assignedStudyProgramIds();

        if ($studyProgramIds === []) {
            return [];
        }

        return RefWorkUnit::query()
            ->where('unit_level', WorkUnitLevel::StudyProgram->value)
            ->whereIn('ref_study_program_id', $studyProgramIds)
            ->orderBy('sort_order')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    /**
     * Apply a RefWorkUnit filter to a User query (supporting university, faculty, and study program nodes).
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function filterUsersByWorkUnit(Builder $query, int $workUnitId): Builder
    {
        if (! Schema::hasTable('ref_work_units')) {
            return $query;
        }

        $workUnit = RefWorkUnit::query()->find($workUnitId);

        if ($workUnit === null) {
            return $query;
        }

        if ($workUnit->unit_level === WorkUnitLevel::University) {
            return $query->where(static function (Builder $nested): void {
                $nested
                    ->whereHas('roles', static fn (Builder $roleQuery): Builder => $roleQuery->where('name', UserRole::SuperAdmin->value))
                    ->orWhereHas('unitScopes');
            });
        }

        if ($workUnit->unit_level === WorkUnitLevel::Faculty && $workUnit->ref_faculty_id !== null) {
            $programIds = StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', $workUnit->ref_faculty_id)
                ->pluck('id')
                ->all();

            return $query->whereHas(
                'unitScopes',
                static fn (Builder $scopeQuery): Builder => $scopeQuery->whereIn('study_program_id', $programIds ?: [-1]),
            );
        }

        if ($workUnit->ref_study_program_id !== null) {
            return $query->whereHas(
                'unitScopes',
                static fn (Builder $scopeQuery): Builder => $scopeQuery->where('study_program_id', $workUnit->ref_study_program_id),
            );
        }

        return $query;
    }

    /**
     * Build display rows for the ViewUser bottom Role Pengguna table (No., Role, Unit Kerja, User).
     *
     * @return list<array{number: int, role: string, work_unit: string, user: string}>
     */
    public function buildRoleAssignmentRows(User $user): array
    {
        $user->loadMissing(['roles', 'unitScopes.studyProgram']);

        $workUnitByProgram = Schema::hasTable('ref_work_units')
            ? RefWorkUnit::query()
                ->whereNotNull('ref_study_program_id')
                ->get()
                ->keyBy('ref_study_program_id')
            : collect();

        $rootUnitName = app(WorkUnitSyncService::class)->getRootUnit()?->name
            ?? __('gate.launcher.all_units');

        $userLabel = $user->username ?: $user->name;
        $rows = [];
        $index = 1;

        foreach ($user->roles as $role) {
            if ($user->unitScopes->isNotEmpty()) {
                foreach ($user->unitScopes as $scope) {
                    $workUnit = $workUnitByProgram->get($scope->study_program_id);
                    $unitName = $workUnit instanceof RefWorkUnit
                        ? sprintf('%s — %s', $workUnit->code, $workUnit->name)
                        : ($scope->studyProgram?->name ?? '-');

                    $rows[] = [
                        'number' => $index++,
                        'role' => $role->name,
                        'work_unit' => $unitName,
                        'user' => $userLabel,
                    ];
                }
            } else {
                $rows[] = [
                    'number' => $index++,
                    'role' => $role->name,
                    'work_unit' => $role->name === UserRole::SuperAdmin->value ? $rootUnitName : '-',
                    'user' => $userLabel,
                ];
            }
        }

        return $rows;
    }
}
