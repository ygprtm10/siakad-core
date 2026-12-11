<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for AcademicPeriod master reference records.
 */
class AcademicPeriodPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:AcademicPeriod');
    }

    public function view(User $authUser, AcademicPeriod $academicPeriod): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:AcademicPeriod');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:AcademicPeriod');
    }

    public function update(User $authUser, AcademicPeriod $academicPeriod): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:AcademicPeriod');
    }

    public function delete(User $authUser, AcademicPeriod $academicPeriod): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:AcademicPeriod');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:AcademicPeriod');
    }
}
