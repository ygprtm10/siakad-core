<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\ServiceQuestionnaireAnswerType;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik service questionnaire answer types.
 */
class ServiceQuestionnaireAnswerTypePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:ServiceQuestionnaireAnswerType');
    }

    public function view(User $authUser, ServiceQuestionnaireAnswerType $answerType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:ServiceQuestionnaireAnswerType');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:ServiceQuestionnaireAnswerType');
    }

    public function update(User $authUser, ServiceQuestionnaireAnswerType $answerType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:ServiceQuestionnaireAnswerType');
    }

    public function delete(User $authUser, ServiceQuestionnaireAnswerType $answerType): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:ServiceQuestionnaireAnswerType');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:ServiceQuestionnaireAnswerType');
    }
}
