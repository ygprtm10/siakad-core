<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RegistrationType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for RegistrationType master reference records.
 */
class RegistrationTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RegistrationType');
    }

    public function view(User $authUser, RegistrationType $registrationType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RegistrationType');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RegistrationType');
    }

    public function update(User $authUser, RegistrationType $registrationType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RegistrationType');
    }

    public function delete(User $authUser, RegistrationType $registrationType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RegistrationType');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RegistrationType');
    }
}
