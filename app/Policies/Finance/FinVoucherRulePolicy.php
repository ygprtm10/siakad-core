<?php

namespace App\Policies\Finance;

use App\Models\Finance\FinVoucherRule;
use App\Models\User;

class FinVoucherRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:FinVoucherRule');
    }

    public function view(User $user, FinVoucherRule $rule): bool
    {
        return $user->can('View:FinVoucherRule');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:FinVoucherRule');
    }

    public function update(User $user, FinVoucherRule $rule): bool
    {
        return $user->can('Update:FinVoucherRule');
    }

    public function delete(User $user, FinVoucherRule $rule): bool
    {
        return $user->can('Delete:FinVoucherRule');
    }
}
