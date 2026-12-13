<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\AdmissionBroadcast;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SPMB broadcast records.
 */
class AdmissionBroadcastPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:AdmissionBroadcast');
    }

    public function view(User $authUser, AdmissionBroadcast $broadcast): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:AdmissionBroadcast');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Create:AdmissionBroadcast');
    }

    public function update(User $authUser, AdmissionBroadcast $broadcast): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:AdmissionBroadcast');
    }

    public function delete(User $authUser, AdmissionBroadcast $broadcast): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Delete:AdmissionBroadcast');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('DeleteAny:AdmissionBroadcast');
    }
}
