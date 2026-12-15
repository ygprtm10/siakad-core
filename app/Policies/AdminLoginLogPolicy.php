<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Gate\AdminLoginLog;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Read-only authorization policy for Admin Login Logs (Log > Log Login).
 */
class AdminLoginLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:AdminLoginLog');
    }

    public function view(User $authUser, AdminLoginLog $loginLog): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:AdminLoginLog')
            || $authUser->can('ViewAny:AdminLoginLog');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, AdminLoginLog $loginLog): bool
    {
        return false;
    }

    public function delete(User $authUser, AdminLoginLog $loginLog): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
