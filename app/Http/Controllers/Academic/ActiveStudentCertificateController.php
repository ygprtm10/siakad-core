<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\User;
use App\Services\Academic\ActiveStudentCertificateService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Serves the standalone print-ready Active Student Certificate (SEVIMA rep_surataktif)
 * protected by authenticated SIM Akademik (/academic) panel access.
 */
class ActiveStudentCertificateController extends Controller
{
    public function __construct(
        private readonly ActiveStudentCertificateService $certificateService,
    ) {}

    /**
     * Render the print-ready Active Student Certificate for the given student and semester status.
     */
    public function show(Request $request, int $student, int $semester): Response
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! $user->hasRole(UserRole::SuperAdmin->value)
                && ! $user->can('View:Student')
                && ! $user->can('ViewAny:Student')
            )
        ) {
            abort(403);
        }

        $studentRecord = Student::query()
            ->withoutUnitScope()
            ->findOrFail($student);

        if (
            ! $user->hasFullUnitAccess()
            && $studentRecord->study_program_id !== null
            && ! $user->canAccessStudyProgram((int) $studentRecord->study_program_id)
        ) {
            abort(403);
        }

        $semesterRecord = StudentSemesterStatus::query()
            ->where('student_id', $studentRecord->getKey())
            ->whereKey($semester)
            ->firstOrFail();

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        $payload = $this->certificateService->buildPayload($studentRecord, $semesterRecord);

        return response()->view('reports.academic.active-student-certificate', [
            'certificate' => $payload,
        ]);
    }
}
