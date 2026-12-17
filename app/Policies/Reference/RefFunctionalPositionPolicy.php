<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefFunctionalPosition;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for functional position reference records.
 */
class RefFunctionalPositionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefFunctionalPosition');
    }

    public function view(User $authUser, RefFunctionalPosition $functionalPosition): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefFunctionalPosition');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefFunctionalPosition');
    }

    public function update(User $authUser, RefFunctionalPosition $functionalPosition): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefFunctionalPosition');
    }

    public function delete(User $authUser, RefFunctionalPosition $functionalPosition): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefFunctionalPosition');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefFunctionalPosition');
    }
}
