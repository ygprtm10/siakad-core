<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefScienceField;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for science field master reference records.
 */
class RefScienceFieldPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefScienceField');
    }

    public function view(User $authUser, RefScienceField $scienceField): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefScienceField');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefScienceField');
    }

    public function update(User $authUser, RefScienceField $scienceField): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefScienceField');
    }

    public function delete(User $authUser, RefScienceField $scienceField): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefScienceField');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefScienceField');
    }
}
