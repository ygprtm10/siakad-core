<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefMeetingType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for meeting type master reference records.
 */
class RefMeetingTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefMeetingType');
    }

    public function view(User $authUser, RefMeetingType $meetingType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefMeetingType');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Create:RefMeetingType');
    }

    public function update(User $authUser, RefMeetingType $meetingType): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Update:RefMeetingType');
    }

    public function delete(User $authUser, RefMeetingType $meetingType): bool
    {
        if ($meetingType->is_system) {
            return false;
        }

        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('Delete:RefMeetingType');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('DeleteAny:RefMeetingType');
    }
}
