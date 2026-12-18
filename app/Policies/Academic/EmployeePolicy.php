<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Employee;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik Portal > Pegawai (Employee) records
 * honoring both Employee and legacy Lecturer permissions plus study program unit scopes.
 */
class EmployeePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:Employee')
            || $authUser->can('ViewAny:Lecturer');
    }

    public function view(User $authUser, Employee $employee): bool
    {
        if (! $this->canAccessEmployeeUnit($authUser, $employee)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:Employee')
            || $authUser->can('View:Lecturer');
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:Employee')
            || $authUser->can('Create:Lecturer');
    }

    public function update(User $authUser, Employee $employee): bool
    {
        if (! $this->canAccessEmployeeUnit($authUser, $employee)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:Employee')
            || $authUser->can('Update:Lecturer');
    }

    public function delete(User $authUser, Employee $employee): bool
    {
        if (! $this->canAccessEmployeeUnit($authUser, $employee)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:Employee')
            || $authUser->can('Delete:Lecturer');
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:Employee')
            || $authUser->can('DeleteAny:Lecturer');
    }

    /**
     * Evaluate whether the authenticated user can access the employee's hierarchical homebase unit.
     */
    private function canAccessEmployeeUnit(User $authUser, Employee $employee): bool
    {
        if ($authUser->hasFullUnitAccess()) {
            return true;
        }

        if ($employee->homebase_program_id !== null) {
            return $authUser->canAccessStudyProgram((int) $employee->homebase_program_id);
        }

        if ($employee->homebase_type === Employee::HOMEBASE_TYPE_FACULTY && $employee->homebase_id !== null) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', (int) $employee->homebase_id)
                ->whereIn('id', $authUser->assignedStudyProgramIds())
                ->exists();
        }

        return false;
    }
}
