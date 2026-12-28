<?php

namespace App\Http\Controllers\Academic;

use App\Enums\AttendanceStatus;
use App\Enums\StudyPlanStatus;
use App\Enums\UserRole;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\AttendanceService;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Finance\AcademicBlockingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LecturerClassReportController
{
    public function __invoke(Request $request, int $section, string $report): Response|StreamedResponse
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

        $format = $request->query('format', 'html');
        abort_unless(in_array($format, ['html', 'pdf', 'xlsx'], true), 422);
        $filename = "lecturer-{$section}-{$report}";
        if ($format === 'xlsx') {
            [$headers, $rows] = $this->spreadsheetData($report, $items, $meetings, $totals, $statuses, $blocked);
            $response = app(AcademicClassReportService::class)->streamExcelExport(
                __('lecturer_home.report_'.$report), $headers, $rows, $filename.'.xlsx'
            );
            $response->headers->set('Cache-Control', 'private, no-store');
            return $response;
        }

        $data = compact('period', 'class', 'items', 'report', 'meetings', 'totals', 'statuses', 'blocked');
        if ($format === 'pdf') {
            return Pdf::loadView('reports.academic.lecturer-class', $data + ['isPdf' => true])
                ->setPaper('a4', 'landscape')->download($filename.'.pdf')
                ->header('Cache-Control', 'private, no-store');
        }

        return response()->view('reports.academic.lecturer-class', $data)
            ->header('Cache-Control', 'private, no-store');
    }

    private function spreadsheetData($report, $items, $meetings, $totals, $statuses, $blocked): array
    {
        $headers = ['NIM', __('lecturer_home.students')];
        $rows = [];
        if ($report === 'meetings') {
            return [
                [__('lecturer_home.meetings'), __('academic.attendance.fields.meeting_date'), __('academic.attendance.fields.topic'), __('academic.attendance.fields.notes')],
                $meetings->map(fn ($meeting) => [$meeting->meeting_number, $meeting->meeting_date?->toDateString(), $meeting->topic, $meeting->notes])->all(),
            ];
        }
        if ($report === 'blocked') {
            $headers = [...$headers, __('lecturer_home.attendance'), __('lecturer_home.missing'), __('lecturer_home.cause')];
            foreach ($blocked as $row) {
                $rows[] = [$row['student']?->nim, $row['student']?->full_name,
                    $row['summary']['attendance_percentage'], $row['missing'],
                    implode(', ', array_filter([
                        ! $row['summary']['is_exam_eligible'] ? __('lecturer_home.low_attendance', ['minimum' => $row['summary']['min_required_percentage']]) : null,
                        $row['hold'] ? __('lecturer_home.card_hold') : null,
                    ]))];
            }
            return [$headers, $rows];
        }
        if ($report === 'attendance') {
            $headers = [...$headers, ...array_map(fn ($status) => $status->getLabel(), $statuses), __('lecturer_home.missing')];
        } elseif ($report === 'grades') {
            foreach (['attendance', 'assignment', 'midterm', 'final'] as $key) {
                $headers[] = __('academic.grades.components.'.$key);
            }
            foreach (['numeric_score', 'grade_letter', 'is_locked'] as $key) {
                $headers[] = __('academic.grades.fields.'.$key);
            }
        }
        foreach ($items as $item) {
            $row = [$item->studyPlan->student?->nim, $item->studyPlan->student?->full_name];
            if ($report === 'attendance') {
                $counts = $totals->get($item->studyPlan->student_id, collect());
                foreach ($statuses as $status) {
                    $row[] = $counts->get($status->value, 0);
                }
                $row[] = $meetings->count() - $counts->sum();
            } elseif ($report === 'grades') {
                foreach (['attendance_score', 'assignment_score', 'midterm_score', 'final_score', 'numeric_score', 'grade_letter'] as $field) {
                    $row[] = $item->$field;
                }
                $row[] = __('academic.lecturer_portal.grading.'.($item->is_grade_locked ? 'status_finalized' : 'status_draft'));
            }
            $rows[] = $row;
        }
        return [$headers, $rows];
    }
}
