<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\CurriculumMandatoryElectiveGroup;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Mandatory Elective Course Group Mappings (Set Grup MK Wajib Pilihan / set-grupmk).
 */
class CurriculumMandatoryElectiveGroupPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:CurriculumMandatoryElectiveGroup')
            || $authUser->can('ViewAny:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function view(User $authUser, CurriculumMandatoryElectiveGroup $mapping): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:CurriculumMandatoryElectiveGroup')
            || $authUser->can('View:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:CurriculumMandatoryElectiveGroup')
            || $authUser->can('Create:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function update(User $authUser, CurriculumMandatoryElectiveGroup $mapping): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:CurriculumMandatoryElectiveGroup')
            || $authUser->can('Update:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function delete(User $authUser, CurriculumMandatoryElectiveGroup $mapping): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:CurriculumMandatoryElectiveGroup')
            || $authUser->can('Delete:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:CurriculumMandatoryElectiveGroup')
            || $authUser->can('DeleteAny:Curriculum')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }
}
