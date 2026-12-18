<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\Employee;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\EmployeeScheduleService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves the clean printable A4 Employee Teaching Schedule (rep-jadwalmengajar) and
 * Lecture Schedule (rep-jadwalajar) views under authenticated SIM Akademik (/academic) access.
 */
class EmployeeSchedulePrintController extends Controller
{
    public function __construct(
        private readonly EmployeeScheduleService $employeeScheduleService,
    ) {}

    /**
     * Render printable A4 Jadwal Mengajar (rep-jadwalmengajar).
     */
    public function teachingSchedule(Request $request, int $employee): Response
    {
        $employeeRecord = $this->resolveAuthorizedEmployee($request, $employee);
        $rawPeriodId = $request->query('period_id');
        $periodId = is_numeric($rawPeriodId) ? (int) $rawPeriodId : null;

        $payload = $this->employeeScheduleService->buildTeachingSchedulePrintPayload(
            employee: $employeeRecord,
            periodId: $periodId,
        );

        return response()->view('reports.academic.employee-teaching-schedule', [
            'report' => $payload,
        ]);
    }

    /**
     * Render printable A4 Jadwal Perkuliahan (rep-jadwalajar).
     */
    public function lectureSchedule(Request $request, int $employee): Response
    {
        $employeeRecord = $this->resolveAuthorizedEmployee($request, $employee);
        $rawPeriodId = $request->query('period_id');
        $periodId = is_numeric($rawPeriodId) ? (int) $rawPeriodId : null;
        $rawSessionDate = $request->query('session_date');
        $sessionDate = is_string($rawSessionDate) && trim($rawSessionDate) !== ''
            ? trim($rawSessionDate)
            : null;

        $payload = $this->employeeScheduleService->buildLectureSchedulePrintPayload(
            employee: $employeeRecord,
            periodId: $periodId,
            sessionDate: $sessionDate,
        );

        return response()->view('reports.academic.employee-lecture-schedule', [
            'report' => $payload,
        ]);
    }

    /**
     * Authorize the authenticated SIM Akademik user, sync locale, and load the target employee.
     */
    private function resolveAuthorizedEmployee(Request $request, int $employeeId): Employee
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('View:Employee')
                && ! $user->can('ViewAny:Employee')
                && ! $user->can('View:Lecturer')
                && ! $user->can('ViewAny:Lecturer')
            )
        ) {
            abort(403);
        }

        $employeeRecord = Employee::query()
            ->withoutUnitScope()
            ->findOrFail($employeeId);

        if (! $this->canAccessEmployeeUnit($user, $employeeRecord)) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $employeeRecord;
    }

    /**
     * Verify unit scope authorization for unit-scoped faculty/study program administrators.
     */
    private function canAccessEmployeeUnit(User $user, Employee $employee): bool
    {
        if ($user->hasFullUnitAccess()) {
            return true;
        }

        if ($employee->homebase_program_id !== null) {
            return $user->canAccessStudyProgram((int) $employee->homebase_program_id);
        }

        if ($employee->homebase_type === Employee::HOMEBASE_TYPE_FACULTY && $employee->homebase_id !== null) {
            return StudyProgram::query()
                ->withoutUnitScope()
                ->where('faculty_id', (int) $employee->homebase_id)
                ->whereIn('id', $user->assignedStudyProgramIds())
                ->exists();
        }

        return false;
    }
}
