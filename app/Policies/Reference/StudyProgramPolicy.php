<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for StudyProgram master reference records with unit scope enforcement.
 */
class StudyProgramPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:StudyProgram');
    }

    public function view(User $authUser, StudyProgram $studyProgram): bool
    {
        if (! $authUser->canAccessStudyProgram($studyProgram->getKey())) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:StudyProgram');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:StudyProgram');
    }

    public function update(User $authUser, StudyProgram $studyProgram): bool
    {
        if (! $authUser->canAccessStudyProgram($studyProgram->getKey())) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:StudyProgram');
    }

    public function delete(User $authUser, StudyProgram $studyProgram): bool
    {
        if (! $authUser->canAccessStudyProgram($studyProgram->getKey())) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:StudyProgram');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:StudyProgram');
    }
}
