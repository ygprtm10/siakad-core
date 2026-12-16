<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefBuilding;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for campus building master reference records.
 */
class RefBuildingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefBuilding');
    }

    public function view(User $authUser, RefBuilding $building): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefBuilding');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefBuilding');
    }

    public function update(User $authUser, RefBuilding $building): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefBuilding');
    }

    public function delete(User $authUser, RefBuilding $building): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefBuilding');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefBuilding');
    }
}
