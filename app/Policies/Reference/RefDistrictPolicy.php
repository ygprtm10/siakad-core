<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefDistrict;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for District master reference records (Kecamatan).
 */
class RefDistrictPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefDistrict');
    }

    public function view(User $authUser, RefDistrict $district): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefDistrict');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RefDistrict');
    }

    public function update(User $authUser, RefDistrict $district): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RefDistrict');
    }

    public function delete(User $authUser, RefDistrict $district): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RefDistrict');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RefDistrict');
    }
}
