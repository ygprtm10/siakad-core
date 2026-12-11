<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Course;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for academic courses with study program unit scope enforcement.
 */
class CoursePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Course');
    }

    public function view(User $authUser, Course $course): bool
    {
        if (! $authUser->canAccessStudyProgram($course->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Course');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Course');
    }

    public function update(User $authUser, Course $course): bool
    {
        if (! $authUser->canAccessStudyProgram($course->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Course');
    }

    public function delete(User $authUser, Course $course): bool
    {
        if (! $authUser->canAccessStudyProgram($course->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Course');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Course');
    }
}
