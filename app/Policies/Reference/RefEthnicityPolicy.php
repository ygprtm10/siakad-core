<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefEthnicity;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Ethnicity master reference records (Suku).
 */
class RefEthnicityPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefEthnicity');
    }

    public function view(User $authUser, RefEthnicity $ethnicity): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefEthnicity');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RefEthnicity');
    }

    public function update(User $authUser, RefEthnicity $ethnicity): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RefEthnicity');
    }

    public function delete(User $authUser, RefEthnicity $ethnicity): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RefEthnicity');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RefEthnicity');
    }
}
