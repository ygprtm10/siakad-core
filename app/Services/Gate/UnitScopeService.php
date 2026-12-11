<?php

namespace App\Services\Gate;

use App\Models\Gate\UserUnitScope;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
}
