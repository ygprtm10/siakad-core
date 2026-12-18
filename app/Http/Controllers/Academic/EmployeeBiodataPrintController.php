<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\Employee;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Academic\EmployeeManagementService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves the clean printable A4 Employee Biodata document (SEVIMA rep-biodatapegawai)
 * and optional DomPDF download, protected by authenticated SIM Akademik (/academic) access.
 */
class EmployeeBiodataPrintController extends Controller
{
    public function __construct(
        private readonly EmployeeManagementService $employeeManagementService,
    ) {}

    /**
     * Render the print-ready HTML view or download an A4 PDF when ?format=pdf is requested.
     */
    public function show(Request $request, int $employee): Response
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
            ->findOrFail($employee);

        if (! $this->canAccessEmployeeUnit($user, $employeeRecord)) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $isPdf = strtolower((string) $request->query('format', 'html')) === 'pdf';
        $biodata = $this->employeeManagementService->buildBiodataPrintPayload($employeeRecord, forPdf: $isPdf);

        if ($isPdf) {
            return Pdf::loadView('reports.academic.employee-biodata', [
                'biodata' => $biodata,
                'isPdf' => true,
            ])
                ->setPaper('a4', 'portrait')
                ->download($biodata['filename']);
        }

        return response()->view('reports.academic.employee-biodata', [
            'biodata' => $biodata,
            'isPdf' => false,
        ]);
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
