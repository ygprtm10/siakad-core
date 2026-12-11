<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\Faculty;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Faculty master reference records.
 */
class FacultyPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Faculty');
    }

    public function view(User $authUser, Faculty $faculty): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Faculty');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Faculty');
    }

    public function update(User $authUser, Faculty $faculty): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Faculty');
    }

    public function delete(User $authUser, Faculty $faculty): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Faculty');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Faculty');
    }
}
