<?php

namespace App\Policies\Academic;

use App\Enums\UserRole;
use App\Models\Academic\LectureClassSession;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Authorization policy for SIM Akademik Perkuliahan > Data Kelas > Jadwal & Presensi
 * enforcing owning lecture class study program unit scopes for non-superadmin staff.
 */
class LectureClassSessionPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $authUser): bool
    {
        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('ViewAny:LectureClassSession')
            || $authUser->can('ViewAny:LectureClass')
            || $authUser->can('ViewAny:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
                UserRole::Lecturer->value,
            ]);
    }

    public function view(User $authUser, LectureClassSession $session): bool
    {
        $studyProgramId = $session->lectureClass?->study_program_id;

        if ($studyProgramId !== null && ! $authUser->canAccessStudyProgram((int) $studyProgramId)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('View:LectureClassSession')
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
        return false;
    }

    public function update(User $authUser, LectureClassSession $session): bool
    {
        $studyProgramId = $session->lectureClass?->study_program_id;

        if ($studyProgramId !== null && ! $authUser->canAccessStudyProgram((int) $studyProgramId)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Update:LectureClassSession')
            || $authUser->can('Update:LectureClass')
            || $authUser->can('Update:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
                UserRole::Lecturer->value,
            ]);
    }

    public function delete(User $authUser, LectureClassSession $session): bool
    {
        $studyProgramId = $session->lectureClass?->study_program_id;

        if ($studyProgramId !== null && ! $authUser->canAccessStudyProgram((int) $studyProgramId)) {
            return false;
        }

        return $authUser->hasRole(UserRole::SuperAdmin->value)
            || $authUser->can('Delete:LectureClassSession')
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
            || $authUser->can('DeleteAny:LectureClassSession')
            || $authUser->can('DeleteAny:LectureClass')
            || $authUser->can('DeleteAny:CourseClass')
            || $authUser->hasAnyRole([
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
            ]);
    }
}
