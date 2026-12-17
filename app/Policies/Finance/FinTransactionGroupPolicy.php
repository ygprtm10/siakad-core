<?php

namespace App\Policies\Finance;

use App\Enums\UserRole;
use App\Models\Finance\FinTransactionGroup;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for finance transaction group master reference records.
 */
class FinTransactionGroupPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('ViewAny:FinTransactionGroup');
    }

    public function view(User $authUser, FinTransactionGroup $group): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('View:FinTransactionGroup');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('Create:FinTransactionGroup');
    }

    public function update(User $authUser, FinTransactionGroup $group): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('Update:FinTransactionGroup');
    }

    public function delete(User $authUser, FinTransactionGroup $group): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('Delete:FinTransactionGroup');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('DeleteAny:FinTransactionGroup');
    }
}
