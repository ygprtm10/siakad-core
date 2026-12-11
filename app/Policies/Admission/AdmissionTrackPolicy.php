<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\AdmissionTrack;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for admission tracks.
 */
class AdmissionTrackPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:AdmissionTrack');
    }

    public function view(User $authUser, AdmissionTrack $admissionTrack): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:AdmissionTrack');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:AdmissionTrack');
    }

    public function update(User $authUser, AdmissionTrack $admissionTrack): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:AdmissionTrack');
    }

    public function delete(User $authUser, AdmissionTrack $admissionTrack): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:AdmissionTrack');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:AdmissionTrack');
    }
}
