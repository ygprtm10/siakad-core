<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Pages\CourseReportPage;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\AcademicClassReportService;
use App\Services\Academic\CourseReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated report output controller serving HTML, DomPDF, and PhpSpreadsheet
 * .xlsx exports for the SIM Akademik Laporan class & grade reports:
 * rep-perkuliahan, rep-absensi, rep-nilaikuliah, rep-nilaimhs, and rep-distribusinilai.
 */
class AcademicClassReportController extends Controller
{
    public function __construct(
        private readonly AcademicClassReportService $reportService,
    ) {}

    /**
     * Render Laporan > Perkuliahan > Pelaksanaan Perkuliahan (rep-perkuliahan).
     */
    public function lectureExecution(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildLectureExecutionData($request->query());

        return $this->respond($request, 'academic.reports.lecture-execution', $report);
    }

    /**
     * Render Laporan > Mahasiswa > Daftar Hadir (rep-absensi).
     */
    public function attendanceSheet(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildAttendanceSheetData($request->query());

        return $this->respond($request, 'academic.reports.attendance-sheet', $report);
    }

    /**
     * Render Laporan > Nilai > Cetak Nilai Perkuliahan (rep-nilaikuliah).
     */
    public function lectureGrades(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildLectureGradesData($request->query());

        return $this->respond($request, 'academic.reports.lecture-grades', $report);
    }

    /**
     * Render Laporan > Nilai > Nilai Mahasiswa (rep-nilaimhs).
     */
    public function studentGrades(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildStudentGradesData($request->query());

        return $this->respond($request, 'academic.reports.student-grades', $report);
    }

    /**
     * Render Laporan > Nilai > Distribusi Nilai (rep-distribusinilai).
     */
    public function gradeDistribution(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildGradeDistributionData($request->query());

        return $this->respond($request, 'academic.reports.grade-distribution', $report);
    }

    public function courses(Request $request, CourseReportService $courses): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        abort_unless(CourseReportPage::canAccess(), 403);

        return $this->respond($request, 'academic.reports.courses', $courses->build($request->query()));
    }

    /**
     * Dispatch HTML view, DomPDF stream, or .xlsx download based on the requested format.
     *
     * @param  array<string, mixed>  $report
     */
    private function respond(Request $request, string $view, array $report): Response|StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'html'));
        $slug = (string) ($report['filename_slug'] ?? 'laporan');

        if ($format === 'xlsx') {
            return $this->reportService->streamExcelExport(
                (string) $report['title'],
                (array) ($report['excel_headers'] ?? []),
                (array) ($report['excel_rows'] ?? []),
                "{$slug}.xlsx",
            );
        }

        if ($format === 'pdf' && class_exists(Pdf::class)) {
            return Pdf::loadView($view, [
                'report' => $report,
                'isPdf' => true,
            ])
                ->setPaper('a4', (string) ($report['orientation'] ?? 'landscape'))
                ->stream("{$slug}.pdf");
        }

        return response()->view($view, [
            'report' => $report,
            'isPdf' => false,
        ]);
    }

    /**
     * Authorize /academic panel access and apply active session/user locale.
     */
    private function authorizeAcademic(Request $request): User
    {
        $user = Auth::user();

        if (
            ! $user instanceof User
            || ! $user->is_active
            || $user->isExpired()
            || ! $user->canAccessPanel(Filament::getPanel('academic'))
            || (
                ! LectureClassResource::canViewAny()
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
