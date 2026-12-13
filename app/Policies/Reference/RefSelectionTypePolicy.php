<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefSelectionType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SPMB selection type master reference records.
 */
class RefSelectionTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:RefSelectionType');
    }

    public function view(User $authUser, RefSelectionType $selectionType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:RefSelectionType');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Create:RefSelectionType');
    }

    public function update(User $authUser, RefSelectionType $selectionType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:RefSelectionType');
    }

    public function delete(User $authUser, RefSelectionType $selectionType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Delete:RefSelectionType');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('DeleteAny:RefSelectionType');
    }
}
