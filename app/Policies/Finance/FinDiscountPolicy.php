<?php

namespace App\Policies\Finance;

use App\Models\Finance\FinDiscount;
use App\Models\User;

/**
 * Controls discount maintenance and spreadsheet imports through finance permissions.
 */
class FinDiscountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:FinDiscount');
    }

    public function view(User $user, FinDiscount $discount): bool
    {
        return $user->can('View:FinDiscount');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:FinDiscount');
    }

    public function update(User $user, FinDiscount $discount): bool
    {
        return $user->can('Update:FinDiscount');
    }

    public function delete(User $user, FinDiscount $discount): bool
    {
        return $user->can('Delete:FinDiscount');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:FinDiscount');
    }
}
