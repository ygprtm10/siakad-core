<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SPMB admission track master reference records.
 */
class RefAdmissionTrackPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:RefAdmissionTrack');
    }

    public function view(User $authUser, RefAdmissionTrack $track): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:RefAdmissionTrack');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Create:RefAdmissionTrack');
    }

    public function update(User $authUser, RefAdmissionTrack $track): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:RefAdmissionTrack');
    }

    public function delete(User $authUser, RefAdmissionTrack $track): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Delete:RefAdmissionTrack');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('DeleteAny:RefAdmissionTrack');
    }
}
