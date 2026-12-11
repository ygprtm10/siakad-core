<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\StudentActivity;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for student semester activities (AKM) with study program unit scope enforcement.
 */
class StudentActivityPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:StudentActivity');
    }

    public function view(User $authUser, StudentActivity $activity): bool
    {
        $student = $activity->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:StudentActivity');
    }

    public function update(User $authUser, StudentActivity $activity): bool
    {
        $student = $activity->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:StudentActivity');
    }
}
