<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefIncomeBracket;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Income Bracket master reference records (Penghasilan).
 */
class RefIncomeBracketPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:RefIncomeBracket');
    }

    public function view(User $authUser, RefIncomeBracket $incomeBracket): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:RefIncomeBracket');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:RefIncomeBracket');
    }

    public function update(User $authUser, RefIncomeBracket $incomeBracket): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:RefIncomeBracket');
    }

    public function delete(User $authUser, RefIncomeBracket $incomeBracket): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:RefIncomeBracket');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:RefIncomeBracket');
    }
}
