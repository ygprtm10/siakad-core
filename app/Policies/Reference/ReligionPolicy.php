<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\Religion;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Religion master reference records.
 */
class ReligionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Religion');
    }

    public function view(User $authUser, Religion $religion): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Religion');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Religion');
    }

    public function update(User $authUser, Religion $religion): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Religion');
    }

    public function delete(User $authUser, Religion $religion): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Religion');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Religion');
    }
}
