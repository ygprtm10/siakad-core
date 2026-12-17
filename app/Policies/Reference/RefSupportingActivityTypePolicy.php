<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefSupportingActivityType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for supporting activity type master reference records.
 */
class RefSupportingActivityTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefSupportingActivityType');
    }

    public function view(User $authUser, RefSupportingActivityType $supportingActivityType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefSupportingActivityType');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefSupportingActivityType');
    }

    public function update(User $authUser, RefSupportingActivityType $supportingActivityType): bool
    {
        if ($supportingActivityType->isProtectedSystemRecord()) {
            return false;
        }

        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefSupportingActivityType');
    }

    public function delete(User $authUser, RefSupportingActivityType $supportingActivityType): bool
    {
        if ($supportingActivityType->isProtectedSystemRecord()) {
            return false;
        }

        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefSupportingActivityType');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefSupportingActivityType');
    }
}
