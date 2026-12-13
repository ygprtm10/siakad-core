<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefOccupation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Occupation master reference records (Pekerjaan).
 */
class RefOccupationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefOccupation');
    }

    public function view(User $authUser, RefOccupation $occupation): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefOccupation');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RefOccupation');
    }

    public function update(User $authUser, RefOccupation $occupation): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RefOccupation');
    }

    public function delete(User $authUser, RefOccupation $occupation): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RefOccupation');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RefOccupation');
    }
}
