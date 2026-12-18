<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\ServiceQuestionnaireCategory;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik service questionnaire categories.
 */
class ServiceQuestionnaireCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:ServiceQuestionnaireCategory');
    }

    public function view(User $authUser, ServiceQuestionnaireCategory $category): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:ServiceQuestionnaireCategory');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:ServiceQuestionnaireCategory');
    }

    public function update(User $authUser, ServiceQuestionnaireCategory $category): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:ServiceQuestionnaireCategory');
    }

    public function delete(User $authUser, ServiceQuestionnaireCategory $category): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:ServiceQuestionnaireCategory');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:ServiceQuestionnaireCategory');
    }
}
