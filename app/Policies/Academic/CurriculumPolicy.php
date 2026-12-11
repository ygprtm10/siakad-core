<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Curriculum;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for academic curriculums with study program unit scope enforcement.
 */
class CurriculumPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Curriculum');
    }

    public function view(User $authUser, Curriculum $curriculum): bool
    {
        if (! $authUser->canAccessStudyProgram($curriculum->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Curriculum');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Curriculum');
    }

    public function update(User $authUser, Curriculum $curriculum): bool
    {
        if (! $authUser->canAccessStudyProgram($curriculum->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Curriculum');
    }

    public function delete(User $authUser, Curriculum $curriculum): bool
    {
        if (! $authUser->canAccessStudyProgram($curriculum->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Curriculum');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Curriculum');
    }
}
