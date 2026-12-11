<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\GradeScale;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for grading scales supporting institutional defaults and study program overrides.
 */
class GradeScalePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:GradeScale');
    }

    public function view(User $authUser, GradeScale $gradeScale): bool
    {
        if ($gradeScale->study_program_id !== null && ! $authUser->canAccessStudyProgram($gradeScale->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:GradeScale');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:GradeScale');
    }

    public function update(User $authUser, GradeScale $gradeScale): bool
    {
        if ($gradeScale->study_program_id !== null && ! $authUser->canAccessStudyProgram($gradeScale->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:GradeScale');
    }

    public function delete(User $authUser, GradeScale $gradeScale): bool
    {
        if ($gradeScale->study_program_id !== null && ! $authUser->canAccessStudyProgram($gradeScale->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:GradeScale');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:GradeScale');
    }
}
