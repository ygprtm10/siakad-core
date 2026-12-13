<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefAlmamaterSize;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Almamater Size master reference records (Jas Almamater).
 */
class RefAlmamaterSizePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefAlmamaterSize');
    }

    public function view(User $authUser, RefAlmamaterSize $almamaterSize): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefAlmamaterSize');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RefAlmamaterSize');
    }

    public function update(User $authUser, RefAlmamaterSize $almamaterSize): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RefAlmamaterSize');
    }

    public function delete(User $authUser, RefAlmamaterSize $almamaterSize): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RefAlmamaterSize');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RefAlmamaterSize');
    }
}
