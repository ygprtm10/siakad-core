<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Graduation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Judicium / graduation records with study program unit scope enforcement.
 */
class GraduationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Graduation');
    }

    public function view(User $authUser, Graduation $graduation): bool
    {
        $student = $graduation->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Graduation');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Graduation');
    }

    public function update(User $authUser, Graduation $graduation): bool
    {
        $student = $graduation->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Graduation');
    }

    public function delete(User $authUser, Graduation $graduation): bool
    {
        $student = $graduation->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Graduation');
    }
}
