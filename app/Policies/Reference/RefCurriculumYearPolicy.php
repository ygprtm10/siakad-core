<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefCurriculumYear;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Curriculum Years (Tahun Kurikulum / ms-thnkurikulum).
 */
class RefCurriculumYearPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:RefCurriculumYear')
            || $authUser->can('ViewAny:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function view(User $authUser, RefCurriculumYear $curriculumYear): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:RefCurriculumYear')
            || $authUser->can('View:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:RefCurriculumYear')
            || $authUser->can('Create:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function update(User $authUser, RefCurriculumYear $curriculumYear): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:RefCurriculumYear')
            || $authUser->can('Update:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function delete(User $authUser, RefCurriculumYear $curriculumYear): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:RefCurriculumYear')
            || $authUser->can('Delete:Curriculum')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:RefCurriculumYear')
            || $authUser->can('DeleteAny:Curriculum')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }
}
