<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\StudyProgramSetting;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for per-period study program curriculum settings.
 */
class StudyProgramSettingPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:StudyProgramSetting');
    }

    public function view(User $authUser, StudyProgramSetting $setting): bool
    {
        if (! $authUser->canAccessStudyProgram($setting->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:StudyProgramSetting');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:StudyProgramSetting');
    }

    public function update(User $authUser, StudyProgramSetting $setting): bool
    {
        if (! $authUser->canAccessStudyProgram($setting->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:StudyProgramSetting');
    }

    public function delete(User $authUser, StudyProgramSetting $setting): bool
    {
        if (! $authUser->canAccessStudyProgram($setting->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:StudyProgramSetting');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:StudyProgramSetting');
    }
}
