<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\LetterTemplate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik correspondence letter templates.
 */
class LetterTemplatePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:LetterTemplate');
    }

    public function view(User $authUser, LetterTemplate $letterTemplate): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:LetterTemplate');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:LetterTemplate');
    }

    public function update(User $authUser, LetterTemplate $letterTemplate): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:LetterTemplate');
    }

    public function delete(User $authUser, LetterTemplate $letterTemplate): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:LetterTemplate');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:LetterTemplate');
    }
}
