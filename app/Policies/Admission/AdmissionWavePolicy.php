<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\AdmissionWave;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for admission waves.
 */
class AdmissionWavePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:AdmissionWave');
    }

    public function view(User $authUser, AdmissionWave $admissionWave): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:AdmissionWave');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:AdmissionWave');
    }

    public function update(User $authUser, AdmissionWave $admissionWave): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:AdmissionWave');
    }

    public function delete(User $authUser, AdmissionWave $admissionWave): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:AdmissionWave');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:AdmissionWave');
    }
}
