<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefRequirementType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for system-locked SPMB requirement type constants.
 * Creation and deletion are permanently disabled to preserve system constants.
 */
class RefRequirementTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('ViewAny:RefRequirementType');
    }

    public function view(User $authUser, RefRequirementType $requirementType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('View:RefRequirementType');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, RefRequirementType $requirementType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AdmissionAdmin->value])
            || $authUser->can('Update:RefRequirementType');
    }

    public function delete(User $authUser, RefRequirementType $requirementType): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
