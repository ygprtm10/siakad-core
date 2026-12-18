<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\AdvisorConsultation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Read-only authorization policy for SIM Akademik Portal > Konsultasi
 * (AdvisorConsultation) monitoring records.
 */
class AdvisorConsultationPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:AdvisorConsultation');
    }

    public function view(User $authUser, AdvisorConsultation $advisorConsultation): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:AdvisorConsultation');
    }

    public function create(User $authUser): bool
    {
        return false;
    }

    public function update(User $authUser, AdvisorConsultation $advisorConsultation): bool
    {
        return false;
    }

    public function delete(User $authUser, AdvisorConsultation $advisorConsultation): bool
    {
        return false;
    }

    public function deleteAny(User $authUser): bool
    {
        return false;
    }
}
