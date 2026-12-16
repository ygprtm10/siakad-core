<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefLearningSystem;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SPMB learning system master reference records.
 */
class RefLearningSystemPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefLearningSystem');
    }

    public function view(User $authUser, RefLearningSystem $learningSystem): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefLearningSystem');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefLearningSystem');
    }

    public function update(User $authUser, RefLearningSystem $learningSystem): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefLearningSystem');
    }

    public function delete(User $authUser, RefLearningSystem $learningSystem): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefLearningSystem');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefLearningSystem');
    }
}
