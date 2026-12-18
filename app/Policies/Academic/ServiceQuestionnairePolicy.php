<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\ServiceQuestionnaire;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik service questionnaires.
 */
class ServiceQuestionnairePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:ServiceQuestionnaire');
    }

    public function view(User $authUser, ServiceQuestionnaire $questionnaire): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:ServiceQuestionnaire');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:ServiceQuestionnaire');
    }

    public function update(User $authUser, ServiceQuestionnaire $questionnaire): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:ServiceQuestionnaire');
    }

    public function delete(User $authUser, ServiceQuestionnaire $questionnaire): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:ServiceQuestionnaire');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:ServiceQuestionnaire');
    }
}
