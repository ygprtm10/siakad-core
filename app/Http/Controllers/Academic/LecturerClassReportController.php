<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\AttendanceService;
use App\Services\Finance\AcademicBlockingService;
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

        $meetings = in_array($report, ['attendance', 'blocked'], true) ? $class->meetings()->with('attendances')->get() : collect();
        if ($report === 'meetings') {
            $meetings = $class->meetings()->orderBy('meeting_number')->get();
        }
        $totals = ($report === 'meetings' ? collect() : $meetings->flatMap->attendances)->groupBy('student_id')
            ->map(fn ($records) => $records->countBy(fn ($record) => $record->status->value));
        $statuses = AttendanceStatus::cases();
        $blocked = [];
        if ($report === 'blocked') {
            $attendance = app(AttendanceService::class);
            $holds = app(AcademicBlockingService::class)
                ->blockedExamCardStudentIds($items->pluck('studyPlan.student_id'), $period)->flip();

            foreach ($items as $item) {
                $id = $item->studyPlan->student_id;
                $counts = $totals->get($id, collect());
                $present = $counts->get(AttendanceStatus::Present->value, 0);
                $summary = $attendance->examAttendance($present, $meetings->count());
                if (! $summary['is_exam_eligible'] || $holds->has($id)) {
                    $blocked[] = [
                        'student' => $item->studyPlan->student,
                        'summary' => $summary,
                        'hold' => $holds->has($id),
                        'missing' => $meetings->count() - $counts->sum(),
                    ];
                }
            }
        }

        return response()->view('reports.academic.lecturer-class',
            compact('period', 'class', 'items', 'report', 'meetings', 'totals', 'statuses', 'blocked'))
            ->header('Cache-Control', 'private, no-store');
    }
}
