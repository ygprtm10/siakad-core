<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefAcademicYear;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Academic Years (Tahun Ajaran / ms-tahunajaran).
 */
class RefAcademicYearPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:RefAcademicYear')
            || $authUser->can('ViewAny:AcademicPeriod')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function view(User $authUser, RefAcademicYear $academicYear): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:RefAcademicYear')
            || $authUser->can('View:AcademicPeriod')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:RefAcademicYear')
            || $authUser->can('Create:AcademicPeriod')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function update(User $authUser, RefAcademicYear $academicYear): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:RefAcademicYear')
            || $authUser->can('Update:AcademicPeriod')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function delete(User $authUser, RefAcademicYear $academicYear): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:RefAcademicYear')
            || $authUser->can('Delete:AcademicPeriod')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:RefAcademicYear')
            || $authUser->can('DeleteAny:AcademicPeriod')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }
}
