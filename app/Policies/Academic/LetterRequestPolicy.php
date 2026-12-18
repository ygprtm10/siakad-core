<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\LetterRequest;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik Portal > Pengajuan Surat (LetterRequest) records.
 */
class LetterRequestPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('ViewAny:LetterRequest');
    }

    public function view(User $authUser, LetterRequest $letterRequest): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('View:LetterRequest');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Create:LetterRequest');
    }

    public function update(User $authUser, LetterRequest $letterRequest): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Update:LetterRequest');
    }

    public function delete(User $authUser, LetterRequest $letterRequest): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('Delete:LetterRequest');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value) || $authUser->can('DeleteAny:LetterRequest');
    }
}
