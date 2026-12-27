<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Reference\AcademicPeriod;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LecturerClassReportController
{
    public function __invoke(Request $request, int $section, string $report): Response
    {
        $user = $request->user();
        abort_unless($user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value)
            && $user->canAccessPanel(Filament::getPanel('academic')) && $user->lecturer, 403);

        $period = AcademicPeriod::active()->firstOrFail();
        $class = $user->lecturer->teachingInPeriod($period->id)->with('course')->findOrFail($section);
        $items = $class->studyPlanItems()->whereHas('studyPlan', fn ($query) => $query
            ->where('academic_period_id', $period->id)->where('status', StudyPlanStatus::Approved->value))
            ->with('studyPlan.student')->get()->sortBy('studyPlan.student.full_name');

        $meetings = $report === 'attendance' ? $class->meetings()->with('attendances')->get() : collect();
        $totals = $meetings->flatMap->attendances->groupBy('student_id')
            ->map(fn ($records) => $records->countBy(fn ($record) => $record->status->value));
        $statuses = AttendanceStatus::cases();

        return response()->view('reports.academic.lecturer-class',
            compact('period', 'class', 'items', 'report', 'meetings', 'totals', 'statuses'))
            ->header('Cache-Control', 'private, no-store');
    }
}
