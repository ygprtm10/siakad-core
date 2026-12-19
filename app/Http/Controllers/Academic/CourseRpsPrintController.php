<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\Course;
use App\Models\User;
use App\Services\Academic\CourseRpsPrintDataService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 controller for Laporan RPS Mata Kuliah (SEVIMA rep-rps).
 */
class CourseRpsPrintController extends Controller
{
    public function __construct(
        private readonly CourseRpsPrintDataService $courseRpsPrintDataService,
    ) {}

    /**
     * Render the formal printable A4 RPS document for the requested course.
     */
    public function show(Request $request, int $course): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('View:Course')
                && ! $user->can('ViewAny:Course')
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $courseRecord = Course::query()
            ->withoutUnitScope()
            ->findOrFail($course);

        if (! $user->hasFullUnitAccess() && ! $user->canAccessStudyProgram((int) $courseRecord->study_program_id)) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $report = $this->courseRpsPrintDataService->buildForCourse($courseRecord);

        return response()->view('reports.academic.course-rps', [
            'report' => $report,
        ]);
    }
}
