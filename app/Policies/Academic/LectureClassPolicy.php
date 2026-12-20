<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\LectureClass;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah
 * enforcing study program unit scopes for non-superadmin staff.
 */
class LectureClassPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:LectureClass')
            || $authUser->can('ViewAny:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
                UserRole::Lecturer->value,
            ]);
    }

    public function view(User $authUser, LectureClass $lectureClass): bool
    {
        if (! $authUser->canAccessStudyProgram($lectureClass->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:LectureClass')
            || $authUser->can('View:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
                UserRole::Lecturer->value,
            ]);
    }

    public function create(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Create:LectureClass')
            || $authUser->can('Create:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function update(User $authUser, LectureClass $lectureClass): bool
    {
        if (! $authUser->canAccessStudyProgram($lectureClass->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:LectureClass')
            || $authUser->can('Update:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function delete(User $authUser, LectureClass $lectureClass): bool
    {
        if (! $authUser->canAccessStudyProgram($lectureClass->study_program_id)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:LectureClass')
            || $authUser->can('Delete:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }

    public function deleteAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('DeleteAny:LectureClass')
            || $authUser->can('DeleteAny:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }
}
