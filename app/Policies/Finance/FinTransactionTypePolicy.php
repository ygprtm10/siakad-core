<?php

namespace App\Policies\Finance;

use App\Enums\UserRole;
use App\Models\Finance\FinTransactionType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Read-only authorization policy for finance transaction type master reference records.
 */
class FinTransactionTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('ViewAny:FinTransactionType');
    }

    public function view(User $authUser, FinTransactionType $transactionType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('View:FinTransactionType');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, FinTransactionType $transactionType): bool
    {
        return false;
    }

    public function delete(User $authUser, FinTransactionType $transactionType): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
