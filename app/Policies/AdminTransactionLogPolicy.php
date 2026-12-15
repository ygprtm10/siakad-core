<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Gate\AdminTransactionLog;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Read-only authorization policy for Admin Transaction Logs (Log > Log Transaksi).
 */
class AdminTransactionLogPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:AdminTransactionLog');
    }

    public function view(User $authUser, AdminTransactionLog $transactionLog): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:AdminTransactionLog')
            || $authUser->can('ViewAny:AdminTransactionLog');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, AdminTransactionLog $transactionLog): bool
    {
        return false;
    }

    public function delete(User $authUser, AdminTransactionLog $transactionLog): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
