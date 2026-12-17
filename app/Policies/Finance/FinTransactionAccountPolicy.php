<?php

namespace App\Policies\Finance;

use App\Enums\UserRole;
use App\Models\Finance\FinTransactionAccount;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for finance transaction account master reference records.
 */
class FinTransactionAccountPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('ViewAny:FinTransactionAccount');
    }

    public function view(User $authUser, FinTransactionAccount $account): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('View:FinTransactionAccount');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('Create:FinTransactionAccount');
    }

    public function update(User $authUser, FinTransactionAccount $account): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('Update:FinTransactionAccount');
    }

    public function delete(User $authUser, FinTransactionAccount $account): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('Delete:FinTransactionAccount');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('DeleteAny:FinTransactionAccount');
    }
}
