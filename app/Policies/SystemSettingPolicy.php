<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Gate\SystemSetting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SystemSetting records managed in /admin/ms-setting.
 */
class SystemSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:SystemSetting');
    }

    public function view(User $authUser, SystemSetting $setting): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:SystemSetting');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, SystemSetting $setting): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:SystemSetting');
    }

    public function delete(User $authUser, SystemSetting $setting): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
