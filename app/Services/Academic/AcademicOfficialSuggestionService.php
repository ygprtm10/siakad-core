<?php

namespace App\Services\Academic;

use App\Enums\UserRole;
use App\Models\Academic\Lecturer;
use App\Models\User;

/**
 * Provides autocomplete name suggestions from active lecturers and academic staff users
 * for institutional, faculty, and study-program official fields.
 */
class AcademicOfficialSuggestionService
{
    /**
     * Build sorted, deduplicated name suggestions for university, faculty, and study program officials.
     *
     * @return list<string>
     */
    public function getNameSuggestions(bool $lecturersOnly = false): array
    {
        $lecturerNames = Lecturer::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->map(static fn (Lecturer $lecturer): string => trim($lecturer->display_name))
            ->filter();

        $roles = $lecturersOnly
            ? [UserRole::Lecturer->value]
            : [
                UserRole::SuperAdmin->value,
                UserRole::AcademicAdmin->value,
                UserRole::FacultyAdmin->value,
                UserRole::Lecturer->value,
                UserRole::AdmissionAdmin->value,
                UserRole::FinanceAdmin->value,
            ];

        $userNames = User::query()
            ->where('is_active', true)
            ->whereHas('roles', static function ($query) use ($roles): void {
                $query->whereIn('name', $roles);
            })
            ->orderBy('name')
            ->pluck('name')
            ->map(static fn (mixed $name): string => trim((string) $name))
            ->filter();

        return $lecturerNames
            ->merge($userNames)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
