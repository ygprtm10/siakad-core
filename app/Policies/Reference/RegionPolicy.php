<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\Region;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Region master reference records.
 */
class RegionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Region');
    }

    public function view(User $authUser, Region $region): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Region');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Region');
    }

    public function update(User $authUser, Region $region): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Region');
    }

    public function delete(User $authUser, Region $region): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Region');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Region');
    }
}
