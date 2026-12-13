<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefCountry;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Country master reference records (Negara).
 */
class RefCountryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefCountry');
    }

    public function view(User $authUser, RefCountry $country): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefCountry');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RefCountry');
    }

    public function update(User $authUser, RefCountry $country): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RefCountry');
    }

    public function delete(User $authUser, RefCountry $country): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RefCountry');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RefCountry');
    }
}
