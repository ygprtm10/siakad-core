<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Broadcast;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik Portal > Broadcast records.
 */
class BroadcastPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Broadcast');
    }

    public function view(User $authUser, Broadcast $broadcast): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Broadcast');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Broadcast');
    }

    public function update(User $authUser, Broadcast $broadcast): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Broadcast');
    }

    public function delete(User $authUser, Broadcast $broadcast): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Broadcast');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Broadcast');
    }
}
