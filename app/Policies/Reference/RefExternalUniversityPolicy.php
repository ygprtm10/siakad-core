<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefExternalUniversity;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for external university master reference records.
 */
class RefExternalUniversityPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefExternalUniversity');
    }

    public function view(User $authUser, RefExternalUniversity $externalUniversity): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefExternalUniversity');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefExternalUniversity');
    }

    public function update(User $authUser, RefExternalUniversity $externalUniversity): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefExternalUniversity');
    }

    public function delete(User $authUser, RefExternalUniversity $externalUniversity): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefExternalUniversity');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefExternalUniversity');
    }
}
