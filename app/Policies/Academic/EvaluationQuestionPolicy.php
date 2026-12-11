<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\EvaluationQuestion;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for static compact EDOM evaluation questions.
 */
class EvaluationQuestionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:EvaluationQuestion');
    }

    public function view(User $authUser, EvaluationQuestion $question): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:EvaluationQuestion');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:EvaluationQuestion');
    }

    public function update(User $authUser, EvaluationQuestion $question): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:EvaluationQuestion');
    }

    public function delete(User $authUser, EvaluationQuestion $question): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:EvaluationQuestion');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:EvaluationQuestion');
    }
}
