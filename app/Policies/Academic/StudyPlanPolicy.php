<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\StudyPlan;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for student study plans (KRS) with study program unit scope enforcement.
 */
class StudyPlanPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:StudyPlan');
    }

    public function view(User $authUser, StudyPlan $studyPlan): bool
    {
        $student = $studyPlan->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:StudyPlan');
    }

    public function update(User $authUser, StudyPlan $studyPlan): bool
    {
        $student = $studyPlan->student;

        if ($student === null || ! $authUser->canAccessStudyProgram($student->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:StudyPlan');
    }
}
