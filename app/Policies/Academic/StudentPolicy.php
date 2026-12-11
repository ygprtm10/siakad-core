<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Student;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for academic student records with unit scope enforcement.
 */
class StudentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Student');
    }

    public function view(User $authUser, Student $student): bool
    {
        if (! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Student');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Student');
    }

    public function update(User $authUser, Student $student): bool
    {
        if (! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Student');
    }

    public function delete(User $authUser, Student $student): bool
    {
        if (! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Student');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Student');
    }
}
