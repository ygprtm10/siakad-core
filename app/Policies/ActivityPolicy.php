<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Spatie\Activitylog\Models\Activity;

/**
 * Read-only authorization policy for Activity audit logs.
 */
class ActivityPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Activity');
    }

    public function view(User $authUser, Activity $activity): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Activity');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, Activity $activity): bool
    {
        return false;
    }

    public function delete(User $authUser, Activity $activity): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
