<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\FinalProject;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for thesis / final project records with study program unit scope enforcement.
 */
class FinalProjectPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:FinalProject');
    }

    public function view(User $authUser, FinalProject $finalProject): bool
    {
        $student = $finalProject->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:FinalProject');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:FinalProject');
    }

    public function update(User $authUser, FinalProject $finalProject): bool
    {
        $student = $finalProject->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:FinalProject');
    }

    public function delete(User $authUser, FinalProject $finalProject): bool
    {
        $student = $finalProject->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:FinalProject');
    }
}
