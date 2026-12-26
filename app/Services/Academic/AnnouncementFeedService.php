<?php

namespace App\Services\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Announcement;
use App\Models\Academic\AnnouncementRecipient;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use Illuminate\Support\Collection;

class AnnouncementFeedService
{
    public function latest(User $user, string $panel): Collection
    {
        $roles = [];
        $programs = [];
        $faculties = [];
        if (! $user->is_active || $user->isExpired()) {
            return collect();
        }

        if ($panel === 'student' && $user->hasRole(UserRole::Student->value)) {
            $roles[] = AnnouncementRecipient::ROLE_STUDENT;
            $programs = Student::query()->withoutUnitScope()->where('user_id', $user->id)->pluck('study_program_id')->all();
        } elseif ($panel === 'academic') {
            if ($user->hasAnyRole(UserRole::academicStaffRoles())) {
                $roles = [AnnouncementRecipient::ROLE_ADMIN, AnnouncementRecipient::ROLE_STAFF];
                $programs = $user->assignedStudyProgramIds();
            }
            if ($user->hasRole(UserRole::Lecturer->value)) {
                $roles[] = AnnouncementRecipient::ROLE_LECTURER;
                $lecturer = Lecturer::query()->withoutUnitScope()->where('user_id', $user->id)->first();
                if ($lecturer?->homebase_program_id) {
                    $programs[] = $lecturer->homebase_program_id;
                }
                if ($lecturer?->homebase_type === Lecturer::HOMEBASE_TYPE_FACULTY) {
                    $faculties[] = $lecturer->homebase_id;
                }
            }
        }

        $query = Announcement::query()->where('is_active', true)->where('published_at', '<=', now())
            ->whereHas('recipients', fn ($q) => $q->whereIn('recipient_role', $roles));

        if ($panel !== 'academic' || ! $user->hasFullUnitAccess()) {
            $programFaculties = StudyProgram::query()->withoutUnitScope()->whereIn('id', $programs)->pluck('faculty_id');
            $query->where(fn ($q) => $q->where('unit_type', Announcement::UNIT_TYPE_UNIVERSITY)
                ->orWhere(fn ($q) => $q->where('unit_type', Announcement::UNIT_TYPE_STUDY_PROGRAM)->whereIn('unit_id', $programs))
                ->orWhere(fn ($q) => $q->where('unit_type', Announcement::UNIT_TYPE_FACULTY)
                    ->whereIn('unit_id', array_merge($faculties, $programFaculties->all()))));
        }

        return $query->orderByDesc('is_priority')->orderByDesc('published_at')->orderByDesc('id')->limit(10)->get();
    }
}
