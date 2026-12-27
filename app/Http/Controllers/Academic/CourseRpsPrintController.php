<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\Course;
use App\Models\Reference\AcademicPeriod;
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

        return $this->report($request, $user, $courseRecord);
    }

    public function forLecturer(Request $request, int $section): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value)
            && $user->canAccessPanel(Filament::getPanel('academic')) && $user->lecturer, 403);

        $period = AcademicPeriod::active()->firstOrFail();
        $class = $user->lecturer->teachingInPeriod($period->id)->findOrFail($section);
        $course = $class->course;
        abort_unless($course && ($course->rps()->exists() || $course->learningPlans()->exists()), 404);

        return $this->report($request, $user, $course);
    }

    private function report(Request $request, User $user, Course $courseRecord): Response
    {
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
