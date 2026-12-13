<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefReportCardAssessment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SPMB report card assessment master reference records.
 */
class RefReportCardAssessmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:RefReportCardAssessment');
    }

    public function view(User $authUser, RefReportCardAssessment $assessment): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:RefReportCardAssessment');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Create:RefReportCardAssessment');
    }

    public function update(User $authUser, RefReportCardAssessment $assessment): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:RefReportCardAssessment');
    }

    public function delete(User $authUser, RefReportCardAssessment $assessment): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Delete:RefReportCardAssessment');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('DeleteAny:RefReportCardAssessment');
    }
}
