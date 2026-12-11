<?php

namespace App\Policies\Admission;

use App\Enums\UserRole;
use App\Models\Admission\Applicant;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for admission applicant management and 2-stage enrollment actions.
 */
class ApplicantPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:Applicant');
    }

    public function view(User $authUser, Applicant $applicant): bool
    {
        if ($applicant->user_id === $authUser->getKey()) {
            return true;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:Applicant');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:Applicant');
    }

    public function update(User $authUser, Applicant $applicant): bool
    {
        if ($applicant->user_id === $authUser->getKey() && $applicant->isEditableByApplicant()) {
            return true;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:Applicant');
    }

    public function delete(User $authUser, Applicant $applicant): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:Applicant');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:Applicant');
    }
}
