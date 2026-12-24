<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\Academic\LectureClass;
use App\Models\User;
use App\Services\Academic\LectureClassAttendanceService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

/**
 * Authenticated printable A4 report controller for SIM Akademik
 * Perkuliahan > Data Kelas > Kelas Kuliah > Presensi Kelas:
 * - rep-isiabsensidosen/{lectureClass} (ISI PRESENSI DOSEN)
 * - rep-rekapabsendosen/{lectureClass} (REKAP PRESENSI DOSEN)
 * - rep-isiabsensi/{lectureClass} (ISI PRESENSI MAHASISWA)
 * - rep-prosentaseabs/{lectureClass} (LAPORAN PERSENTASE PRESENSI MAHASISWA)
 */
class LectureClassAttendanceReportController extends Controller
{
    public function __construct(
        private readonly LectureClassAttendanceService $attendanceService,
    ) {}

    /**
     * Render ISI PRESENSI DOSEN (rep-isiabsensidosen).
     */
    public function lecturerSheet(Request $request, LectureClass $lectureClass): Response
    {
        $this->authorizeAcademic($request, $lectureClass);
        $report = $this->attendanceService->buildLecturerAttendanceSheetData($lectureClass);

        return response()->view('academic.reports.class-attendance.lecturer-sheet', [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Render REKAP PRESENSI DOSEN (rep-rekapabsendosen).
     */
    public function lecturerRecap(Request $request, LectureClass $lectureClass): Response
    {
        $this->authorizeAcademic($request, $lectureClass);
        $report = $this->attendanceService->buildLecturerAttendanceRecapData($lectureClass);

        return response()->view('academic.reports.class-attendance.lecturer-recap', [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Render ISI PRESENSI MAHASISWA (rep-isiabsensi).
     */
    public function studentSheet(Request $request, LectureClass $lectureClass): Response
    {
        $this->authorizeAcademic($request, $lectureClass);
        $report = $this->attendanceService->buildStudentAttendanceSheetData($lectureClass);

        return response()->view('academic.reports.class-attendance.student-sheet', [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Render LAPORAN PERSENTASE PRESENSI MAHASISWA (rep-prosentaseabs).
     */
    public function studentPercentage(Request $request, LectureClass $lectureClass): Response
    {
        $this->authorizeAcademic($request, $lectureClass);
        $report = $this->attendanceService->buildStudentAttendancePercentageData($lectureClass);

        return response()->view('academic.reports.class-attendance.student-percentage', [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Authorize /academic panel access for the requested LectureClass and apply active locale.
     */
    private function authorizeAcademic(Request $request, LectureClass $lectureClass): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! LectureClassResource::canView($lectureClass)
                && ! $user->hasAnyRole(UserRole::academicStaffRoles())
            )
        ) {
            abort(403);
        }

        $locale = (string) ($request->session()->get('locale') ?: $user->locale ?: config('app.locale', 'id'));

        if (in_array($locale, ['id', 'en'], true)) {
            App::setLocale($locale);
        }

        return $user;
    }
}
