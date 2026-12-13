<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\AdmissionInterest;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Read-only authorization policy allowing PMB staff and super admins to inspect prospective interest leads.
 */
class AdmissionInterestPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:AdmissionInterest')
            || $authUser->can('ViewAny:Applicant');
    }

    public function view(User $authUser, AdmissionInterest $admissionInterest): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:AdmissionInterest')
            || $authUser->can('View:Applicant');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, AdmissionInterest $admissionInterest): bool
    {
        return false;
    }

    public function delete(User $authUser, AdmissionInterest $admissionInterest): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
