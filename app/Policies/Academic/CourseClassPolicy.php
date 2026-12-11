<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\CourseClass;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for offered course classes with study program unit scope enforcement.
 */
class CourseClassPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:CourseClass');
    }

    public function view(User $authUser, CourseClass $courseClass): bool
    {
        if (! $authUser->canAccessStudyProgram($courseClass->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:CourseClass');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:CourseClass');
    }

    public function update(User $authUser, CourseClass $courseClass): bool
    {
        if (! $authUser->canAccessStudyProgram($courseClass->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:CourseClass');
    }

    public function delete(User $authUser, CourseClass $courseClass): bool
    {
        if (! $authUser->canAccessStudyProgram($courseClass->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:CourseClass');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:CourseClass');
    }
}
