<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefAcademicCalendar;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for academic calendar master reference records.
 */
class RefAcademicCalendarPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefAcademicCalendar');
    }

    public function view(User $authUser, RefAcademicCalendar $academicCalendar): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefAcademicCalendar');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefAcademicCalendar');
    }

    public function update(User $authUser, RefAcademicCalendar $academicCalendar): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefAcademicCalendar');
    }

    public function delete(User $authUser, RefAcademicCalendar $academicCalendar): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefAcademicCalendar');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefAcademicCalendar');
    }
}
