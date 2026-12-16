<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefUniversityEducationLevel;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for university education level master reference records.
 */
class RefUniversityEducationLevelPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefUniversityEducationLevel');
    }

    public function view(User $authUser, RefUniversityEducationLevel $level): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefUniversityEducationLevel');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefUniversityEducationLevel');
    }

    public function update(User $authUser, RefUniversityEducationLevel $level): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefUniversityEducationLevel');
    }

    public function delete(User $authUser, RefUniversityEducationLevel $level): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefUniversityEducationLevel');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefUniversityEducationLevel');
    }
}
