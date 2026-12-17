<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefRequiredElectiveGroup;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for required elective group master reference records.
 */
class RefRequiredElectiveGroupPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefRequiredElectiveGroup');
    }

    public function view(User $authUser, RefRequiredElectiveGroup $requiredElectiveGroup): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefRequiredElectiveGroup');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefRequiredElectiveGroup');
    }

    public function update(User $authUser, RefRequiredElectiveGroup $requiredElectiveGroup): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefRequiredElectiveGroup');
    }

    public function delete(User $authUser, RefRequiredElectiveGroup $requiredElectiveGroup): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefRequiredElectiveGroup');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefRequiredElectiveGroup');
    }
}
