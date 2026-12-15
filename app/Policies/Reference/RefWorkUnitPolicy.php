<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefWorkUnit;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Strictly read-only authorization policy for hierarchical work units (ref_work_units).
 */
class RefWorkUnitPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefWorkUnit');
    }

    public function view(User $authUser, RefWorkUnit $workUnit): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefWorkUnit');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, RefWorkUnit $workUnit): bool
    {
        return false;
    }

    public function delete(User $authUser, RefWorkUnit $workUnit): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
