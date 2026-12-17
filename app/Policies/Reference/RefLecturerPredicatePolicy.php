<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefLecturerPredicate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for lecturer predicate reference records.
 */
class RefLecturerPredicatePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefLecturerPredicate');
    }

    public function view(User $authUser, RefLecturerPredicate $lecturerPredicate): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefLecturerPredicate');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefLecturerPredicate');
    }

    public function update(User $authUser, RefLecturerPredicate $lecturerPredicate): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefLecturerPredicate');
    }

    public function delete(User $authUser, RefLecturerPredicate $lecturerPredicate): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefLecturerPredicate');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefLecturerPredicate');
    }
}
