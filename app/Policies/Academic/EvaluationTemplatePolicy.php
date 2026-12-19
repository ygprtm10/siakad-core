<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\EvaluationTemplate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for Evaluation Templates (Template Evaluasi) with study program unit scope enforcement.
 */
class EvaluationTemplatePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:EvaluationTemplate')
            || $authUser->can('ViewAny:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function view(User $authUser, EvaluationTemplate $template): bool
    {
        if (! $authUser->canAccessStudyProgram($template->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:EvaluationTemplate')
            || $authUser->can('View:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:EvaluationTemplate')
            || $authUser->can('Create:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function update(User $authUser, EvaluationTemplate $template): bool
    {
        if (! $authUser->canAccessStudyProgram($template->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:EvaluationTemplate')
            || $authUser->can('Update:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function delete(User $authUser, EvaluationTemplate $template): bool
    {
        if (! $authUser->canAccessStudyProgram($template->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:EvaluationTemplate')
            || $authUser->can('Delete:Curriculum')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:EvaluationTemplate')
            || $authUser->can('DeleteAny:Curriculum')
            || $authUser->hasRole(UserRole::AcademicAdmin->value);
    }
}
