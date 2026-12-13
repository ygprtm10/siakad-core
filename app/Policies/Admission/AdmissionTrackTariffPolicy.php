<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\AdmissionTrackTariff;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for registration period form tariffs.
 */
class AdmissionTrackTariffPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:AdmissionTrack');
    }

    public function view(User $authUser, AdmissionTrackTariff $tariff): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:AdmissionTrack');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Create:AdmissionTrack')
            || $authUser->can('Update:AdmissionTrack');
    }

    public function update(User $authUser, AdmissionTrackTariff $tariff): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:AdmissionTrack');
    }

    public function delete(User $authUser, AdmissionTrackTariff $tariff): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Delete:AdmissionTrack')
            || $authUser->can('Update:AdmissionTrack');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('DeleteAny:AdmissionTrack')
            || $authUser->can('Update:AdmissionTrack');
    }
}
