<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Announcement;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik Portal > Pengumuman (Announcement) records.
 */
class AnnouncementPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Announcement');
    }

    public function view(User $authUser, Announcement $announcement): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Announcement');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Announcement');
    }

    public function update(User $authUser, Announcement $announcement): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Announcement');
    }

    public function delete(User $authUser, Announcement $announcement): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Announcement');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Announcement');
    }
}
