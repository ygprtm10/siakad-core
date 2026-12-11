<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\CreditRule;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SKS-by-IPS credit rules.
 */
class CreditRulePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:CreditRule');
    }

    public function view(User $authUser, CreditRule $creditRule): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:CreditRule');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:CreditRule');
    }

    public function update(User $authUser, CreditRule $creditRule): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:CreditRule');
    }

    public function delete(User $authUser, CreditRule $creditRule): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:CreditRule');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:CreditRule');
    }
}
