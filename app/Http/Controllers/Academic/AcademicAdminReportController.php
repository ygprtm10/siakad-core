<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Academic\AcademicAdminReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authenticated report output controller serving HTML, DomPDF, and PhpSpreadsheet
 * .xlsx exports for the 3 SIM Akademik Laporan > Administrasi reports:
 * rep-statussemester, rep-rekapmhsprodi, and rep-statusmhs.
 */
class AcademicAdminReportController extends Controller
{
    public function __construct(
        private readonly AcademicAdminReportService $reportService,
    ) {}

    /**
     * Render Laporan > Administrasi > Status Semester Mahasiswa (rep-statussemester).
     */
    public function studentSemesterStatus(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildStudentSemesterStatusReportData($request->query());

        return $this->respond($request, 'academic.reports.student-semester-status', $report);
    }

    /**
     * Render Laporan > Administrasi > Rekap Mahasiswa (rep-rekapmhsprodi).
     */
    public function studentProgramRecap(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildStudentProgramRecapReportData($request->query());

        return $this->respond($request, 'academic.reports.student-program-recap', $report);
    }

    /**
     * Render Laporan > Administrasi > Status Mahasiswa (rep-statusmhs).
     */
    public function studentAcademicStatus(Request $request): Response|StreamedResponse
    {
        $this->authorizeAcademic($request);
        $report = $this->reportService->buildStudentAcademicStatusReportData($request->query());

        return $this->respond($request, 'academic.reports.student-academic-status', $report);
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
