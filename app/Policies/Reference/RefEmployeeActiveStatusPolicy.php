<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefEmployeeActiveStatus;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for employee active status reference records.
 */
class RefEmployeeActiveStatusPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefEmployeeActiveStatus');
    }

    public function view(User $authUser, RefEmployeeActiveStatus $employeeActiveStatus): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefEmployeeActiveStatus');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefEmployeeActiveStatus');
    }

    public function update(User $authUser, RefEmployeeActiveStatus $employeeActiveStatus): bool
    {
        if ($employeeActiveStatus->is_system) {
            return false;
        }

        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefEmployeeActiveStatus');
    }

    public function delete(User $authUser, RefEmployeeActiveStatus $employeeActiveStatus): bool
    {
        if ($employeeActiveStatus->is_system) {
            return false;
        }

        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefEmployeeActiveStatus');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefEmployeeActiveStatus');
    }
}
