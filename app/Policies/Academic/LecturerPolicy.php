<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Lecturer;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for academic lecturers with homebase study program unit scope enforcement.
 */
class LecturerPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Lecturer');
    }

    public function view(User $authUser, Lecturer $lecturer): bool
    {
        if (! $authUser->canAccessStudyProgram($lecturer->homebase_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Lecturer');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Lecturer');
    }

    public function update(User $authUser, Lecturer $lecturer): bool
    {
        if (! $authUser->canAccessStudyProgram($lecturer->homebase_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Lecturer');
    }

    public function delete(User $authUser, Lecturer $lecturer): bool
    {
        if (! $authUser->canAccessStudyProgram($lecturer->homebase_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Lecturer');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Lecturer');
    }
}
