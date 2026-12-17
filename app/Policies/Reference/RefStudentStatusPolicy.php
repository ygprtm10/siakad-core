<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefStudentStatus;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for student status master reference records.
 */
class RefStudentStatusPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefStudentStatus');
    }

    public function view(User $authUser, RefStudentStatus $studentStatus): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefStudentStatus');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefStudentStatus');
    }

    public function update(User $authUser, RefStudentStatus $studentStatus): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefStudentStatus');
    }

    public function delete(User $authUser, RefStudentStatus $studentStatus): bool
    {
        if ($studentStatus->is_system) {
            return false;
        }

        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefStudentStatus');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefStudentStatus');
    }
}
