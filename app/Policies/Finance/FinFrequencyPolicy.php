<?php

namespace App\Policies\Finance;

use App\Enums\UserRole;
use App\Models\Finance\FinFrequency;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Read-only authorization policy for finance billing frequency master reference records.
 */
class FinFrequencyPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('ViewAny:FinFrequency');
    }

    public function view(User $authUser, FinFrequency $frequency): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::FinanceAdmin->value])
            || $authUser->can('View:FinFrequency');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, FinFrequency $frequency): bool
    {
        return false;
    }

    public function delete(User $authUser, FinFrequency $frequency): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
