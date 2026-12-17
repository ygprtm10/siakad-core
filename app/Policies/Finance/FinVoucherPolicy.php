<?php

namespace App\Policies\Finance;

use App\Models\Finance\FinVoucher;
use App\Models\User;

class FinVoucherPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:FinVoucher');
    }

    public function view(User $user, FinVoucher $voucher): bool
    {
        return $user->can('View:FinVoucher');
    }

    public function create(User $user): bool
    {
        return $user->can('Create:FinVoucher');
    }

    public function update(User $user, FinVoucher $voucher): bool
    {
        return $user->can('Update:FinVoucher');
    }

    public function delete(User $user, FinVoucher $voucher): bool
    {
        return $user->can('Delete:FinVoucher');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:FinVoucher');
    }
}
