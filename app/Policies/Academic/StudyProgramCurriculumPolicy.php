<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Study Program Curricula (Kurikulum Prodi) with study program unit scope enforcement.
 */
class StudyProgramCurriculumPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:StudyProgramCurriculum')
            || $authUser->can('ViewAny:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function view(User $authUser, StudyProgramCurriculum $curriculum): bool
    {
        if (! $authUser->canAccessStudyProgram($curriculum->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:StudyProgramCurriculum')
            || $authUser->can('View:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:StudyProgramCurriculum')
            || $authUser->can('Create:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function update(User $authUser, StudyProgramCurriculum $curriculum): bool
    {
        if (! $authUser->canAccessStudyProgram($curriculum->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:StudyProgramCurriculum')
            || $authUser->can('Update:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function delete(User $authUser, StudyProgramCurriculum $curriculum): bool
    {
        if (! $authUser->canAccessStudyProgram($curriculum->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:StudyProgramCurriculum')
            || $authUser->can('Delete:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:StudyProgramCurriculum')
            || $authUser->can('DeleteAny:Curriculum')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }
}
