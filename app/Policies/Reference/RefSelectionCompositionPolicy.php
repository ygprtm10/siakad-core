<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefSelectionComposition;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SPMB selection composition master reference records.
 */
class RefSelectionCompositionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:RefSelectionComposition');
    }

    public function view(User $authUser, RefSelectionComposition $composition): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:RefSelectionComposition');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Create:RefSelectionComposition');
    }

    public function update(User $authUser, RefSelectionComposition $composition): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:RefSelectionComposition');
    }

    public function delete(User $authUser, RefSelectionComposition $composition): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Delete:RefSelectionComposition');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('DeleteAny:RefSelectionComposition');
    }
}
