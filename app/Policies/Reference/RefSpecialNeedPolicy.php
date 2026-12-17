<?php

namespace App\Policies\Reference;

use App\Enums\UserRole;
use App\Models\Reference\RefSpecialNeed;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Strictly read-only authorization policy for PDDikti / Neo Feeder special needs reference records.
 */
class RefSpecialNeedPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('ViewAny:RefSpecialNeed');
    }

    public function view(User $authUser, RefSpecialNeed $specialNeed): bool
    {
        return $authUser->hasRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value])
            || $authUser->can('View:RefSpecialNeed');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, RefSpecialNeed $specialNeed): bool
    {
        return false;
    }

    public function delete(User $authUser, RefSpecialNeed $specialNeed): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
