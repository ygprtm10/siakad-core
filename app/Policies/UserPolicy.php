<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for User management in the admin panel.
 */
class UserPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:User');
    }

    public function view(User $authUser, User $user): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:User');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:User');
    }

    public function update(User $authUser, User $user): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:User');
    }

    public function delete(User $authUser, User $user): bool
    {
        if ($authUser->is($user)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:User');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:User');
    }
}
